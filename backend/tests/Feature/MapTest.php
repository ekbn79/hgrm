<?php

namespace Tests\Feature;

use App\Enums\CaseChannel;
use App\Models\CaseType;
use App\Models\District;
use App\Services\CaseWorkflow;
use Tests\TestCase;

class MapTest extends TestCase
{
    public function test_map_counts_districts_and_never_plots_sensitive_cases(): void
    {
        $zomba = District::query()->where('code', 'ZA')->first();
        $this->assertNotNull($zomba->latitude);
        $wf = app(CaseWorkflow::class);
        $operator = $this->user();
        $plain = $wf->register(['description' => 'Payment missed', 'district_id' => $zomba->id, 'latitude' => -15.38, 'longitude' => 35.33], $operator, CaseChannel::Mobile);
        $gbv = $wf->register(['description' => 'GBV report', 'district_id' => $zomba->id, 'latitude' => -15.40, 'longitude' => 35.30,
            'case_type_id' => CaseType::query()->where('code', 'GRV_GBV')->value('id')], $operator, CaseChannel::Mobile);

        // A supervisor may see the sensitive case in lists, but it is still not plotted.
        $res = $this->actingAs($this->user('supervisor'))->get('/map')->assertOk();
        $points = $res->viewData('points');
        $this->assertContains($plain->reference, $points->pluck('ref'));
        $this->assertNotContains($gbv->reference, $points->pluck('ref'));
        $this->assertSame(2, $res->viewData('districtData')->firstWhere('name', 'Zomba')['total']);
    }
}
