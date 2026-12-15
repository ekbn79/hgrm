<x-layouts.app title="Reports" subtitle="Aggregate figures only — no personal data">
    @php $k = $summary['kpis']; @endphp
    <form class="card mb-6 flex flex-wrap items-end gap-3 p-4 print:hidden">
        <div><label class="label">Programme</label><select name="programme_id" class="input w-48"><option value="">All</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected(($filters['programme_id'] ?? '') == $p->id)>{{ $p->code }}</option>@endforeach</select></div>
        <div><label class="label">District</label><select name="district_id" class="input w-48"><option value="">All</option>@foreach($districts as $d)<option value="{{ $d->id }}" @selected(($filters['district_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div><label class="label">Kind</label><select name="kind" class="input w-40"><option value="">All</option>@foreach(\App\Enums\CaseKind::cases() as $kd)<option value="{{ $kd->value }}" @selected(($filters['kind'] ?? '') === $kd->value)>{{ $kd->label() }}</option>@endforeach</select></div>
        <div><label class="label">From</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input"></div>
        <div><label class="label">To</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input"></div>
        <button class="btn-primary">Run</button>
        <a href="{{ route('reports.export', $filters) }}" class="btn-secondary">Export CSV (Excel)</a>
        <a href="{{ route('reports.pdf', $filters) }}" class="btn-secondary">Download PDF</a>
        <a href="{{ route('reports.custom') }}" class="btn-secondary">Custom reports</a>
    </form>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
        <x-stat label="Received" :value="$k['total']" />
        <x-stat label="Open" :value="$k['open']" tone="accent" />
        <x-stat label="Resolution rate" :value="$k['resolution_rate'].'%'" tone="sky" />
        <x-stat label="Avg. days to resolve" :value="$k['avg_resolution_days']" tone="amber" />
        <x-stat label="Escalated" :value="$k['escalated']" tone="rose" />
    </div>

    <div class="card mb-6 p-5"><h3 class="mb-3 text-sm font-bold">Monthly received vs resolved</h3><div class="h-64"><canvas id="monthly"></canvas></div></div>

    <div class="card overflow-x-auto">
        <h3 class="px-5 pt-5 text-sm font-bold">District performance (benchmark)</h3>
        <table class="mt-3 min-w-full divide-y divide-slate-200 dark:divide-white/5">
            <thead><tr>@foreach(['District', 'Received', 'Open', 'Resolved', 'Overdue', 'Escalated', 'Resolution rate', 'Avg days'] as $h)<th class="table-th">{{ $h }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach($districtPerformance as $r)
                <tr>
                    <td class="table-td font-semibold">{{ $r->label }}</td><td class="table-td">{{ $r->received }}</td><td class="table-td">{{ $r->open }}</td>
                    <td class="table-td">{{ $r->resolved }}</td><td class="table-td {{ $r->overdue ? 'text-rose-500' : '' }}">{{ $r->overdue }}</td><td class="table-td">{{ $r->escalated }}</td>
                    <td class="table-td"><div class="flex items-center gap-2"><div class="h-1.5 w-24 rounded-full bg-slate-200 dark:bg-white/10"><div class="h-1.5 rounded-full bg-gradient-to-r from-brand-500 to-accent-500" style="width: {{ min(100, $r->rate) }}%"></div></div>{{ $r->rate }}%</div></td>
                    <td class="table-td">{{ $r->avg_days }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <script type="module">
        const m = @json($summary['monthly']);
        hgrmChart(document.getElementById('monthly'), 'bar', m.map(x => x.month), [{ label: 'Received', data: m.map(x => x.received) }, { label: 'Resolved', data: m.map(x => x.resolved) }]);
    </script>
</x-layouts.app>
