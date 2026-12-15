<?php

namespace App\Services;

use App\Enums\ActionType;
use App\Enums\AssignedLevel;
use App\Enums\CaseChannel;
use App\Enums\CaseStatus;
use App\Enums\Priority;
use App\Models\CaseAction;
use App\Models\CaseType;
use App\Models\Complainant;
use App\Models\GrmCase;
use App\Models\Setting;
use App\Models\User;
use App\Services\Notifications\Notifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The single entry point for every case state change (business logic layer, NFFRQ005–008).
 * Each step: validate transition -> persist -> log action -> audit -> notify -> enqueue integration event.
 */
class CaseWorkflow
{
    public function __construct(
        private readonly DuplicateDetector $duplicates,
        private readonly Notifier $notifier,
        private readonly InteropService $interop,
    ) {}

    /**
     * Register a case from any channel. Complainant details are optional (TOR i).
     * Idempotent on client_uuid so offline/mobile retries never create twice.
     */
    public function register(array $data, ?User $actor, CaseChannel $channel): GrmCase
    {
        if (! empty($data['client_uuid']) && ($existing = GrmCase::query()->where('client_uuid', $data['client_uuid'])->first())) {
            return $existing;
        }

        $case = DB::transaction(function () use ($data, $actor, $channel) {
            $complainant = null;
            $c = $data['complainant'] ?? [];
            if (array_filter($c, fn ($v) => $v !== null && $v !== '' && $v !== false)) {
                $complainant = Complainant::query()->create($c);
            }

            $type = ! empty($data['case_type_id']) ? CaseType::query()->find($data['case_type_id']) : null;

            $case = new GrmCase(collect($data)->except(['complainant', 'priority', 'status'])->all());
            $case->channel = $channel;
            $case->complainant_id = $complainant?->id;
            $case->status = $type ? CaseStatus::Classified : CaseStatus::Registered;
            $case->priority = isset($data['priority']) ? Priority::from($data['priority']) : ($type?->default_priority ?? Priority::Normal);
            $case->assigned_level = AssignedLevel::CallCentre;
            $case->presented_by = $actor?->id;
            $case->due_at = now()->addDays($type?->sla_days ?? (int) Setting::get('cases.default_sla_days', 14));
            $case->reference = 'TMP-'.Str::uuid();
            $case->save();
            $case->reference = sprintf('HGRM-%s-%06d', now()->format('Y'), $case->id);
            $case->save();

            $this->logAction($case, $actor, ActionType::System, "Case registered via {$channel->label()}", null, $case->status);

            if ($original = $this->duplicates->findOriginal($case)) {
                $case->is_possible_duplicate = true;
                $case->duplicate_of_id = $original->id;
                $case->save();
                $this->logAction($case, $actor, ActionType::System, "Possible repeat of case {$original->reference} by the same person");
            }

            AuditLogger::log('case.created', $case, [], $case->only(['reference', 'channel', 'status', 'case_type_id', 'programme_id', 'district_id']), $actor?->id);

            return $case;
        });

        $case->load(['complainant', 'caseType', 'district', 'programme']);
        $this->notifier->caseRegistered($case);
        if ($case->is_possible_duplicate) {
            $this->notifier->duplicateDetected($case);
        }
        if ($case->isSensitive() || $case->priority === Priority::Critical) {
            $this->notifier->highPriority($case);
        }
        $this->interop->caseEvent($case, 'case.created');

        return $case;
    }

    public function classify(GrmCase $case, User $actor, int $caseTypeId, ?int $programmeId, ?string $priority): GrmCase
    {
        $type = CaseType::query()->findOrFail($caseTypeId);
        $old = $case->only(['case_type_id', 'programme_id', 'priority']);
        $case->case_type_id = $type->id;
        $case->setRelation('caseType', $type);
        $case->programme_id = $programmeId ?? $case->programme_id;
        $case->priority = $priority ? Priority::from($priority) : $type->default_priority;
        $case->due_at = $case->created_at->copy()->addDays($type->sla_days);
        if ($case->status === CaseStatus::Registered) {
            $this->transition($case, CaseStatus::Classified);
        }
        $case->save();
        $this->logAction($case, $actor, ActionType::StatusChange, "Classified as {$type->kind->label()}: {$type->name}");
        AuditLogger::log('case.classified', $case, $old, $case->only(['case_type_id', 'programme_id', 'priority']));
        if ($type->is_sensitive) {
            $this->notifier->highPriority($case->load('caseType'));
        }

        return $case;
    }

    /** Send to district or programme for investigation (TOR a, e). The district sees the same record (TOR h). */
    public function refer(GrmCase $case, User $actor, AssignedLevel $level, ?int $assigneeId, ?string $note): GrmCase
    {
        if (! in_array($level, [AssignedLevel::District, AssignedLevel::Programme, AssignedLevel::National], true)) {
            throw new InvalidArgumentException('A case can only be referred to a district, programme or national level.');
        }
        if ($level === AssignedLevel::District && ! $case->district_id) {
            throw new InvalidArgumentException('Set the case district before referring it to a district.');
        }
        if ($level === AssignedLevel::Programme && ! $case->programme_id) {
            throw new InvalidArgumentException('Set the case programme before referring it to a programme.');
        }
        $from = $case->status;
        $this->transition($case, CaseStatus::Referred);
        $case->assigned_level = $level;
        $case->assigned_to = $assigneeId;
        $case->save();
        $this->logAction($case, $actor, ActionType::Referral, trim("Referred to {$level->label()} for investigation. ".($note ?? '')), $from, CaseStatus::Referred);
        AuditLogger::log('case.referred', $case, ['status' => $from->value], ['status' => 'referred', 'assigned_level' => $level->value, 'assigned_to' => $assigneeId]);
        $this->notifier->caseReferred($case->load(['district', 'programme', 'assignee']));
        $this->interop->caseEvent($case, 'case.referred');

        return $case;
    }

    public function startInvestigation(GrmCase $case, ?User $actor, ?string $note = null): GrmCase
    {
        $from = $case->status;
        $this->transition($case, CaseStatus::UnderInvestigation);
        $case->assigned_to ??= $actor?->id;
        $case->save();
        $this->logAction($case, $actor, ActionType::Investigation, $note ?: 'Investigation started', $from, CaseStatus::UnderInvestigation);
        AuditLogger::log('case.investigation_started', $case, ['status' => $from->value], ['status' => $case->status->value]);

        return $case;
    }

    /** Record any action on any date; multiple dated actions build the resolution timeline (TOR j, k). */
    public function addAction(GrmCase $case, ?User $actor, ActionType $type, string $description, ?string $date = null, ?string $clientUuid = null, array $meta = []): CaseAction
    {
        if ($clientUuid && ($existing = CaseAction::query()->where('client_uuid', $clientUuid)->first())) {
            return $existing;
        }
        $action = $this->logAction($case, $actor, $type, $description, null, null, $date, $clientUuid, $meta);
        $case->touch();
        AuditLogger::log('case.action_added', $case, [], ['type' => $type->value, 'action_date' => $action->action_date->toDateString()]);

        return $action;
    }

    /** District/programme reports the outcome. Feedback is routed back to the presenting operator (TOR f, o). */
    public function resolve(GrmCase $case, ?User $actor, string $summary, ?string $date = null): GrmCase
    {
        $from = $case->status;
        $this->transition($case, CaseStatus::Resolved);
        $case->resolution_summary = $summary;
        $case->resolved_at = $date ? Carbon::parse($date) : now();
        $case->save();
        $this->logAction($case, $actor, ActionType::Resolution, $summary, $from, CaseStatus::Resolved, $date);
        AuditLogger::log('case.resolved', $case, ['status' => $from->value], ['status' => 'resolved']);
        $this->notifier->caseResolved($case->load(['presenter', 'district']));
        $this->interop->caseEvent($case, 'case.resolved');

        return $case;
    }

    /** Operator tells the PAP the outcome (FRQ009, FRQ023). Dashboard counts drop the case (TOR m). */
    public function giveFeedback(GrmCase $case, User $actor, string $message, bool $notifyComplainant = true): GrmCase
    {
        $from = $case->status;
        $this->transition($case, CaseStatus::FeedbackGiven);
        $case->feedback_given_at = now();
        $case->save();
        $this->logAction($case, $actor, ActionType::Feedback, $message, $from, CaseStatus::FeedbackGiven);
        AuditLogger::log('case.feedback_given', $case, ['status' => $from->value], ['status' => 'feedback_given']);
        if ($notifyComplainant) {
            $this->notifier->feedbackToComplainant($case->load('complainant'), $message);
        }
        $this->notifier->feedbackCompleted($case);
        $this->interop->caseEvent($case, 'case.feedback_given');

        return $case;
    }

    public function close(GrmCase $case, ?User $actor, string $reason): GrmCase
    {
        $from = $case->status;
        $this->transition($case, CaseStatus::Closed);
        $case->closed_at = now();
        $case->closure_reason = $reason;
        $case->save();
        $this->logAction($case, $actor, ActionType::StatusChange, "Closed: {$reason}", $from, CaseStatus::Closed);
        AuditLogger::log('case.closed', $case, ['status' => $from->value], ['status' => 'closed', 'closure_reason' => $reason]);
        $this->interop->caseEvent($case, 'case.closed');

        return $case;
    }

    public function reopen(GrmCase $case, User $actor, string $reason): GrmCase
    {
        $from = $case->status;
        $this->transition($case, CaseStatus::UnderInvestigation);
        $case->closed_at = null;
        $case->save();
        $this->logAction($case, $actor, ActionType::StatusChange, "Re-opened (appeal): {$reason}", $from, CaseStatus::UnderInvestigation);
        AuditLogger::log('case.reopened', $case, ['status' => $from->value], ['status' => $case->status->value]);

        return $case;
    }

    /** Move a case one level up (FRQ007). Called by officers or by the SLA scheduler ($actor = null). */
    public function escalate(GrmCase $case, ?User $actor, string $reason): GrmCase
    {
        $next = $case->assigned_level->next() ?? AssignedLevel::National;
        $old = $case->only(['assigned_level', 'priority']);
        $case->assigned_level = $next;
        $case->escalated_at = now();
        if ($case->priority === Priority::Normal || $case->priority === Priority::Low) {
            $case->priority = Priority::High;
        }
        $case->save();
        $this->logAction($case, $actor, ActionType::Escalation, "Escalated to {$next->label()}: {$reason}");
        AuditLogger::log('case.escalated', $case, $old, $case->only(['assigned_level', 'priority']), $actor?->id);
        $this->notifier->caseEscalated($case->load(['district', 'programme']), $reason);
        $this->interop->caseEvent($case, 'case.escalated');

        return $case;
    }

    public function rate(GrmCase $case, int $rating, ?string $comment = null): GrmCase
    {
        $case->satisfaction_rating = max(1, min(5, $rating));
        $case->save();
        $this->logAction($case, null, ActionType::Feedback, "Complainant satisfaction rating: {$case->satisfaction_rating}/5".($comment ? " — {$comment}" : ''));

        return $case;
    }

    private function transition(GrmCase $case, CaseStatus $to): void
    {
        if ($case->status !== $to && ! $case->status->canTransitionTo($to)) {
            throw new InvalidArgumentException("A case that is {$case->status->label()} cannot move to {$to->label()}.");
        }
        $case->status = $to;
    }

    private function logAction(GrmCase $case, ?User $actor, ActionType $type, string $description, ?CaseStatus $from = null, ?CaseStatus $to = null, ?string $date = null, ?string $clientUuid = null, array $meta = []): CaseAction
    {
        return CaseAction::query()->create([
            'grm_case_id' => $case->id,
            'user_id' => $actor?->id,
            'type' => $type,
            'description' => $description,
            'action_date' => $date ?: now()->toDateString(),
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'client_uuid' => $clientUuid,
            'meta' => $meta ?: null,
        ]);
    }
}
