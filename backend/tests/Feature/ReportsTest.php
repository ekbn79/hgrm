<?php

namespace Tests\Feature;

use App\Enums\CaseChannel;
use App\Models\District;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SavedReport;
use App\Services\CaseWorkflow;
use App\Services\ReportBuilder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    private function seedCases(): void
    {
        $wf = app(CaseWorkflow::class);
        $op = $this->user();
        foreach (['ZA', 'ZA', 'BT'] as $code) {
            $wf->register(['description' => 'Report test case', 'district_id' => District::query()->where('code', $code)->value('id')], $op, CaseChannel::CallCentre);
        }
    }

    public function test_custom_report_groups_and_exports(): void
    {
        $this->seedCases();
        $manager = $this->user('manager');
        foreach (array_keys(ReportBuilder::GROUPS) as $group) {
            $this->actingAs($manager)->get("/reports/custom?group_by={$group}&from=2020-01-01")->assertOk();
        }
        $rows = $this->actingAs($manager)->get('/reports/custom?group_by=district')->viewData('rows');
        $this->assertSame(2, $rows->firstWhere('label', 'Zomba')->received);

        $this->actingAs($manager)->get('/reports/custom?group_by=channel&format=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $pdf = $this->actingAs($manager)->get('/reports/custom?group_by=district&format=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->actingAs($manager)->get('/reports/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_district_officer_report_is_limited_to_their_district(): void
    {
        $this->seedCases();
        $officer = $this->user('district_officer', ['district_id' => District::query()->where('code', 'BT')->value('id')]);
        $rows = $this->actingAs($officer)->get('/reports/custom?group_by=district')->viewData('rows');
        $this->assertSame(['Blantyre'], $rows->pluck('label')->all());
    }

    public function test_policy_maker_sees_national_totals_but_no_cases(): void
    {
        $this->seedCases();
        $pm = $this->user('policy_maker');
        $rows = $this->actingAs($pm)->get('/reports/custom?group_by=district')->viewData('rows');
        $this->assertSame(3, $rows->sum('received'));
        $this->assertSame(0, $this->actingAs($pm)->get('/map')->viewData('points')->count());
        $this->actingAs($pm)->get('/cases')->assertOk()->assertDontSee('Report test case');
    }

    public function test_seeding_again_keeps_role_changes(): void
    {
        $role = Role::query()->where('slug', 'operator')->first();
        $role->permissions()->detach(Permission::query()->where('slug', 'dashboard.view')->value('id'));
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->assertFalse($role->permissions()->where('slug', 'dashboard.view')->exists());
    }

    public function test_saved_report_is_scheduled_and_emailed_as_pdf(): void
    {
        Mail::fake();
        $this->seedCases();
        $manager = $this->user('manager');
        $this->actingAs($manager)->post('/reports/saved', ['name' => 'Weekly district', 'group_by' => 'district', 'schedule' => 'weekly', 'recipients' => 'not-an-email'])
            ->assertSessionHasErrors();
        $this->actingAs($manager)->post('/reports/saved', ['name' => 'Weekly district', 'group_by' => 'district', 'schedule' => 'weekly', 'recipients' => 'me@example.org, team@example.org', 'from' => '2020-01-01'])
            ->assertRedirect();
        $report = SavedReport::query()->firstOrFail();
        $this->assertSame(['from' => '2020-01-01'], $report->filters);
        $this->actingAs($manager)->get("/reports/saved/{$report->id}")->assertRedirect();

        Carbon::setTestNow(Carbon::parse('next tuesday 06:00'));
        $this->artisan('hgrm:send-scheduled-reports')->assertSuccessful();
        $this->assertNull($report->refresh()->last_sent_at);

        Carbon::setTestNow(Carbon::parse('next monday 06:00'));
        $this->artisan('hgrm:send-scheduled-reports')->assertSuccessful();
        $this->assertNotNull($report->refresh()->last_sent_at);
        Carbon::setTestNow();
    }

    public function test_private_saved_report_is_hidden_from_others(): void
    {
        $report = SavedReport::query()->create(['user_id' => $this->user('manager')->id, 'name' => 'Mine', 'group_by' => 'district', 'filters' => [], 'schedule' => 'none']);
        $this->actingAs($this->user('manager'))->get("/reports/saved/{$report->id}")->assertNotFound();
        $this->actingAs($this->user('manager'))->delete("/reports/saved/{$report->id}")->assertForbidden();
    }
}
