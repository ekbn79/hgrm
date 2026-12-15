@props(['label', 'value', 'hint' => null, 'tone' => 'brand', 'href' => null])
@php $tones = ['brand' => 'from-brand-500/20', 'accent' => 'from-accent-500/20', 'amber' => 'from-amber-500/20', 'rose' => 'from-rose-500/20', 'sky' => 'from-sky-500/20']; @endphp
<a @if($href) href="{{ $href }}" @endif class="card relative block overflow-hidden p-5 transition hover:-translate-y-0.5">
    <div class="pointer-events-none absolute -top-10 -right-10 h-32 w-32 rounded-full bg-gradient-to-br {{ $tones[$tone] }} to-transparent blur-2xl"></div>
    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase dark:text-slate-400">{{ $label }}</p>
    <p class="mt-2 text-3xl font-black tracking-tight">{{ $value }}</p>
    @if($hint)<p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>@endif
</a>
