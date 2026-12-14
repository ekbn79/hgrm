<x-layouts.app title="Case types & programmes" subtitle="Reference data used by every channel">
    <div class="grid gap-6 xl:grid-cols-3">
        <section class="card overflow-x-auto xl:col-span-2">
            <h2 class="px-5 pt-5 text-sm font-bold">Case types</h2>
            <table class="mt-3 min-w-full text-sm">
                <thead><tr>@foreach(['Name', 'Kind', 'Priority', 'SLA (days)', 'Sensitive', 'Active', ''] as $h)<th class="table-th">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                @foreach($caseTypes as $t)
                    <tr>
                        <form method="POST" action="{{ route('admin.reference.case-types.update', $t) }}">@csrf @method('PUT')
                            <td class="table-td"><input name="name" value="{{ $t->name }}" class="input"><span class="text-xs text-slate-500">{{ $t->code }}</span></td>
                            <td class="table-td"><select name="kind" class="input">@foreach($kinds as $k)<option value="{{ $k->value }}" @selected($t->kind === $k)>{{ $k->label() }}</option>@endforeach</select></td>
                            <td class="table-td"><select name="default_priority" class="input">@foreach($priorities as $p)<option value="{{ $p->value }}" @selected($t->default_priority === $p)>{{ $p->label() }}</option>@endforeach</select></td>
                            <td class="table-td"><input type="number" name="sla_days" min="1" max="365" value="{{ $t->sla_days }}" class="input w-20"></td>
                            <td class="table-td text-center"><input type="checkbox" name="is_sensitive" value="1" @checked($t->is_sensitive)></td>
                            <td class="table-td text-center"><input type="checkbox" name="is_active" value="1" @checked($t->is_active)></td>
                            <td class="table-td"><button class="btn-secondary !py-1">Save</button></td>
                        </form>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <form method="POST" action="{{ route('admin.reference.case-types.store') }}" class="grid gap-3 border-t border-slate-200 p-5 sm:grid-cols-6 dark:border-white/5">@csrf
                <input name="name" required placeholder="New case type / sub-category" class="input sm:col-span-2">
                <select name="kind" class="input">@foreach($kinds as $k)<option value="{{ $k->value }}">{{ $k->label() }}</option>@endforeach</select>
                <select name="default_priority" class="input">@foreach($priorities as $p)<option value="{{ $p->value }}" @selected($p->value === 'normal')>{{ $p->label() }}</option>@endforeach</select>
                <input type="number" name="sla_days" value="14" min="1" class="input">
                <button class="btn-primary">Add</button>
            </form>
        </section>
        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="mb-3 text-sm font-bold">Programmes</h2>
                @foreach($programmes as $p)
                    <form method="POST" action="{{ route('admin.reference.programmes.update', $p) }}" class="mb-4 space-y-2 border-b border-slate-100 pb-4 dark:border-white/5">@csrf @method('PUT')
                        <p class="text-sm font-semibold">{{ $p->name }} <span class="text-xs text-slate-500">{{ $p->code }}</span></p>
                        <input type="email" name="notification_email" value="{{ $p->notification_email }}" placeholder="Focal person email" class="input">
                        <div class="flex items-center gap-4 text-sm">
                            <label class="flex items-center gap-1"><input type="checkbox" name="uses_catchment" value="1" @checked($p->uses_catchment)> Catchment field</label>
                            <label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" @checked($p->is_active)> Active</label>
                            <button class="btn-secondary ml-auto !py-1">Save</button>
                        </div>
                    </form>
                @endforeach
            </section>
            <section class="card p-5">
                <h2 class="mb-3 text-sm font-bold">District notification emails</h2>
                <div class="max-h-96 space-y-2 overflow-y-auto">
                    @foreach($districts as $d)
                        <form method="POST" action="{{ route('admin.reference.districts.update', $d) }}" class="flex items-center gap-2">@csrf @method('PUT')
                            <span class="w-28 text-sm">{{ $d->name }} <span class="text-xs text-slate-500">({{ $d->traditional_authorities_count }} TAs)</span></span>
                            <input type="email" name="notification_email" value="{{ $d->notification_email }}" class="input">
                            <button class="btn-secondary !py-1">Save</button>
                        </form>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('admin.reference.tas.import') }}" enctype="multipart/form-data" class="mt-4 space-y-2 border-t border-slate-100 pt-4 dark:border-white/5">@csrf
                    <label class="label">Import TAs (CSV: district_code, ta_name)</label>
                    <div class="flex gap-2"><input type="file" name="file" accept=".csv" required class="input"><button class="btn-secondary">Import</button></div>
                </form>
            </section>
        </div>
    </div>
</x-layouts.app>
