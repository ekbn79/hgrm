@props(['priority'])
@php
    $cls = match($priority->value) { 'critical' => 'bg-rose-500/15 text-rose-600 dark:text-rose-300', 'high' => 'bg-orange-500/15 text-orange-600 dark:text-orange-300', 'normal' => 'bg-slate-500/10 text-slate-600 dark:text-slate-300', default => 'bg-slate-500/5 text-slate-500' };
@endphp
<span class="badge {{ $cls }}">{{ __($priority->label()) }}</span>
