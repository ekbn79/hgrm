<x-layouts.app title="Custom reports" subtitle="Choose filters and how to group the figures, then export, save, share or schedule">
    @php $sel = fn ($k, $v) => (string) ($filters[$k] ?? '') === (string) $v; @endphp
    <div class="grid gap-6 xl:grid-cols-4">
        <div class="space-y-6 xl:col-span-3">
            <form id="builder" class="card grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-4">
                <div><label class="label">Group rows by</label><select name="group_by" class="input">@foreach(\App\Services\ReportBuilder::GROUPS as $k => $label)<option value="{{ $k }}" @selected($groupBy === $k)>{{ $label }}</option>@endforeach</select></div>
                <div><label class="label">Programme</label><select name="programme_id" class="input"><option value="">All</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected($sel('programme_id', $p->id))>{{ $p->code }}</option>@endforeach</select></div>
                <div><label class="label">District</label><select name="district_id" class="input"><option value="">All</option>@foreach($districts as $d)<option value="{{ $d->id }}" @selected($sel('district_id', $d->id))>{{ $d->name }}</option>@endforeach</select></div>
                <div><label class="label">Case type</label><select name="case_type_id" class="input"><option value="">All</option>@foreach($caseTypes as $t)<option value="{{ $t->id }}" @selected($sel('case_type_id', $t->id))>{{ $t->name }}</option>@endforeach</select></div>
                <div><label class="label">Kind</label><select name="kind" class="input"><option value="">All</option>@foreach(\App\Enums\CaseKind::cases() as $kd)<option value="{{ $kd->value }}" @selected($sel('kind', $kd->value))>{{ $kd->label() }}</option>@endforeach</select></div>
                <div><label class="label">Channel</label><select name="channel" class="input"><option value="">All</option>@foreach(\App\Enums\CaseChannel::cases() as $c)<option value="{{ $c->value }}" @selected($sel('channel', $c->value))>{{ ucfirst(str_replace('_', ' ', $c->value)) }}</option>@endforeach</select></div>
                <div><label class="label">Status</label><select name="status" class="input"><option value="">All</option>@foreach(\App\Enums\CaseStatus::cases() as $st)<option value="{{ $st->value }}" @selected($sel('status', $st->value))>{{ ucfirst(str_replace('_', ' ', $st->value)) }}</option>@endforeach</select></div>
                <div><label class="label">Level</label><select name="assigned_level" class="input"><option value="">All</option>@foreach(\App\Enums\AssignedLevel::cases() as $l)<option value="{{ $l->value }}" @selected($sel('assigned_level', $l->value))>{{ ucfirst(str_replace('_', ' ', $l->value)) }}</option>@endforeach</select></div>
                <div><label class="label">Received from</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input"></div>
                <div><label class="label">Received to</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input"></div>
                <div class="sm:col-span-2"><label class="label">Report title</label><input name="title" value="{{ $title }}" class="input" maxlength="120"></div>
                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                    <button class="btn-primary">Run report</button>
                    <button name="format" value="csv" class="btn-secondary">Export CSV (Excel)</button>
                    <button name="format" value="pdf" class="btn-secondary">Download PDF</button>
                </div>
            </form>

            <div class="card overflow-x-auto">
                <h3 class="px-5 pt-5 text-sm font-bold">{{ $title }}</h3>
                <table class="mt-3 min-w-full divide-y divide-slate-200 dark:divide-white/5">
                    <thead><tr>@foreach([\App\Services\ReportBuilder::GROUPS[$groupBy] ?? 'Group', 'Received', 'Open', 'Resolved', 'Overdue', 'Escalated', 'Resolution rate', 'Avg days'] as $h)<th class="table-th">{{ $h }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse($rows as $r)
                        <tr><td class="table-td font-semibold">{{ $r->label }}</td><td class="table-td">{{ $r->received }}</td><td class="table-td">{{ $r->open }}</td><td class="table-td">{{ $r->resolved }}</td>
                            <td class="table-td {{ $r->overdue ? 'text-rose-500' : '' }}">{{ $r->overdue }}</td><td class="table-td">{{ $r->escalated }}</td><td class="table-td">{{ $r->rate }}%</td><td class="table-td">{{ $r->avg_days }}</td></tr>
                    @empty
                        <tr><td colspan="8" class="table-td text-slate-500">No cases match these filters.</td></tr>
                    @endforelse
                    @if($rows->isNotEmpty())
                        <tr class="font-bold"><td class="table-td">Total</td><td class="table-td">{{ $totals->received }}</td><td class="table-td">{{ $totals->open }}</td><td class="table-td">{{ $totals->resolved }}</td><td class="table-td">{{ $totals->overdue }}</td><td class="table-td">{{ $totals->escalated }}</td><td class="table-td">{{ $totals->rate }}%</td><td class="table-td">{{ $totals->avg_days }}</td></tr>
                    @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <form method="POST" action="{{ route('reports.saved.store') }}" class="card space-y-3 p-5" x-data="{ schedule: '{{ old('schedule', 'none') }}' }">
                @csrf
                <h3 class="text-sm font-bold">Save this report</h3>
                @foreach($filters + ['group_by' => $groupBy] as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <div><label class="label">Name</label><input name="name" value="{{ old('name', $title) }}" class="input" required maxlength="120"></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_shared" value="1" class="rounded"> Share with all report users</label>
                <div><label class="label">E-mail it</label><select name="schedule" x-model="schedule" class="input">@foreach(\App\Models\SavedReport::SCHEDULES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
                <div x-show="schedule !== 'none'" x-cloak><label class="label">To (e-mail addresses, comma separated)</label><textarea name="recipients" rows="2" class="input">{{ old('recipients') }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">Sent as a PDF at 06:00. Figures use your own data access.</p></div>
                <button class="btn-primary w-full">Save</button>
            </form>

            <div class="card p-5">
                <h3 class="text-sm font-bold">Saved reports</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse($saved as $s)
                        <li class="flex items-start justify-between gap-2">
                            <div><a href="{{ route('reports.saved.show', $s) }}" class="font-semibold hover:underline">{{ $s->name }}</a>
                                <p class="text-xs text-slate-500">{{ $s->is_shared ? 'Shared' : 'Private' }} · {{ \App\Models\SavedReport::SCHEDULES[$s->schedule] }}{{ $s->user_id !== auth()->id() ? ' · by '.$s->user->name : '' }}</p></div>
                            @if($s->user_id === auth()->id() || auth()->user()->hasPermission('users.manage'))
                                <form method="POST" action="{{ route('reports.saved.destroy', $s) }}" onsubmit="return confirm('Delete this saved report?')">@csrf @method('DELETE')<button class="text-xs text-rose-500">Delete</button></form>
                            @endif
                        </li>
                    @empty
                        <li class="text-xs text-slate-500">None yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-layouts.app>
