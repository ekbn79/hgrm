@php
    use App\Enums\CaseStatus as S;
    $u = auth()->user();
    $st = $case->status;
    $closedForPii = in_array($st, [S::FeedbackGiven, S::Closed], true) && ! $u->hasPermission('cases.assign');
    $showPii = $u->hasPermission('complainants.view_pii') && ! $closedForPii;
@endphp
<x-layouts.app :title="$case->reference" :subtitle="($case->caseType?->name ?? 'Unclassified').' · '.$case->channel->label()">
    <div class="mb-6 flex flex-wrap items-center gap-2">
        <x-status-badge :status="$st" />
        <x-priority-badge :priority="$case->priority" />
        <span class="badge bg-slate-500/10 text-slate-600 dark:text-slate-300">Level: {{ $case->assigned_level->label() }}</span>
        @if($case->isSensitive())<span class="badge bg-rose-500/15 text-rose-600 dark:text-rose-300">{{ __('Sensitive') }}</span>@endif
        @if($case->isOverdue())<span class="badge bg-rose-500/15 text-rose-600 dark:text-rose-300">Overdue since {{ $case->due_at->format('d M') }}</span>@endif
        @if($case->escalated_at)<span class="badge bg-amber-500/15 text-amber-600 dark:text-amber-300">Escalated {{ $case->escalated_at->diffForHumans() }}</span>@endif
        @if($case->is_possible_duplicate)
            <a href="{{ $case->duplicateOf ? route('cases.show', $case->duplicateOf) : '#' }}" class="badge bg-amber-500/15 text-amber-600 dark:text-amber-300">Repeat of {{ $case->duplicateOf?->reference }}</a>
        @endif
        <div class="ml-auto flex gap-2">
            @if($u->hasPermission('cases.export') || $u->hasPermission('cases.investigate'))<a href="{{ route('cases.card', $case) }}" class="btn-secondary">{{ __('Download case card') }}</a>@endif
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-6">
                @if($case->subject)<h2 class="mb-2 text-lg font-bold">{{ $case->subject }}</h2>@endif
                <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ $case->description }}</p>
                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-3">
                    @foreach([
                        'Programme' => $case->programme?->name, 'District' => $case->district?->name, 'Traditional Authority' => $case->traditionalAuthority?->name,
                        'GVH' => $case->group_village_head, 'Village' => $case->village, 'Ward' => $case->ward,
                        'Catchment' => $case->catchment, 'ML / form number' => $case->beneficiary_ref, 'Registered' => $case->created_at->format('d M Y H:i'),
                        'Presented by' => $case->presenter?->name ?? $case->channel->label(), 'Assigned to' => $case->assignee?->name, 'Due' => $case->due_at?->format('d M Y'),
                    ] as $label => $value)
                        <div><dt class="label">{{ $label }}</dt><dd class="font-medium">{{ $value ?: '–' }}</dd></div>
                    @endforeach
                </dl>
                @if($case->resolution_summary)
                    <div class="mt-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm"><p class="label !text-emerald-600 dark:!text-emerald-300">{{ __('Resolution') }}</p>{{ $case->resolution_summary }}</div>
                @endif
                @if($case->satisfaction_rating)
                    <p class="mt-4 text-sm">{{ __('Complainant satisfaction:') }} <span class="font-bold text-brand-500">{{ str_repeat('★', $case->satisfaction_rating) }}{{ str_repeat('☆', 5 - $case->satisfaction_rating) }}</span></p>
                @endif
            </section>

            <section class="card p-6">
                <h2 class="mb-4 text-sm font-bold">{{ __('Actions taken') }}</h2>
                @if($u->hasPermission('cases.investigate') || $u->hasPermission('cases.feedback') || $u->hasPermission('cases.assign'))
                    <form method="POST" action="{{ route('cases.actions.store', $case) }}" class="mb-6 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-4 dark:bg-ink-900">
                        @csrf
                        <select name="type" class="input">@foreach($actionTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select>
                        <input type="date" name="action_date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="input">
                        <input name="description" required placeholder="{{ __('What was done?') }}" class="input sm:col-span-2">
                        <button class="btn-primary sm:col-span-4 sm:justify-self-end">{{ __('Record action') }}</button>
                    </form>
                @endif
                <ol class="relative space-y-5 border-l border-slate-200 pl-6 dark:border-white/10">
                    @foreach($case->actions as $a)
                        <li class="relative">
                            <span class="absolute top-1 -left-[31px] h-3 w-3 rounded-full ring-4 ring-white dark:ring-ink-800 {{ in_array($a->type->value, ['resolution', 'feedback']) ? 'bg-brand-500' : ($a->type->value === 'escalation' ? 'bg-amber-500' : 'bg-accent-500') }}"></span>
                            <p class="text-xs text-slate-500">{{ $a->action_date->format('d M Y') }} · {{ $a->type->label() }} · {{ $a->user?->name ?? 'System' }}</p>
                            <p class="mt-0.5 text-sm">{{ $a->description }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="card p-6">
                <h2 class="mb-4 text-sm font-bold">{{ __('Attachments') }}</h2>
                <ul class="mb-4 space-y-2 text-sm">
                    @forelse($case->attachments as $f)
                        <li><a class="text-brand-600 underline dark:text-brand-400" href="{{ route('cases.attachments.show', [$case, $f]) }}">{{ $f->original_name }}</a> <span class="text-xs text-slate-500">{{ number_format($f->size / 1024) }} KB</span></li>
                    @empty
                        <li class="text-slate-500">{{ __('None.') }}</li>
                    @endforelse
                </ul>
                <form method="POST" action="{{ route('cases.attachments.store', $case) }}" enctype="multipart/form-data" class="flex gap-2">@csrf
                    <input type="file" name="file" required class="input"><button class="btn-secondary">{{ __('Upload') }}</button>
                </form>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="mb-4 text-sm font-bold">{{ __('Next step') }}</h2>
                <div class="space-y-4" x-data="{ tab: null }">
                    @if($u->hasPermission('cases.classify') && in_array($st, [S::Registered, S::Classified, S::Referred]))
                        <details class="group rounded-xl border border-slate-200 p-3 dark:border-white/10" @if($st === S::Registered) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold">{{ __('Classify') }}</summary>
                            <form method="POST" action="{{ route('cases.transition', [$case, 'classify']) }}" class="mt-3 space-y-3">@csrf
                                <select name="case_type_id" class="input" required>@foreach($caseTypes->groupBy(fn($t) => $t->kind->label()) as $kind => $types)<optgroup label="{{ $kind }}">@foreach($types as $t)<option value="{{ $t->id }}" @selected($case->case_type_id === $t->id)>{{ $t->name }}</option>@endforeach</optgroup>@endforeach</select>
                                <select name="programme_id" class="input"><option value="">{{ __('Programme…') }}</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected($case->programme_id === $p->id)>{{ $p->name }}</option>@endforeach</select>
                                <select name="priority" class="input"><option value="">{{ __('Default priority') }}</option>@foreach($priorities as $p)<option value="{{ $p->value }}">{{ $p->label() }}</option>@endforeach</select>
                                <button class="btn-primary w-full">{{ __('Save classification') }}</button>
                            </form>
                        </details>
                    @endif
                    @if($u->hasPermission('cases.assign') && in_array($st, [S::Registered, S::Classified, S::Referred]))
                        <details class="rounded-xl border border-slate-200 p-3 dark:border-white/10" @if($st === S::Classified) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold">{{ __('Send for investigation') }}</summary>
                            <form method="POST" action="{{ route('cases.transition', [$case, 'refer']) }}" class="mt-3 space-y-3">@csrf
                                <select name="level" class="input"><option value="district">{{ __('District GRM officer') }}</option><option value="programme">{{ __('Programme (directly related)') }}</option><option value="national">{{ __('National level') }}</option></select>
                                @unless($case->district_id)<select name="district_id" class="input"><option value="">{{ __('District…') }}</option>@foreach($districts as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>@endunless
                                <select name="assigned_to" class="input"><option value="">{{ __('Any officer in the district / programme') }}</option>@foreach($investigators as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select>
                                <textarea name="note" rows="2" class="input" placeholder="{{ __('Instructions for the investigator') }}"></textarea>
                                <button class="btn-primary w-full">{{ __('Send') }}</button>
                            </form>
                        </details>
                    @endif
                    @if($u->hasPermission('cases.investigate') && in_array($st, [S::Referred, S::Classified]))
                        <form method="POST" action="{{ route('cases.transition', [$case, 'investigate']) }}">@csrf<button class="btn-primary w-full">{{ __('Start investigation') }}</button></form>
                    @endif
                    @if($u->hasPermission('cases.resolve') && in_array($st, [S::Referred, S::UnderInvestigation, S::Classified, S::Registered]))
                        <details class="rounded-xl border border-slate-200 p-3 dark:border-white/10" @if($st === S::UnderInvestigation) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold">{{ __('Record outcome (resolve)') }}</summary>
                            <form method="POST" action="{{ route('cases.transition', [$case, 'resolve']) }}" class="mt-3 space-y-3">@csrf
                                <textarea name="summary" rows="3" required class="input" placeholder="{{ __('What was found and what was done') }}"></textarea>
                                <input type="date" name="date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="input">
                                <button class="btn-primary w-full">{{ __('Mark resolved') }}</button>
                            </form>
                        </details>
                    @endif
                    @if($u->hasPermission('cases.feedback') && $st === S::Resolved)
                        <details class="rounded-xl border border-brand-500/40 p-3" open>
                            <summary class="cursor-pointer text-sm font-semibold">{{ __('Give feedback to the caller') }}</summary>
                            <form method="POST" action="{{ route('cases.transition', [$case, 'feedback']) }}" class="mt-3 space-y-3">@csrf
                                <textarea name="message" rows="3" maxlength="480" required class="input" placeholder="{{ __('What you told the caller') }}">{{ $case->resolution_summary }}</textarea>
                                @if($case->complainant?->phone)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notify_complainant" value="1" checked> Also send by {{ $case->channel->value === 'whatsapp' ? 'WhatsApp' : 'SMS' }}</label>@endif
                                <button class="btn-primary w-full">{{ __('Feedback given') }}</button>
                            </form>
                        </details>
                    @endif
                    @if($u->hasPermission('cases.escalate') && in_array($st->value, S::open(), true) && $case->assigned_level->value !== 'national')
                        <details class="rounded-xl border border-amber-500/40 p-3">
                            <summary class="cursor-pointer text-sm font-semibold">{{ __('Escalate') }}</summary>
                            <form method="POST" action="{{ route('cases.transition', [$case, 'escalate']) }}" class="mt-3 space-y-3">@csrf
                                <input name="reason" required class="input" placeholder="{{ __('Why escalate?') }}"><button class="btn w-full bg-amber-500 text-white">{{ __('Escalate') }}</button>
                            </form>
                        </details>
                    @endif
                    @if($u->hasPermission('cases.close') && in_array($st, [S::Registered, S::Classified, S::Resolved, S::FeedbackGiven]))
                        <details class="rounded-xl border border-slate-200 p-3 dark:border-white/10" @if($st === S::FeedbackGiven) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold">{{ __('Close case') }}</summary>
                            <form method="POST" action="{{ route('cases.transition', [$case, 'close']) }}" class="mt-3 space-y-3">@csrf
                                <input name="reason" required class="input" placeholder="{{ __('Reason for closure') }}" value="{{ $st === S::FeedbackGiven ? 'Resolved and feedback given' : '' }}"><button class="btn-secondary w-full">{{ __('Close') }}</button>
                            </form>
                        </details>
                    @endif
                    @if($u->hasPermission('cases.close') && in_array($st, [S::Closed, S::FeedbackGiven]))
                        <details class="rounded-xl border border-slate-200 p-3 dark:border-white/10">
                            <summary class="cursor-pointer text-sm font-semibold">{{ __('Re-open (appeal)') }}</summary>
                            <form method="POST" action="{{ route('cases.transition', [$case, 'reopen']) }}" class="mt-3 space-y-3">@csrf
                                <input name="reason" required class="input" placeholder="{{ __('Reason') }}"><button class="btn-secondary w-full">{{ __('Re-open') }}</button>
                            </form>
                        </details>
                    @endif
                </div>
            </section>

            <section class="card p-6">
                <h2 class="mb-4 text-sm font-bold">{{ __('Complainant') }}</h2>
                @if($case->complainant)
                    <dl class="space-y-3 text-sm">
                        <div><dt class="label">{{ __('Name') }}</dt><dd>{{ $showPii ? $case->complainant->displayName() : 'Hidden' }}</dd></div>
                        <div><dt class="label">{{ __('Phone') }}</dt><dd>{{ $showPii ? ($case->complainant->phone ?? '–') : ($case->complainant->maskedPhone() ?? '–') }}</dd></div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><dt class="label">{{ __('Gender') }}</dt><dd>{{ ucfirst($case->complainant->gender ?? '–') }}</dd></div>
                            <div><dt class="label">{{ __('Age') }}</dt><dd>{{ str_replace('_', '–', $case->complainant->age_group ?? '–') }}</dd></div>
                        </div>
                        @if($case->complainant->is_deaf || $case->complainant->has_disability)
                            <dd class="flex gap-2">@if($case->complainant->is_deaf)<span class="badge bg-sky-500/15 text-sky-600 dark:text-sky-300">{{ __('Deaf – use SMS') }}</span>@endif @if($case->complainant->has_disability)<span class="badge bg-sky-500/15 text-sky-600 dark:text-sky-300">{{ __('Disability') }}</span>@endif</dd>
                        @endif
                    </dl>
                    @if($closedForPii)<p class="mt-3 text-xs text-slate-500">{{ __('Caller details are removed from view once feedback is given.') }}</p>@endif
                @else
                    <p class="text-sm text-slate-500">{{ __('No caller details were recorded.') }}</p>
                @endif
            </section>

            @if($related->isNotEmpty())
                <section class="card p-6">
                    <h2 class="mb-3 text-sm font-bold">{{ __('Other cases from this caller') }}</h2>
                    <ul class="space-y-2 text-sm">@foreach($related as $r)<li class="flex justify-between"><a class="text-brand-600 dark:text-brand-400" href="{{ route('cases.show', $r) }}">{{ $r->reference }}</a><x-status-badge :status="$r->status" /></li>@endforeach</ul>
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
