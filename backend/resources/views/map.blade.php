<x-layouts.app title="{{ __('Case map') }}" subtitle="{{ __('Cases by district, and GPS-tagged cases (sensitive cases are never shown as points)') }}">
    <form class="card mb-6 flex flex-wrap items-end gap-3 p-4">
        <div><label class="label">{{ __('Programme') }}</label><select name="programme_id" class="input w-48"><option value="">{{ __('All') }}</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected(($filters['programme_id'] ?? '') == $p->id)>{{ $p->code }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('District') }}</label><select name="district_id" class="input w-48"><option value="">{{ __('All') }}</option>@foreach($districtOptions as $d)<option value="{{ $d->id }}" @selected(($filters['district_id'] ?? '') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('Kind') }}</label><select name="kind" class="input w-40"><option value="">{{ __('All') }}</option>@foreach(\App\Enums\CaseKind::cases() as $kd)<option value="{{ $kd->value }}" @selected(($filters['kind'] ?? '') === $kd->value)>{{ $kd->label() }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('From') }}</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input"></div>
        <div><label class="label">{{ __('To') }}</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input"></div>
        <button class="btn-primary">{{ __('Show') }}</button>
    </form>

    <div class="grid gap-6 xl:grid-cols-4">
        <div class="card overflow-hidden xl:col-span-3">
            <div id="case-map" class="h-[620px] w-full"></div>
        </div>
        <div class="card p-5">
            <h3 class="text-sm font-bold">{{ __('Legend') }}</h3>
            <ul class="mt-3 space-y-2 text-xs text-slate-500 dark:text-slate-400">
                <li class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-full bg-emerald-500"></span> {{ __('District, no overdue cases') }}</li>
                <li class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-full bg-amber-500"></span> {{ __('District, some overdue') }}</li>
                <li class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-full bg-rose-500"></span> {{ __('District, over 20% overdue') }}</li>
                <li class="flex items-center gap-2"><span class="inline-block h-2 w-2 rounded-full bg-sky-400"></span> {{ __('GPS-tagged case') }}</li>
                <li>{{ __('Circle size shows the number of cases.') }}</li>
            </ul>
            <h3 class="mt-6 text-sm font-bold">{{ __('Top districts') }}</h3>
            <table class="mt-2 w-full text-xs">
                <thead><tr class="text-left text-slate-500"><th class="py-1">{{ __('District') }}</th><th>{{ __('Cases') }}</th><th>{{ __('Open') }}</th><th>{{ __('Overdue') }}</th></tr></thead>
                <tbody>
                @foreach($districtData->sortByDesc('total')->take(12) as $d)
                    <tr class="border-t border-slate-100 dark:border-white/5"><td class="py-1.5 font-semibold">{{ $d['name'] }}</td><td>{{ $d['total'] }}</td><td>{{ $d['open'] }}</td><td class="{{ $d['overdue'] ? 'text-rose-500' : '' }}">{{ $d['overdue'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
            <p class="mt-4 text-xs text-slate-500">{{ $points->count() }} GPS-tagged case(s) shown{{ $points->count() >= 2000 ? ' (latest 2,000)' : '' }}.</p>
        </div>
    </div>

    <script type="module">
        window.hgrmMap(document.getElementById('case-map'), {
            districts: @json($districtData),
            points: @json($points),
            tileUrl: @json($tileUrl),
            attribution: @json($tileAttribution),
        });
    </script>
</x-layouts.app>
