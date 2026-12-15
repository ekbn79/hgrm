<x-layouts.app title="Cases" subtitle="Search and filter grievances, claims, suggestions and queries">
    <form class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6" x-data>
        <div class="lg:col-span-2"><label class="label">Search</label><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Case no., ML/form no., village" class="input"></div>
        <div><label class="label">Status</label>
            <select name="status" class="input"><option value="">Any</option>@foreach($statuses as $s)<option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
        <div><label class="label">Kind</label>
            <select name="kind" class="input"><option value="">Any</option>@foreach($kinds as $k)<option value="{{ $k->value }}" @selected(($filters['kind'] ?? '') === $k->value)>{{ $k->label() }}</option>@endforeach</select></div>
        <div><label class="label">Programme</label>
            <select name="programme_id" class="input"><option value="">Any</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected(($filters['programme_id'] ?? '') == $p->id)>{{ $p->code }}</option>@endforeach</select></div>
        <div><label class="label">District</label>
            <select name="district_id" class="input"><option value="">Any</option>@foreach($districts as $d)<option value="{{ $d->id }}" @selected(($filters['district_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div><label class="label">Channel</label>
            <select name="channel" class="input"><option value="">Any</option>@foreach($channels as $c)<option value="{{ $c->value }}" @selected(($filters['channel'] ?? '') === $c->value)>{{ $c->label() }}</option>@endforeach</select></div>
        <div><label class="label">Priority</label>
            <select name="priority" class="input"><option value="">Any</option>@foreach($priorities as $p)<option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>@endforeach</select></div>
        <div><label class="label">From</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input"></div>
        <div><label class="label">To</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input"></div>
        <div class="flex flex-wrap items-end gap-3 text-sm lg:col-span-2">
            <label class="flex items-center gap-2"><input type="checkbox" name="overdue" value="1" @checked(!empty($filters['overdue']))> Overdue</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="duplicates" value="1" @checked(!empty($filters['duplicates']))> Repeat callers</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="mine" value="1" @checked(!empty($filters['mine']))> Mine</label>
        </div>
        <div class="flex items-end gap-2 lg:col-span-6">
            <button class="btn-primary">Filter</button>
            <a href="{{ route('cases.index') }}" class="btn-secondary">Reset</a>
            @can('cases.export')<a href="{{ route('cases.export', request()->query()) }}" class="btn-secondary ml-auto">Export CSV</a>@endcan
        </div>
    </form>

    <div class="card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5">
            <thead><tr>
                <th class="table-th">Case</th><th class="table-th">Type</th><th class="table-th">Programme</th><th class="table-th">District</th>
                <th class="table-th">Status</th><th class="table-th">Priority</th><th class="table-th">Level</th><th class="table-th">Due</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @forelse($cases as $c)
                <tr class="cursor-pointer hover:bg-slate-50 dark:hover:bg-white/5" onclick="location.href='{{ route('cases.show', $c) }}'">
                    <td class="table-td"><a href="{{ route('cases.show', $c) }}" class="font-semibold text-brand-600 dark:text-brand-400">{{ $c->reference }}</a>
                        <div class="text-xs text-slate-500">{{ $c->channel->label() }} · {{ $c->created_at->format('d M Y') }}</div>
                        @if($c->is_possible_duplicate)<span class="badge mt-1 bg-amber-500/15 text-amber-600 dark:text-amber-300">Repeat caller</span>@endif</td>
                    <td class="table-td">{{ $c->caseType?->name ?? 'Unclassified' }}<div class="text-xs text-slate-500">{{ $c->caseType?->kind?->label() }}</div></td>
                    <td class="table-td">{{ $c->programme?->code ?? '–' }}</td>
                    <td class="table-td">{{ $c->district?->name ?? '–' }}</td>
                    <td class="table-td"><x-status-badge :status="$c->status" /></td>
                    <td class="table-td"><x-priority-badge :priority="$c->priority" /></td>
                    <td class="table-td">{{ $c->assigned_level->label() }}<div class="text-xs text-slate-500">{{ $c->assignee?->name }}</div></td>
                    <td class="table-td {{ $c->isOverdue() ? 'font-semibold text-rose-500' : '' }}">{{ $c->due_at?->format('d M') ?? '–' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">No cases match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $cases->links() }}</div>
</x-layouts.app>
