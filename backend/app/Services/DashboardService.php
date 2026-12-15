<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** KPIs and chart series (FRQ045–FRQ064). Counts are always computed within the user's data scope. */
class DashboardService
{
    public function summary(User $user, array $filters = []): array
    {
        $base = fn () => CaseQuery::for($user, $filters, true);

        $total = $base()->count();
        $open = $base()->open()->count();
        $resolvedOrBetter = $base()->whereIn('status', [CaseStatus::Resolved->value, CaseStatus::FeedbackGiven->value, CaseStatus::Closed->value])->count();
        $avgDays = $this->avgResolutionDays($base());

        return [
            'kpis' => [
                'total' => $total,
                'open' => $open, // feedback-given cases are excluded (TOR m)
                'under_investigation' => $base()->whereIn('status', [CaseStatus::Referred->value, CaseStatus::UnderInvestigation->value])->count(),
                'awaiting_feedback' => $base()->where('status', CaseStatus::Resolved->value)->count(),
                'overdue' => $base()->overdue()->count(),
                'escalated' => $base()->open()->whereNotNull('escalated_at')->count(),
                'duplicates' => $base()->open()->where('is_possible_duplicate', true)->count(),
                'resolution_rate' => $total ? round($resolvedOrBetter / $total * 100, 1) : 0,
                'avg_resolution_days' => $avgDays,
                'satisfaction' => round((float) $base()->whereNotNull('satisfaction_rating')->avg('satisfaction_rating'), 1),
            ],
            'by_status' => $this->group($base(), 'status'),
            'by_channel' => $this->group($base(), 'channel'),
            'by_kind' => $base()->join('case_types', 'case_types.id', '=', 'grm_cases.case_type_id')
                ->select('case_types.kind as label', DB::raw('count(*) as value'))->groupBy('case_types.kind')->get(),
            'by_programme' => $base()->leftJoin('programmes', 'programmes.id', '=', 'grm_cases.programme_id')
                ->select(DB::raw("coalesce(programmes.code, 'Unassigned') as label"), DB::raw('count(*) as value'))->groupBy('label')->orderByDesc('value')->get(),
            'by_district' => $base()->leftJoin('districts', 'districts.id', '=', 'grm_cases.district_id')
                ->select(DB::raw("coalesce(districts.name, 'Unknown') as label"), DB::raw('count(*) as value'),
                    DB::raw("sum(case when grm_cases.status in ('".implode("','", CaseStatus::open())."') then 1 else 0 end) as open_count"))
                ->groupBy('label')->orderByDesc('value')->limit(30)->get(),
            'by_top_types' => $base()->join('case_types', 'case_types.id', '=', 'grm_cases.case_type_id')
                ->select('case_types.name as label', DB::raw('count(*) as value'))->groupBy('case_types.name')->orderByDesc('value')->limit(8)->get(),
            'monthly' => $this->monthly($base()),
        ];
    }

    private function group($query, string $column)
    {
        return $query->select("grm_cases.{$column} as label", DB::raw('count(*) as value'))->groupBy("grm_cases.{$column}")->get();
    }

    private function monthly($query): array
    {
        $rows = $query->where('grm_cases.created_at', '>=', now()->subMonths(11)->startOfMonth())
            ->get(['grm_cases.created_at', 'grm_cases.status'])
            ->groupBy(fn ($c) => $c->created_at->format('Y-m'));
        $out = [];
        for ($i = 11; $i >= 0; $i--) {
            $key = now()->subMonths($i)->format('Y-m');
            $group = $rows->get($key, collect());
            $out[] = [
                'month' => $key,
                'received' => $group->count(),
                'resolved' => $group->whereIn('status', [CaseStatus::Resolved, CaseStatus::FeedbackGiven, CaseStatus::Closed])->count(),
            ];
        }

        return $out;
    }

    private function avgResolutionDays($query): float
    {
        $rows = $query->whereNotNull('resolved_at')->get(['grm_cases.created_at', 'grm_cases.resolved_at']);
        if ($rows->isEmpty()) {
            return 0;
        }

        return round($rows->avg(fn ($c) => $c->created_at->diffInHours($c->resolved_at) / 24), 1);
    }
}
