@props(['status'])
@php
    $map = ['sky' => 'bg-sky-500/15 text-sky-600 dark:text-sky-300', 'indigo' => 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-300', 'violet' => 'bg-violet-500/15 text-violet-600 dark:text-violet-300', 'amber' => 'bg-amber-500/15 text-amber-600 dark:text-amber-300', 'emerald' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-300', 'teal' => 'bg-teal-500/15 text-teal-600 dark:text-teal-300', 'slate' => 'bg-slate-500/15 text-slate-600 dark:text-slate-300'];
@endphp
<span class="badge {{ $map[$status->color()] }}"><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ __($status->label()) }}</span>
