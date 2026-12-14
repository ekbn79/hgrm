<?php

namespace App\Services;

use App\Models\ApiClient;
use App\Models\GrmCase;
use App\Models\IntegrationEvent;

/**
 * Two-way exchange with programme MISs (SCTP, UBR, Mthandizi). Outbound changes are written to an outbox
 * (integration_events) and delivered by `hgrm:deliver-integration-events` with retries and HMAC signatures.
 */
class InteropService
{
    public function caseEvent(GrmCase $case, string $event): void
    {
        $clients = ApiClient::query()->where('is_active', true)->whereNotNull('webhook_url')
            ->where(fn ($q) => $q->whereNull('programme_id')->orWhere('programme_id', $case->programme_id))
            ->get();
        foreach ($clients as $client) {
            if (! $client->can('webhooks:cases')) {
                continue;
            }
            IntegrationEvent::query()->create([
                'api_client_id' => $client->id,
                'event' => $event,
                'payload' => self::casePayload($case),
                'status' => 'pending',
                'available_at' => now(),
            ]);
        }
    }

    /**
     * Canonical exchange format (FRQ068, FRQ071). Personal data is minimised: partners receive the
     * beneficiary reference they already hold, never names or phone numbers.
     */
    public static function casePayload(GrmCase $case): array
    {
        $case->loadMissing(['caseType', 'programme', 'district', 'traditionalAuthority']);

        return [
            'reference' => $case->reference,
            'uuid' => $case->uuid,
            'status' => $case->status->value,
            'kind' => $case->caseType?->kind?->value,
            'case_type' => $case->caseType?->code,
            'programme' => $case->programme?->code,
            'district' => $case->district?->code,
            'traditional_authority' => $case->traditionalAuthority?->name,
            'village' => $case->village,
            'beneficiary_ref' => $case->beneficiary_ref,
            'external_system' => $case->external_system,
            'external_ref' => $case->external_ref,
            'priority' => $case->priority->value,
            'assigned_level' => $case->assigned_level->value,
            'channel' => $case->channel->value,
            'description' => $case->caseType?->is_sensitive ? null : $case->description,
            'resolution_summary' => $case->resolution_summary,
            'registered_at' => $case->created_at?->toIso8601String(),
            'due_at' => $case->due_at?->toIso8601String(),
            'resolved_at' => $case->resolved_at?->toIso8601String(),
            'closed_at' => $case->closed_at?->toIso8601String(),
            'updated_at' => $case->updated_at?->toIso8601String(),
        ];
    }
}
