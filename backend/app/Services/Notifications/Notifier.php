<?php

namespace App\Services\Notifications;

use App\Enums\CaseChannel;
use App\Models\GrmCase;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CaseAlert;
use App\Services\Messaging\OutboundMessenger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Decides who hears about what (FRQ014–FRQ027). Delivery is via in-app (database), email and mobile push;
 * complainants are reached by SMS / WhatsApp through OutboundMessenger.
 */
class Notifier
{
    public function __construct(private readonly OutboundMessenger $messenger) {}

    public function caseRegistered(GrmCase $case): void
    {
        // Acknowledge the PAP with the tracking number (FRQ001/FRQ005). SMS and WhatsApp conversations already
        // reply with the number, so only other channels (walk-in, call centre, USSD, mobile, partner MIS) get this.
        $conversational = in_array($case->channel, [CaseChannel::Sms, CaseChannel::WhatsApp], true);
        if (! $conversational && $case->complainant?->phone && Setting::get('notifications.acknowledge_complainant', true)) {
            $this->messenger->toComplainant($case, __('sms.acknowledge', ['ref' => $case->reference]));
        }
        $this->send($this->supervisors(), $case, 'new_case', "New case {$case->reference} registered via {$case->channel->label()}");
    }

    public function duplicateDetected(GrmCase $case): void
    {
        $original = $case->duplicateOf;
        $users = $this->supervisors()->merge($this->operators())->push($case->presenter)->filter()->unique('id');
        $this->send($users, $case, 'duplicate', "Case {$case->reference} may repeat {$original?->reference} from the same person");
    }

    public function highPriority(GrmCase $case): void
    {
        $users = $this->supervisors()->merge($this->usersWith('cases.view_sensitive'))->unique('id');
        $this->send($users, $case, 'high_priority', "High-priority case {$case->reference}: ".($case->caseType?->name ?? 'unclassified'));
    }

    public function caseReferred(GrmCase $case): void
    {
        $users = $case->assignee ? collect([$case->assignee]) : $this->investigatorsFor($case);
        $this->send($users, $case, 'referred', "Case {$case->reference} sent to you for investigation");

        // Email the district / programme focal inbox (TOR a)
        $email = $case->assigned_level->value === 'programme' ? $case->programme?->notification_email : $case->district?->notification_email;
        if ($email) {
            Mail::raw(
                "Case {$case->reference} has been sent to the investigate case module.\n\n".
                'Type: '.($case->caseType?->name ?? 'Unclassified')."\nDistrict: ".($case->district?->name ?? '-')."\n\n".
                'Open it here: '.route('cases.show', $case),
                fn ($m) => $m->to($email)->subject("[HGRM] Case {$case->reference} referred for investigation")
            );
        }
    }

    /** Back to the operator who presented the case, plus the call-centre coordinator (TOR f, o; FRQ020). */
    public function caseResolved(GrmCase $case): void
    {
        $users = $this->supervisors()->push($case->presenter)->filter()->unique('id');
        $this->send($users, $case, 'resolved', "Case {$case->reference} investigated: give feedback to the caller");
    }

    public function feedbackCompleted(GrmCase $case): void
    {
        $this->send($this->supervisors(), $case, 'feedback_given', "Feedback given on case {$case->reference}");
    }

    public function feedbackToComplainant(GrmCase $case, string $message): void
    {
        if ($case->complainant?->phone) {
            $this->messenger->toComplainant($case, __('sms.feedback', ['ref' => $case->reference, 'message' => $message]));
        }
    }

    public function caseEscalated(GrmCase $case, string $reason): void
    {
        $users = $this->supervisors()->merge($this->usersWith('cases.escalate'))->merge($this->investigatorsFor($case))->unique('id');
        $this->send($users, $case, 'escalated', "Case {$case->reference} escalated to {$case->assigned_level->label()}: {$reason}");
    }

    public function overdueReminder(GrmCase $case): void
    {
        $users = collect([$case->assignee])->filter();
        if ($users->isEmpty()) {
            $users = $this->investigatorsFor($case);
        }
        $this->send($users->merge($this->supervisors())->unique('id'), $case, 'reminder', "Case {$case->reference} is past its due date ({$case->due_at?->toDateString()})");
    }

    public function complainantMessage(GrmCase $case, string $body): void
    {
        $users = $this->operators()->push($case->presenter)->filter()->unique('id');
        $this->send($users, $case, 'complainant_message', "New message from the complainant on {$case->reference}");
    }

    /** @param Collection<int, User> $users */
    private function send(Collection $users, GrmCase $case, string $event, string $message): void
    {
        $users = $users->filter(fn (?User $u) => $u && $u->is_active)->unique('id');
        if ($users->isNotEmpty()) {
            Notification::send($users, new CaseAlert($case, $event, $message));
        }
    }

    private function supervisors(): Collection
    {
        return $this->usersWith('cases.assign');
    }

    private function operators(): Collection
    {
        return $this->usersWith('cases.feedback');
    }

    private function investigatorsFor(GrmCase $case): Collection
    {
        return User::query()->active()
            ->whereHas('role.permissions', fn ($q) => $q->where('slug', 'cases.investigate'))
            ->where(function ($q) use ($case) {
                $q->when($case->assigned_level->value === 'programme', fn ($w) => $w->where('programme_id', $case->programme_id),
                    fn ($w) => $w->where('district_id', $case->district_id));
            })->get();
    }

    private function usersWith(string $permission): Collection
    {
        return User::query()->active()
            ->where(fn ($q) => $q->whereHas('role.permissions', fn ($p) => $p->where('slug', $permission))
                ->orWhereHas('directPermissions', fn ($p) => $p->where('slug', $permission)))
            ->get();
    }
}
