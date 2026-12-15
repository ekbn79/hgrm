<?php

namespace App\Http\Resources;

use App\Enums\CaseStatus;
use App\Models\GrmCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GrmCase */
class CaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $closed = in_array($this->status, [CaseStatus::FeedbackGiven, CaseStatus::Closed], true);
        // Caller details are hidden once feedback is given (TOR n), except for supervisors.
        $showPii = $user?->hasPermission('complainants.view_pii') && (! $closed || $user->hasPermission('cases.assign'));

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'reference' => $this->reference,
            'client_uuid' => $this->client_uuid,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'priority' => $this->priority->value,
            'channel' => $this->channel->value,
            'assigned_level' => $this->assigned_level->value,
            'subject' => $this->subject,
            'description' => $this->description,
            'kind' => $this->caseType?->kind?->value,
            'case_type' => $this->whenLoaded('caseType', fn () => $this->caseType ? ['id' => $this->caseType->id, 'name' => $this->caseType->name, 'kind' => $this->caseType->kind->value, 'is_sensitive' => $this->caseType->is_sensitive] : null),
            'programme' => $this->whenLoaded('programme', fn () => $this->programme?->only(['id', 'code', 'name'])),
            'district' => $this->whenLoaded('district', fn () => $this->district?->only(['id', 'code', 'name'])),
            'traditional_authority' => $this->whenLoaded('traditionalAuthority', fn () => $this->traditionalAuthority?->only(['id', 'name'])),
            'group_village_head' => $this->group_village_head,
            'village' => $this->village,
            'ward' => $this->ward,
            'catchment' => $this->catchment,
            'beneficiary_ref' => $this->beneficiary_ref,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'complainant' => $this->whenLoaded('complainant', fn () => $this->complainant ? [
                'name' => $showPii ? $this->complainant->displayName() : ($this->complainant->is_anonymous ? 'Anonymous' : 'Hidden'),
                'phone' => $showPii ? $this->complainant->phone : $this->complainant->maskedPhone(),
                'gender' => $this->complainant->gender,
                'age_group' => $this->complainant->age_group,
                'has_disability' => $this->complainant->has_disability,
                'is_deaf' => $this->complainant->is_deaf,
            ] : null),
            'presented_by' => $this->whenLoaded('presenter', fn () => $this->presenter?->only(['id', 'name'])),
            'assigned_to' => $this->whenLoaded('assignee', fn () => $this->assignee?->only(['id', 'name'])),
            'is_possible_duplicate' => $this->is_possible_duplicate,
            'duplicate_of' => $this->whenLoaded('duplicateOf', fn () => $this->duplicateOf?->reference),
            'is_overdue' => $this->isOverdue(),
            'due_at' => $this->due_at?->toIso8601String(),
            'escalated_at' => $this->escalated_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'feedback_given_at' => $this->feedback_given_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'resolution_summary' => $this->resolution_summary,
            'closure_reason' => $this->closure_reason,
            'satisfaction_rating' => $this->satisfaction_rating,
            'actions' => $this->whenLoaded('actions', fn () => $this->actions->map(fn ($a) => [
                'id' => $a->id,
                'type' => $a->type->value,
                'description' => $a->description,
                'action_date' => $a->action_date->toDateString(),
                'user' => $a->user?->name ?? 'System',
                'created_at' => $a->created_at->toIso8601String(),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
