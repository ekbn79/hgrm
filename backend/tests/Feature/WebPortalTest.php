<?php

namespace Tests\Feature;

use App\Enums\CaseChannel;
use App\Models\District;
use App\Models\GrmCase;
use App\Services\CaseWorkflow;
use Tests\TestCase;

class WebPortalTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/cases')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_login_locks_account_after_four_failures(): void
    {
        $user = $this->user('operator', ['email' => 'op@example.org']);
        foreach (range(1, 4) as $i) {
            $this->post('/login', ['email' => 'op@example.org', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->assertTrue($user->refresh()->isLocked());
        $this->post('/login', ['email' => 'op@example.org', 'password' => 'Secret#Pass2026'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_expired_password_forces_change(): void
    {
        $user = $this->user('operator', ['password_changed_at' => now()->subDays(120)]);
        $this->actingAs($user)->get('/cases')->assertRedirect(route('password.change'));
    }

    public function test_password_change_enforces_policy_and_history(): void
    {
        $user = $this->user('operator');
        $this->actingAs($user)->post('/password', ['current_password' => 'Secret#Pass2026', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->actingAs($user)->post('/password', ['current_password' => 'Secret#Pass2026', 'password' => 'Secret#Pass2026', 'password_confirmation' => 'Secret#Pass2026'])
            ->assertSessionHasErrors('password');
        $this->actingAs($user)->post('/password', ['current_password' => 'Secret#Pass2026', 'password' => 'Brand-New#Key77', 'password_confirmation' => 'Brand-New#Key77'])
            ->assertRedirect('/');
    }

    /** Every screen renders for the roles that can reach it. */
    public function test_all_pages_render(): void
    {
        $admin = $this->user('admin');
        $operator = $this->user('operator');
        $case = app(CaseWorkflow::class)->register(['description' => 'Smoke test case', 'complainant' => ['first_name' => 'Tadala', 'phone' => '0999000111']], $operator, CaseChannel::CallCentre);

        foreach (['/dashboard', '/cases', '/cases/create', "/cases/{$case->reference}", '/reports', '/map', '/notifications', '/help', '/password', '/security',
            '/admin/users', '/admin/users/create', '/admin/roles', '/admin/reference', '/admin/api-clients', '/admin/settings', '/admin/audit', '/admin/system'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get("/cases/{$case->reference}/card")->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($admin)->get('/cases/export')->assertOk();
        $this->actingAs($admin)->get('/reports/export')->assertOk();
    }

    public function test_operator_presents_a_case_via_the_form(): void
    {
        $operator = $this->user('operator');
        $this->actingAs($operator)->post('/cases', [
            'channel' => 'call_centre', 'description' => 'Missed two payments', 'beneficiary_ref' => 'ML555',
            'complainant' => ['phone' => '0999555444', 'preferred_language' => 'ny'],
        ])->assertRedirect();
        $case = GrmCase::query()->first();
        $this->assertSame('ML555', $case->beneficiary_ref);
        $this->assertSame($operator->id, $case->presented_by);
    }

    public function test_operator_cannot_reach_admin_or_classify(): void
    {
        $operator = $this->user('operator');
        $case = app(CaseWorkflow::class)->register(['description' => 'x'], $operator, CaseChannel::CallCentre);
        $this->actingAs($operator)->get('/admin/users')->assertForbidden();
        $this->actingAs($operator)->post("/cases/{$case->reference}/classify", ['case_type_id' => 1])->assertForbidden();
    }

    public function test_district_officer_only_sees_own_district(): void
    {
        $zomba = District::query()->where('name', 'Zomba')->first();
        $balaka = District::query()->where('name', 'Balaka')->first();
        $officer = $this->user('district_officer', ['district_id' => $zomba->id]);
        $op = $this->user('operator');
        $own = app(CaseWorkflow::class)->register(['description' => 'Zomba case', 'district_id' => $zomba->id], $op, CaseChannel::CallCentre);
        $other = app(CaseWorkflow::class)->register(['description' => 'Balaka case', 'district_id' => $balaka->id], $op, CaseChannel::CallCentre);

        $this->actingAs($officer)->get("/cases/{$own->reference}")->assertOk();
        $this->actingAs($officer)->get("/cases/{$other->reference}")->assertNotFound();
    }

    public function test_caller_details_hidden_after_feedback_for_operators(): void
    {
        $op = $this->user('operator');
        $sup = $this->user('supervisor');
        $wf = app(CaseWorkflow::class);
        $case = $wf->register(['description' => 'x', 'complainant' => ['first_name' => 'Kondwani', 'phone' => '0999111000']], $op, CaseChannel::CallCentre);
        $this->actingAs($op)->get("/cases/{$case->reference}")->assertSee('Kondwani');
        $wf->resolve($case, $sup, 'Done');
        $wf->giveFeedback($case, $op, 'Told caller', false);
        $this->actingAs($op)->get("/cases/{$case->reference}")->assertDontSee('Kondwani');
    }
}
