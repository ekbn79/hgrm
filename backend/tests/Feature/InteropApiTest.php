<?php

namespace Tests\Feature;

use App\Enums\AssignedLevel;
use App\Enums\CaseChannel;
use App\Models\ApiClient;
use App\Models\CaseType;
use App\Models\District;
use App\Models\IntegrationEvent;
use App\Models\Programme;
use App\Services\CaseWorkflow;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InteropApiTest extends TestCase
{
    public function test_programme_mis_creates_reads_and_resolves_cases(): void
    {
        $sctp = Programme::query()->where('code', 'SCTP')->first();
        [, $key] = ApiClient::issue(['name' => 'SCTP MIS', 'system' => 'SCTP', 'programme_id' => $sctp->id, 'scopes' => ['cases:read', 'cases:write']]);

        $created = $this->withToken($key)->postJson('/api/interop/v1/cases', [
            'external_ref' => 'SCTP-CM-991', 'description' => 'Caregiver change requested', 'district' => 'ZA', 'case_type' => 'CLAIM_CAREGIVER_CHANGE', 'beneficiary_ref' => 'ML001',
        ])->assertCreated();
        $ref = $created->json('data.reference');
        $this->assertSame('SCTP', $created->json('data.programme'));

        // Idempotent on external_ref
        $this->withToken($key)->postJson('/api/interop/v1/cases', ['external_ref' => 'SCTP-CM-991', 'description' => 'dup'])->assertOk();

        $this->withToken($key)->getJson("/api/interop/v1/cases/{$ref}")->assertOk()->assertJsonPath('data.beneficiary_ref', 'ML001');
        $this->withToken($key)->postJson("/api/interop/v1/cases/{$ref}/updates", ['description' => 'Field verification done'])->assertOk();
        $this->withToken($key)->postJson("/api/interop/v1/cases/{$ref}/resolve", ['resolution_summary' => 'Caregiver updated in SCTP MIS'])
            ->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->withToken($key)->getJson('/api/interop/v1/cases?updated_since=2020-01-01')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_keys_are_scoped(): void
    {
        [, $readOnly] = ApiClient::issue(['name' => 'UBR', 'system' => 'UBR', 'scopes' => ['cases:read']]);
        $this->withToken($readOnly)->postJson('/api/interop/v1/cases', ['external_ref' => 'x', 'description' => 'y'])->assertForbidden();
        $this->withToken('hgrm_invalid.key')->getJson('/api/interop/v1/cases')->assertUnauthorized();
    }

    public function test_case_events_are_delivered_to_partner_webhooks_with_signature(): void
    {
        Http::fake(['partner.test/*' => Http::response(['ok' => true])]);
        [$client] = ApiClient::issue(['name' => 'SCTP', 'system' => 'SCTP', 'scopes' => ['cases:read', 'webhooks:cases'], 'webhook_url' => 'https://partner.test/hook', 'webhook_secret' => 's3cret']);
        $zomba = District::query()->where('name', 'Zomba')->first();
        $case = app(CaseWorkflow::class)->register(['description' => 'x', 'district_id' => $zomba->id], $this->user(), CaseChannel::CallCentre);
        app(CaseWorkflow::class)->refer($case, $this->user('supervisor'), AssignedLevel::District, null, null);

        $this->assertSame(2, IntegrationEvent::query()->count());
        $this->artisan('hgrm:deliver-integration-events')->assertSuccessful();

        Http::assertSent(function ($request) {
            $expected = 'sha256='.hash_hmac('sha256', $request->body(), 's3cret');

            return $request->url() === 'https://partner.test/hook' && $request->header('X-HGRM-Signature')[0] === $expected;
        });
        $this->assertSame(2, IntegrationEvent::query()->where('status', 'delivered')->count());
    }

    public function test_sensitive_cases_never_leave_the_hgrm(): void
    {
        [, $key] = ApiClient::issue(['name' => 'Any', 'system' => 'OTHER', 'scopes' => ['cases:read']]);
        $gbv = CaseType::query()->where('code', 'GRV_GBV')->first();
        $case = app(CaseWorkflow::class)->register(['description' => 'GBV', 'case_type_id' => $gbv->id], $this->user(), CaseChannel::CallCentre);
        $this->withToken($key)->getJson("/api/interop/v1/cases/{$case->reference}")->assertNotFound();
    }
}
