<?php

namespace App\Http\Controllers\Web;

use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Programme;
use App\Services\AuditLogger;
use App\Services\CaseQuery;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Predefined + filterable reports (FRQ054–FRQ058). Aggregates only: no personal data. */
class ReportController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        $filters = $request->only(['programme_id', 'district_id', 'from', 'to', 'kind']);

        return view('reports.index', [
            'filters' => $filters,
            'summary' => $dashboard->summary($request->user(), $filters),
            'districtPerformance' => $this->districtPerformance($request, $filters),
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
            'programmes' => Programme::query()->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->only(['programme_id', 'district_id', 'from', 'to', 'kind']);
        $rows = $this->districtPerformance($request, $filters);
        AuditLogger::log('report.exported', null, [], ['filters' => $filters]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['District', 'Received', 'Open', 'Resolved', 'Overdue', 'Escalated', 'Resolution rate %', 'Avg days to resolve']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->district, $r->received, $r->open, $r->resolved, $r->overdue, $r->escalated, $r->rate, $r->avg_days]);
            }
            fclose($out);
        }, 'hgrm-district-performance-'.now()->format('Ymd').'.csv');
    }

    /** District benchmarking (FRQ063). */
    private function districtPerformance(Request $request, array $filters)
    {
        $open = "'".implode("','", CaseStatus::open())."'";
        $done = "'resolved','feedback_given','closed'";
        $now = now()->toDateTimeString();

        return CaseQuery::for($request->user(), $filters)
            ->leftJoin('districts', 'districts.id', '=', 'grm_cases.district_id')
            ->select([
                DB::raw("coalesce(districts.name, 'Unknown') as district"),
                DB::raw('count(*) as received'),
                DB::raw("sum(case when grm_cases.status in ({$open}) then 1 else 0 end) as open"),
                DB::raw("sum(case when grm_cases.status in ({$done}) then 1 else 0 end) as resolved"),
                DB::raw("sum(case when grm_cases.status in ({$open}) and grm_cases.due_at < '{$now}' then 1 else 0 end) as overdue"),
                DB::raw('sum(case when grm_cases.escalated_at is not null then 1 else 0 end) as escalated'),
            ])
            ->groupBy('district')->orderByDesc('received')->get()
            ->each(function ($r) use ($request, $filters) {
                $r->rate = $r->received ? round($r->resolved / $r->received * 100, 1) : 0;
                $resolved = CaseQuery::for($request->user(), $filters)->whereNotNull('resolved_at')
                    ->when($r->district !== 'Unknown', fn ($q) => $q->whereHas('district', fn ($d) => $d->where('name', $r->district)), fn ($q) => $q->whereNull('district_id'))
                    ->get(['created_at', 'resolved_at']);
                $r->avg_days = $resolved->isEmpty() ? 0 : round($resolved->avg(fn ($c) => $c->created_at->diffInHours($c->resolved_at) / 24), 1);
            });
    }
}
