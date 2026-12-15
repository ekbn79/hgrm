<?php

namespace App\Http\Controllers\Web;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Programme;
use App\Services\CaseQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Geographical view (FRQ057, FRQ072): case counts per district and GPS-tagged cases.
 * Sensitive cases (GBV, SEA, …) are never plotted as points, so a victim's location cannot be read off the map.
 */
class MapController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->only(['programme_id', 'district_id', 'from', 'to', 'kind', 'status']);
        $user = $request->user();
        $open = CaseStatus::open();

        $counts = CaseQuery::for($user, $filters, true)
            ->select('district_id', DB::raw('count(*) as total'))
            ->selectRaw('sum(case when status in ('.implode(',', array_fill(0, count($open), '?')).') then 1 else 0 end) as open_count', $open)
            ->selectRaw('sum(case when due_at < ? and status in ('.implode(',', array_fill(0, count($open), '?')).') then 1 else 0 end) as overdue', [now(), ...$open])
            ->groupBy('district_id')->get()->keyBy('district_id');

        $districts = District::query()->whereNotNull('latitude')->orderBy('name')->get()
            ->map(fn (District $d) => [
                'id' => $d->id, 'name' => $d->name, 'lat' => (float) $d->latitude, 'lng' => (float) $d->longitude,
                'total' => (int) ($counts[$d->id]->total ?? 0), 'open' => (int) ($counts[$d->id]->open_count ?? 0), 'overdue' => (int) ($counts[$d->id]->overdue ?? 0),
            ])->filter(fn ($d) => $d['total'] > 0)->values();

        $points = CaseQuery::for($user, $filters)
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->where(fn (Builder $w) => $w->whereNull('case_type_id')->orWhereHas('caseType', fn (Builder $t) => $t->where('is_sensitive', false)))
            ->latest()->limit(2000)->get(['reference', 'status', 'latitude', 'longitude'])
            ->map(fn ($c) => ['ref' => $c->reference, 'status' => $c->status->value, 'lat' => (float) $c->latitude, 'lng' => (float) $c->longitude, 'url' => route('cases.show', $c)]);

        return view('map', [
            'filters' => $filters,
            'districtData' => $districts,
            'points' => $points,
            'tileUrl' => config('services.map.tile_url'),
            'tileAttribution' => config('services.map.attribution'),
            'districtOptions' => District::query()->orderBy('name')->get(['id', 'name']),
            'programmes' => Programme::query()->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }
}
