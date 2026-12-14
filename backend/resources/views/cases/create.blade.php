<x-layouts.app title="Present a case" subtitle="Only the description is required. Record whatever the caller can share.">
    <form method="POST" action="{{ route('cases.store') }}" class="grid gap-6 xl:grid-cols-3"
          x-data="{ district: '{{ old('district_id') }}', programme: '{{ old('programme_id') }}', anonymous: {{ old('complainant.is_anonymous') ? 'true' : 'false' }},
                    districts: @js($districts->map(fn($d) => ['id' => $d->id, 'tas' => $d->traditionalAuthorities->map->only(['id', 'name'])])),
                    catchment: @js($programmes->where('uses_catchment', true)->pluck('id')->map(fn($i) => (string) $i)),
                    get tas() { return (this.districts.find(d => String(d.id) === String(this.district)) || {tas: []}).tas } }">
        @csrf
        <input type="hidden" name="client_uuid" value="{{ old('client_uuid', (string) \Illuminate\Support\Str::uuid()) }}">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-6">
                <h2 class="mb-4 text-sm font-bold">The case</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label">Channel</label>
                        <select name="channel" class="input">@foreach(['call_centre', 'walk_in', 'email', 'web'] as $ch)<option value="{{ $ch }}" @selected(old('channel') === $ch)>{{ \App\Enums\CaseChannel::from($ch)->label() }}</option>@endforeach</select></div>
                    <div><label class="label">Programme</label>
                        <select name="programme_id" x-model="programme" class="input"><option value="">Not sure / not stated</option>@foreach($programmes as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
                    <div class="sm:col-span-2"><label class="label">Type of case</label>
                        <select name="case_type_id" class="input"><option value="">Classify later</option>
                            @foreach($caseTypes->groupBy(fn($t) => $t->kind->label()) as $kind => $types)
                                <optgroup label="{{ $kind }}">@foreach($types as $t)<option value="{{ $t->id }}" @selected(old('case_type_id') == $t->id)>{{ $t->name }}{{ $t->is_sensitive ? ' (sensitive)' : '' }}</option>@endforeach</optgroup>
                            @endforeach
                        </select></div>
                    <div class="sm:col-span-2"><label class="label">Subject</label><input name="subject" value="{{ old('subject') }}" maxlength="200" class="input" placeholder="Short summary"></div>
                    <div class="sm:col-span-2"><label class="label">Description *</label><textarea name="description" rows="5" required class="input" placeholder="What happened, where, when, who is involved">{{ old('description') }}</textarea></div>
                    <div><label class="label">ML / form number</label><input name="beneficiary_ref" value="{{ old('beneficiary_ref') }}" class="input" placeholder="For field tracking"></div>
                    <div><label class="label">Priority</label>
                        <select name="priority" class="input"><option value="">Use case type default</option>@foreach($priorities as $p)<option value="{{ $p->value }}" @selected(old('priority') === $p->value)>{{ $p->label() }}</option>@endforeach</select></div>
                </div>
            </section>
            <section class="card p-6">
                <h2 class="mb-4 text-sm font-bold">Location</h2>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="label">District</label>
                        <select name="district_id" x-model="district" class="input"><option value="">Unknown</option>@foreach($districts as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    <div><label class="label">Traditional Authority</label>
                        <select name="traditional_authority_id" class="input"><option value="">–</option><template x-for="t in tas" :key="t.id"><option :value="t.id" x-text="t.name"></option></template></select></div>
                    <div><label class="label">Group Village Head</label><input name="group_village_head" value="{{ old('group_village_head') }}" class="input"></div>
                    <div><label class="label">Village</label><input name="village" value="{{ old('village') }}" class="input"></div>
                    <div><label class="label">Ward</label><input name="ward" value="{{ old('ward') }}" class="input"></div>
                    <div x-show="catchment.includes(String(programme))" x-cloak><label class="label">Catchment (CSE-PWP)</label><input name="catchment" value="{{ old('catchment') }}" class="input"></div>
                </div>
            </section>
        </div>
        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="mb-1 text-sm font-bold">Caller / complainant</h2>
                <p class="mb-4 text-xs text-slate-500">All optional. Personal details are encrypted.</p>
                <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="complainant[is_anonymous]" value="1" x-model="anonymous"> Caller wishes to stay anonymous</label>
                <div class="grid gap-4" x-show="!anonymous">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label">First name</label><input name="complainant[first_name]" value="{{ old('complainant.first_name') }}" class="input"></div>
                        <div><label class="label">Surname</label><input name="complainant[last_name]" value="{{ old('complainant.last_name') }}" class="input"></div>
                    </div>
                    <div><label class="label">Phone</label><input name="complainant[phone]" value="{{ old('complainant.phone') }}" class="input" placeholder="0999 123 456"></div>
                    <div><label class="label">National ID</label><input name="complainant[national_id]" value="{{ old('complainant.national_id') }}" class="input"></div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div><label class="label">Gender</label><select name="complainant[gender]" class="input"><option value="">–</option><option value="female">Female</option><option value="male">Male</option><option value="other">Other</option></select></div>
                    <div><label class="label">Age group</label><select name="complainant[age_group]" class="input"><option value="">–</option><option value="under_18">Under 18</option><option value="18_35">18–35</option><option value="36_59">36–59</option><option value="60_plus">60+</option></select></div>
                </div>
                <div class="mt-4 space-y-2 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" name="complainant[has_disability]" value="1"> Person with disability</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="complainant[is_deaf]" value="1"> Deaf / prefers SMS</label>
                    <div><label class="label mt-2">Language</label><select name="complainant[preferred_language]" class="input"><option value="ny">Chichewa</option><option value="en">English</option></select></div>
                </div>
            </section>
            <button class="btn-primary w-full py-3">Register case</button>
        </div>
    </form>
</x-layouts.app>
