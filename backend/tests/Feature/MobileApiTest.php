<?php

namespace Tests\Feature;

use App\Enums\CaseChannel;
use App\Models\District;
use App\Models\GrmCase;
use App\Services\CaseWorkflow;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    private function token(string $role = 'district_officer', array $attrs = []): array
    {
        $user = $this->user($role, $attrs + ['email' => Str::random(6).'@example.org']);
        $res = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Secret#Pass2026', 'device_name' => 'test'])->assertOk();

        return [$user, $res->json('token')];
    }

    public function test_login_returns_token_and_permissions(): void
    {
        [, $token] = $this->token('operator');
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('user.role.slug', 'operator')
            ->assertJsonFragment(['cases.create']);
    }

    public function test_lookups_and_dashboard(): void
    {
        [, $token] = $this->token('supervisor');
        $this->withToken($token)->getJson('/api/v1/lookups')->assertOk()->assertJsonCount(28, 'districts');
        $this->withToken($token)->getJson('/api/v1/dashboard')->assertOk()->assertJsonStructure(['kpis' => ['open', 'overdue'], 'monthly']);
    }

    public function test_offline_sync_push_is_idempotent_and_reports_per_operation(): void
    {
        $zomba = District::query()->where('name', 'Zomba')->first();
        [, $token] = $this->token('district_officer', ['district_id' => $zomba->id]);
        $uuid = (string) Str::uuid();
        $ops = ['operations' => [
            ['op' => 'create_case', 'client_uuid' => $uuid, 'data' => ['description' => 'Captured offline in the field', 'district_id' => $zomba->id, 'latitude' => -15.38, 'longitude' => 35.33]],
            ['op' => 'create_case', 'client_uuid' => (string) Str::uuid(), 'data' => ['description' => '']],
        ]];
        $res = $this->withToken($token)->postJson('/api/v1/sync/push', $ops)->assertOk();
        $this->assertSame('ok', $res->json('results.0.status'));
        $this->assertSame('rejected', $res->json('results.1.status'));

        $this->withToken($token)->postJson('/api/v1/sync/push', $ops)->assertOk();
        $this->assertSame(1, GrmCase::query()->count());

        $ref = $res->json('results.0.reference');
        $this->withToken($token)->postJson('/api/v1/sync/push', ['operations' => [
            ['op' => 'add_action', 'client_uuid' => (string) Str::uuid(), 'data' => ['reference' => $ref, 'type' => 'visit', 'description' => 'Visited household', 'action_date' => now()->toDateString()]],
        ]])->assertJsonPath('results.0.status', 'ok');

        $pull = $this->withToken($token)->getJson('/api/v1/sync/pull')->assertOk();
        $this->assertSame($ref, $pull->json('cases.0.reference'));
    }

    public function test_transition_permissions_are_enforced(): void
    {
        [$op, $token] = $this->token('operator');
        $case = app(CaseWorkflow::class)->register(['description' => 'x'], $op, CaseChannel::CallCentre);
        $this->withToken($token)->postJson("/api/v1/cases/{$case->reference}/resolve", ['summary' => 'x'])->assertForbidden();
        $this->withToken($token)->postJson("/api/v1/cases/{$case->reference}/feedback", ['message' => 'x'])->assertStatus(422); // not resolved yet
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/cases')->assertUnauthorized();
    }
}
