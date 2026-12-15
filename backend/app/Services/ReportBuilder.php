<?php

namespace App\Services;

use App\Enums\CaseStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aggregate case reports grouped by one dimension (FRQ054–FRQ058, FRQ063). Rows hold counts only, never personal data,
 * and are always computed within the user's own data scope.
 */
class ReportBuilder
{
    public const GROUPS = [
        'district' => 'District',
        'region' => 'Region',
        'programme' => 'Programme',
        'case_type' => 'Case type',
        'kind' => 'Kind (grievance, query, …)',
        'channel' => 'Channel',
        'status' => 'Status',
        'assigned_level' => 'Level',
        'month' => 'Month received',
    ];

    public const FILTER_KEYS = ['programme_id', 'district_id', 'from', 'to', 'kind', 'channel', 'status', 'case_type_id', 'assigned_level'];

    /** @return Collection<int, object{label: string, received: int, open: int, resolved: int, overdue: int, escalated: int, rate: float, avg_days: float}> */
    public function run(User $user, array $filters, string $groupBy): Collection
    {
        $groupBy = array_key_exists($groupBy, self::GROUPS) ? $groupBy : 'district';
        $filters = array_intersect_key($filters, array_flip(self::FILTER_KEYS));
        $open = CaseStatus::open();
        $done = [CaseStatus::Resolved->value, CaseStatus::FeedbackGiven->value, CaseStatus::Closed->value];
        $in = fn (array $v) => implode(',', array_fill(0, count($v), '?'));

        $q = $this->grouped(CaseQuery::for($user, $filters, true), $groupBy)
            ->selectRaw('count(*) as received')
            ->selectRaw("sum(case when grm_cases.status in ({$in($open)}) then 1 else 0 end) as open_count", $open)
            ->selectRaw("sum(case when grm_cases.status in ({$in($done)}) then 1 else 0 end) as resolved", $done)
            ->selectRaw("sum(case when grm_cases.status in ({$in($open)}) and grm_cases.due_at < ? then 1 else 0 end) as overdue", [...$open, now()])
            ->selectRaw('sum(case when grm_cases.escalated_at is not null then 1 else 0 end) as escalated')
            ->groupBy('label')->orderByDesc('received');

        // Average days to resolve, worked out in PHP so it is the same on MySQL and SQLite.
        $durations = $this->grouped(CaseQuery::for($user, $filters, true)->whereNotNull('grm_cases.resolved_at'), $groupBy)
            ->addSelect('grm_cases.created_at', 'grm_cases.resolved_at')->toBase()->get()
            ->groupBy('label')->map(fn ($g) => round($g->avg(fn ($r) => (strtotime($r->resolved_at) - strtotime($r->created_at)) / 86400), 1));

        $rows = $q->toBase()->get()->map(fn ($r) => (object) [
            'label' => $this->label($groupBy, (string) $r->label),
            'received' => (int) $r->received,
            'open' => (int) $r->open_count,
            'resolved' => (int) $r->resolved,
            'overdue' => (int) $r->overdue,
            'escalated' => (int) $r->escalated,
            'rate' => $r->received ? round($r->resolved / $r->received * 100, 1) : 0.0,
            'avg_days' => (float) ($durations[$r->label] ?? 0),
        ]);

        return $groupBy === 'month' ? $rows->sortBy('label')->values() : $rows;
    }

    public static function totals(Collection $rows): object
    {
        $received = $rows->sum('received');
        $resolved = $rows->sum('resolved');

        return (object) [
            'label' => 'Total', 'received' => $received, 'open' => $rows->sum('open'), 'resolved' => $resolved,
            'overdue' => $rows->sum('overdue'), 'escalated' => $rows->sum('escalated'),
            'rate' => $received ? round($resolved / $received * 100, 1) : 0.0,
            'avg_days' => $resolved ? round($rows->sum(fn ($r) => $r->avg_days * $r->resolved) / max(1, $rows->where('avg_days', '>', 0)->sum('resolved')), 1) : 0.0,
        ];
    }

    private function grouped(Builder $q, string $groupBy): Builder
    {
        return match ($groupBy) {
            'district' => $q->leftJoin('districts', 'districts.id', '=', 'grm_cases.district_id')->select(DB::raw("coalesce(districts.name, 'Unknown') as label")),
            'region' => $q->leftJoin('districts', 'districts.id', '=', 'grm_cases.district_id')->leftJoin('regions', 'regions.id', '=', 'districts.region_id')
                ->select(DB::raw("coalesce(regions.name, 'Unknown') as label")),
            'programme' => $q->leftJoin('programmes', 'programmes.id', '=', 'grm_cases.programme_id')->select(DB::raw("coalesce(programmes.code, 'Unassigned') as label")),
            'case_type' => $q->leftJoin('case_types', 'case_types.id', '=', 'grm_cases.case_type_id')->select(DB::raw("coalesce(case_types.name, 'Not classified') as label")),
            'kind' => $q->leftJoin('case_types', 'case_types.id', '=', 'grm_cases.case_type_id')->select(DB::raw("coalesce(case_types.kind, 'unclassified') as label")),
            'channel' => $q->select('grm_cases.channel as label'),
            'status' => $q->select('grm_cases.status as label'),
            'assigned_level' => $q->select('grm_cases.assigned_level as label'),
            'month' => $q->select(DB::raw(DB::connection()->getDriverName() === 'sqlite' ? "strftime('%Y-%m', grm_cases.created_at) as label" : "date_format(grm_cases.created_at, '%Y-%m') as label")),
        };
    }

    private function label(string $groupBy, string $value): string
    {
        return in_array($groupBy, ['channel', 'status', 'assigned_level', 'kind'], true) ? ucfirst(str_replace('_', ' ', $value)) : $value;
    }
}
