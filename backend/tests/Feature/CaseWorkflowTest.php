<?php

namespace Tests\Feature;

use App\Enums\ActionType;
use App\Enums\AssignedLevel;
use App\Enums\CaseChannel;
use App\Enums\CaseStatus;
use App\Models\CaseType;
use App\Models\District;
use App\Models\GrmCase;
use App\Notifications\CaseAlert;
use App\Services\CaseWorkflow;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Tests\TestCase;

class CaseWorkflowTest extends TestCase
{
    private function workflow(): CaseWorkflow
    {
        return app(CaseWorkflow::class);
    }

    public function test_case_can_be_registered_without_any_caller_details(): void
    {
        $case = $this->workflow()->register(['description' => 'Payment not received in October'], $this->user(), CaseChannel::CallCentre);

        $this->assertMatchesRegularExpression('/^HGRM-\d{4}-\d{6}$/', $case->reference);
        $this->assertNull($case->complainant_id);
        $this->assertSame(CaseStatus::Registered, $case->status);
        $this->assertNotNull($case->due_at);
    }

    public function test_registration_is_idempotent_on_client_uuid(): void
    {
        $data = ['description' => 'Offline case', 'client_uuid' => '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'];
        $a = $this->workflow()->register($data, $this->user(), CaseChannel::Mobile);
        $b = $this->workflow()->register($data, $this->user(), CaseChannel::Mobile);

        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, GrmCase::query()->count());
    }

    public function test_repeat_case_from_same_phone_is_flagged_and_alerts_operators_and_supervisors(): void
    {
        Notification::fake();
        $operator = $this->user('operator');
        $supervisor = $this->user('supervisor');
        $first = $this->workflow()->register(['description' => 'First call', 'complainant' => ['phone' => '0999123456']], $operator, CaseChannel::CallCentre);
        $second = $this->workflow()->register(['description' => 'Calling again', 'complainant' => ['phone' => '+265 999 123 456']], $operator, CaseChannel::CallCentre);

        $this->assertTrue($second->is_possible_duplicate);
        $this->assertSame($first->id, $second->duplicate_of_id);
        Notification::assertSentTo($supervisor, CaseAlert::class, fn ($n) => $n->event === 'duplicate');
        Notification::assertSentTo($operator, CaseAlert::class, fn ($n) => $n->event === 'duplicate');
    }

    public function test_full_lifecycle_routes_feedback_back_to_presenting_operator(): void
    {
        Notification::fake();
        $zomba = District::query()->where('name', 'Zomba')->first();
        $operator = $this->user('operator');
        $supervisor = $this->user('supervisor');
        $officer = $this->user('district_officer', ['district_id' => $zomba->id]);
        $type = CaseType::query()->where('code', 'GRV_ACCOUNT_OPENING')->first();

        $case = $this->workflow()->register(['description' => 'Could not open account', 'district_id' => $zomba->id, 'beneficiary_ref' => 'ML123456'], $operator, CaseChannel::CallCentre);
        $this->workflow()->classify($case, $supervisor, $type->id, null, null);
        $this->assertSame('grievance', $case->caseType->kind->value); // TOR g: failure to open an account is a grievance

        $this->workflow()->refer($case, $supervisor, AssignedLevel::District, null, 'Please verify');
        Notification::assertSentTo($officer, CaseAlert::class, fn ($n) => $n->event === 'referred');

        $this->workflow()->startInvestigation($case, $officer);
        $this->workflow()->addAction($case, $officer, ActionType::Visit, 'First visit', now()->subDays(2)->toDateString());
        $this->workflow()->addAction($case, $officer, ActionType::Visit, 'Second visit', now()->subDay()->toDateString());
        $this->workflow()->resolve($case, $officer, 'Account opened with bank agent');
        Notification::assertSentTo($operator, CaseAlert::class, fn ($n) => $n->event === 'resolved');
        Notification::assertSentTo($supervisor, CaseAlert::class, fn ($n) => $n->event === 'resolved');

        $this->workflow()->giveFeedback($case, $operator, 'Your account is now open', false);
        $this->workflow()->close($case, $supervisor, 'Resolved');

        $case->refresh();
        $this->assertSame(CaseStatus::Closed, $case->status);
        $this->assertSame(2, $case->actions()->where('type', 'visit')->count()); // TOR k: all dates kept
        $this->assertSame(0, GrmCase::query()->open()->count()); // TOR m: no longer counted as open
    }

    public function test_invalid_transitions_are_rejected(): void
    {
        $case = $this->workflow()->register(['description' => 'Test'], $this->user(), CaseChannel::CallCentre);
        $this->expectException(InvalidArgumentException::class);
        $this->workflow()->giveFeedback($case, $this->user(), 'Not yet resolved', false);
    }

    public function test_referring_to_district_requires_a_district(): void
    {
        $case = $this->workflow()->register(['description' => 'Test'], $this->user(), CaseChannel::CallCentre);
        $this->expectException(InvalidArgumentException::class);
        $this->workflow()->refer($case, $this->user('supervisor'), AssignedLevel::District, null, null);
    }

    public function test_overdue_cases_are_escalated_by_the_scheduler(): void
    {
        $case = $this->workflow()->register(['description' => 'Old case'], $this->user(), CaseChannel::CallCentre);
        $case->forceFill(['due_at' => now()->subDay()])->save();

        $this->artisan('hgrm:escalate-overdue')->assertSuccessful();

        $case->refresh();
        $this->assertSame(AssignedLevel::District, $case->assigned_level);
        $this->assertNotNull($case->escalated_at);
    }

    public function test_sensitive_cases_alert_immediately_and_are_hidden_from_users_without_permission(): void
    {
        Notification::fake();
        $supervisor = $this->user('supervisor');
        $zomba = District::query()->where('name', 'Zomba')->first();
        $officer = $this->user('district_officer', ['district_id' => $zomba->id]);
        $gbv = CaseType::query()->where('code', 'GRV_GBV')->first();

        $case = $this->workflow()->register(['description' => 'GBV report', 'case_type_id' => $gbv->id, 'district_id' => $zomba->id], $this->user(), CaseChannel::CallCentre);

        Notification::assertSentTo($supervisor, CaseAlert::class, fn ($n) => $n->event === 'high_priority');
        $this->assertFalse(GrmCase::query()->visibleTo($officer)->whereKey($case->id)->exists());
        $this->assertTrue(GrmCase::query()->visibleTo($supervisor)->whereKey($case->id)->exists());
    }

    public function test_personal_data_is_encrypted_at_rest(): void
    {
        $this->workflow()->register(['description' => 'x', 'complainant' => ['first_name' => 'Chikondi', 'phone' => '0888111222']], $this->user(), CaseChannel::CallCentre);
        $raw = \DB::table('complainants')->first();

        $this->assertStringNotContainsString('Chikondi', (string) $raw->first_name);
        $this->assertStringNotContainsString('0888111222', (string) $raw->phone);
        $this->assertNotNull($raw->phone_hash);
    }
}
