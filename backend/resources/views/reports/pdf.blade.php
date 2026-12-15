<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { font-size: 16px; margin: 0; }
        .muted { color: #64748b; }
        .kpis { width: 100%; margin: 14px 0; border-collapse: separate; border-spacing: 6px 0; }
        .kpis td { background: #f1f5f9; border-radius: 6px; padding: 8px; }
        .kpis .v { font-size: 15px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th { background: #0f172a; color: #fff; text-align: left; padding: 5px 6px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 4px 6px; }
        table.data tr.total td { font-weight: bold; border-top: 2px solid #0f172a; }
        .num { text-align: right; }
        footer { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 8px; color: #94a3b8; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="muted">HGRM MIS · {{ $filterText }} · generated {{ now()->format('d M Y H:i') }} for {{ $user->name }} (figures within this user's data access)</div>

    @if($kpis)
        <table class="kpis"><tr>
            <td><div class="muted">Received</div><div class="v">{{ $kpis['total'] }}</div></td>
            <td><div class="muted">Open</div><div class="v">{{ $kpis['open'] }}</div></td>
            <td><div class="muted">Overdue</div><div class="v">{{ $kpis['overdue'] }}</div></td>
            <td><div class="muted">Resolution rate</div><div class="v">{{ $kpis['resolution_rate'] }}%</div></td>
            <td><div class="muted">Avg. days to resolve</div><div class="v">{{ $kpis['avg_resolution_days'] }}</div></td>
            <td><div class="muted">Satisfaction (1–5)</div><div class="v">{{ $kpis['satisfaction'] ?: '–' }}</div></td>
        </tr></table>
    @endif

    <table class="data">
        <thead><tr><th>{{ $groupLabel }}</th><th class="num">Received</th><th class="num">Open</th><th class="num">Resolved</th><th class="num">Overdue</th><th class="num">Escalated</th><th class="num">Resolution rate</th><th class="num">Avg days</th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            <tr><td>{{ $r->label }}</td><td class="num">{{ $r->received }}</td><td class="num">{{ $r->open }}</td><td class="num">{{ $r->resolved }}</td><td class="num">{{ $r->overdue }}</td><td class="num">{{ $r->escalated }}</td><td class="num">{{ $r->rate }}%</td><td class="num">{{ $r->avg_days }}</td></tr>
        @empty
            <tr><td colspan="8" class="muted">No cases match these filters.</td></tr>
        @endforelse
        @if($rows->isNotEmpty())
            <tr class="total"><td>Total</td><td class="num">{{ $totals->received }}</td><td class="num">{{ $totals->open }}</td><td class="num">{{ $totals->resolved }}</td><td class="num">{{ $totals->overdue }}</td><td class="num">{{ $totals->escalated }}</td><td class="num">{{ $totals->rate }}%</td><td class="num">{{ $totals->avg_days }}</td></tr>
        @endif
        </tbody>
    </table>
    <footer>Ministry of Gender, Community Development and Social Welfare · Harmonised Grievance Redress Mechanism · aggregate figures only, no personal data</footer>
</body>
</html>
