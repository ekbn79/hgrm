<x-layouts.app title="{{ __('Dashboard') }}" subtitle="{{ __('Live overview of grievances across programmes and districts') }}">
    @php $k = $data['kpis']; @endphp
    <form class="mb-6 flex flex-wrap items-end gap-3">
        <div><label class="label">{{ __('Programme') }}</label>
            <select name="programme_id" class="input w-44"><option value="">{{ __('All') }}</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected(($filters['programme_id'] ?? '') == $p->id)>{{ $p->code }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('District') }}</label>
            <select name="district_id" class="input w-44"><option value="">{{ __('All') }}</option>@foreach($districts as $d)<option value="{{ $d->id }}" @selected(($filters['district_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input"></div>
        <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input"></div>
        <button class="btn-secondary">{{ __('Apply') }}</button>
    </form>

    <div class="relative mb-6 overflow-hidden rounded-3xl bg-gradient-to-br from-ink-800 via-ink-900 to-ink-950 p-6 text-white ring-1 ring-white/10">
        <div class="pointer-events-none absolute -top-24 right-0 h-64 w-64 rounded-full bg-accent-500/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-10 h-64 w-64 rounded-full bg-brand-500/25 blur-3xl"></div>
        <div class="relative grid gap-6 md:grid-cols-[1.2fr_2fr]">
            <div>
                <p class="text-xs font-semibold tracking-widest text-slate-400 uppercase">{{ __('Open cases') }}</p>
                <p class="mt-2 text-6xl font-black tracking-tight">{{ number_format($k['open']) }}</p>
                <p class="mt-2 text-sm text-slate-400">of {{ number_format($k['total']) }} received · <span class="text-brand-400">{{ $k['resolution_rate'] }}% resolved</span></p>
                <div class="mt-5 flex gap-2">
                    @can('cases.create')<a href="{{ route('cases.create') }}" class="btn-primary">+ Present a case</a>@endcan
                    <a href="{{ route('cases.index', ['overdue' => 1]) }}" class="btn !bg-white/10 !text-white hover:!bg-white/20">Overdue ({{ $k['overdue'] }})</a>
                </div>
            </div>
            <div class="h-48"><canvas id="trend"></canvas></div>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4 xl:grid-cols-6">
        <x-stat label="Under investigation" :value="$k['under_investigation']" tone="accent" :href="route('cases.index', ['status' => ['referred', 'under_investigation']])" />
        <x-stat label="Awaiting feedback" :value="$k['awaiting_feedback']" tone="sky" hint="Resolved, caller not yet told" :href="route('cases.index', ['status' => 'resolved'])" />
        <x-stat label="Overdue" :value="$k['overdue']" tone="rose" :href="route('cases.index', ['overdue' => 1])" />
        <x-stat label="Escalated" :value="$k['escalated']" tone="amber" :href="route('cases.index', ['escalated' => 1])" />
        <x-stat label="Repeat callers" :value="$k['duplicates']" tone="amber" hint="Possible duplicates" :href="route('cases.index', ['duplicates' => 1])" />
        <x-stat label="Avg. days to resolve" :value="$k['avg_resolution_days']" hint="Satisfaction {{ $k['satisfaction'] ?: '–' }}/5" />
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <div class="card p-5"><h3 class="mb-3 text-sm font-bold">{{ __('By status') }}</h3><div class="h-56"><canvas id="status"></canvas></div></div>
        <div class="card p-5"><h3 class="mb-3 text-sm font-bold">{{ __('By channel') }}</h3><div class="h-56"><canvas id="channel"></canvas></div></div>
        <div class="card p-5"><h3 class="mb-3 text-sm font-bold">{{ __('By kind') }}</h3><div class="h-56"><canvas id="kind"></canvas></div></div>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <div class="card p-5"><h3 class="mb-3 text-sm font-bold">{{ __('Cases by district') }}</h3><div class="h-72"><canvas id="district"></canvas></div></div>
        <div class="card p-5"><h3 class="mb-3 text-sm font-bold">{{ __('Top case types') }}</h3><div class="h-72"><canvas id="types"></canvas></div></div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card overflow-hidden">
            <h3 class="border-b border-slate-200/70 px-5 py-4 text-sm font-bold dark:border-white/5">{{ __('Needs attention') }}</h3>
            @forelse($attention as $c)
                <a href="{{ route('cases.show', $c) }}" class="flex items-center gap-3 border-b border-slate-100 px-5 py-3 hover:bg-slate-50 dark:border-white/5 dark:hover:bg-white/5">
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold">{{ $c->reference }}</p><p class="truncate text-xs text-slate-500">{{ $c->caseType?->name ?? 'Unclassified' }} · {{ $c->district?->name ?? '–' }}</p></div>
                    <x-priority-badge :priority="$c->priority" />
                    @if($c->isOverdue())<span class="badge bg-rose-500/15 text-rose-500">{{ __('Overdue') }}</span>@endif
                </a>
            @empty
                <p class="px-5 py-6 text-sm text-slate-500">Nothing overdue or high priority. 🎉</p>
            @endforelse
        </div>
        <div class="card overflow-hidden">
            <h3 class="border-b border-slate-200/70 px-5 py-4 text-sm font-bold dark:border-white/5">{{ __('Latest cases') }}</h3>
            @foreach($recent as $c)
                <a href="{{ route('cases.show', $c) }}" class="flex items-center gap-3 border-b border-slate-100 px-5 py-3 hover:bg-slate-50 dark:border-white/5 dark:hover:bg-white/5">
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold">{{ $c->reference }}</p><p class="truncate text-xs text-slate-500">{{ $c->channel->label() }} · {{ $c->created_at->diffForHumans() }}</p></div>
                    <x-status-badge :status="$c->status" />
                </a>
            @endforeach
        </div>
    </div>

    <script type="module">
        const d = @json($data);
        const lbl = (rows, map = {}) => rows.map(r => map[r.label] ?? String(r.label ?? 'Unknown').replaceAll('_', ' '));
        hgrmChart(document.getElementById('trend'), 'line', d.monthly.map(m => m.month), [
            { label: 'Received', data: d.monthly.map(m => m.received) },
            { label: 'Resolved', data: d.monthly.map(m => m.resolved) },
        ]);
        hgrmChart(document.getElementById('status'), 'doughnut', lbl(d.by_status), [{ data: d.by_status.map(r => r.value) }]);
        hgrmChart(document.getElementById('channel'), 'doughnut', lbl(d.by_channel), [{ data: d.by_channel.map(r => r.value) }]);
        hgrmChart(document.getElementById('kind'), 'doughnut', lbl(d.by_kind), [{ data: d.by_kind.map(r => r.value) }]);
        hgrmChart(document.getElementById('district'), 'bar', lbl(d.by_district), [
            { label: 'Total', data: d.by_district.map(r => r.value) },
            { label: 'Open', data: d.by_district.map(r => r.open_count) },
        ]);
        hgrmChart(document.getElementById('types'), 'bar', lbl(d.by_top_types), [{ label: 'Cases', data: d.by_top_types.map(r => r.value) }], { indexAxis: 'y' });
    </script>
</x-layouts.app>
