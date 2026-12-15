<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="dark h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="idle-minutes" content="{{ config('session.lifetime') }}">
    <meta name="theme-color" content="#070b16">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $title ?? 'Dashboard' }} · HGRM MIS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-ink-950 dark:text-slate-100">
@php
    $u = auth()->user();
    $nav = [
        ['dashboard', 'Dashboard', 'dashboard.view', 'M3 12l2-2 7-7 7 7 2 2M5 10v10h4v-6h6v6h4V10'],
        ['cases.index', 'Cases', null, 'M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v14l-4-2-3 2-3-2-4 2V6a2 2 0 012-2z'],
        ['cases.create', 'Present a case', 'cases.create', 'M12 4v16m8-8H4'],
        ['map', 'Map', 'dashboard.view', 'M9 20l-5.4-2.7A1 1 0 013 16.4V5.6a1 1 0 011.4-.9L9 7m0 13l6-3m-6 3V7m6 10l4.6 2.3a1 1 0 001.4-.9V7.6a1 1 0 00-.6-.9L15 4m0 13V4m0 0L9 7'],
        ['reports.index', 'Reports', 'reports.view', 'M9 17v-6m4 6V7m4 10v-3M4 20h16'],
        ['notifications.index', 'Alerts', null, 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0'],
    ];
    $admin = [
        ['admin.users.index', 'Users', 'users.manage'],
        ['admin.roles.index', 'Roles & permissions', 'roles.manage'],
        ['admin.reference.index', 'Case types & programmes', 'reference.manage'],
        ['admin.api-clients.index', 'Interoperability', 'api_clients.manage'],
        ['admin.settings.edit', 'Settings', 'settings.manage'],
        ['admin.audit.index', 'Audit trail', 'audit.view'],
        ['admin.system.index', 'System health', 'system.monitor'],
    ];
    $unread = $u?->unreadNotifications()->count() ?? 0;
@endphp
<div x-data="{ open: false }" class="flex min-h-full">
    <aside :class="open ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-ink-950 bg-[radial-gradient(ellipse_at_top_left,rgba(20,184,138,0.15),transparent_60%)] px-4 py-6 ring-1 ring-white/5 transition-transform">
        <a href="{{ route('dashboard') }}" class="mb-8 flex items-center gap-3 px-2">
            <span class="grid h-10 w-10 place-items-center rounded-2xl bg-gradient-to-br from-brand-400 to-accent-500 text-lg font-black text-white shadow-lg shadow-brand-500/30">H</span>
            <span>
                <span class="block text-sm font-bold text-white">{{ __('HGRM MIS') }}</span>
                <span class="block text-[11px] text-slate-400">{{ __('Harmonised Grievance Redress') }}</span>
            </span>
        </a>
        <nav class="flex-1 space-y-1 overflow-y-auto">
            @foreach($nav as [$route, $label, $perm, $icon])
                @if(!$perm || $u->hasPermission($perm))
                    @php $active = $route === 'cases.create' ? request()->routeIs('cases.create') : (request()->routeIs($route) || (request()->routeIs(\Illuminate\Support\Str::before($route, '.').'.*') && ! request()->routeIs('cases.create'))); @endphp
                    <a href="{{ route($route) }}" class="nav-link {{ $active ? 'nav-link-active' : '' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ __($label) }}
                        @if($route === 'notifications.index' && $unread)
                            <span class="ml-auto rounded-full bg-rose-500 px-2 text-[11px] font-bold text-white">{{ $unread }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
            @if(collect($admin)->contains(fn($a) => $u->hasPermission($a[2])))
                <p class="px-3 pt-6 pb-2 text-[11px] font-semibold tracking-widest text-slate-500 uppercase">{{ __('Administration') }}</p>
                @foreach($admin as [$route, $label, $perm])
                    @if($u->hasPermission($perm))
                        <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'*') ? 'nav-link-active' : '' }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>{{ __($label) }}
                        </a>
                    @endif
                @endforeach
            @endif
        </nav>
        <div class="mt-6 rounded-2xl bg-white/5 p-3 ring-1 ring-white/10">
            <p class="truncate text-sm font-semibold text-white">{{ $u->name }}</p>
            <p class="truncate text-xs text-slate-400">{{ $u->role?->name }}{{ $u->district ? ' · '.$u->district->name : '' }}{{ $u->programme ? ' · '.$u->programme->code : '' }}</p>
            <div class="mt-3 flex gap-2">
                <a href="{{ route('password.change') }}" class="flex-1 rounded-lg bg-white/5 py-1.5 text-center text-xs text-slate-300 hover:bg-white/10">{{ __('Password') }}</a>
                <a href="{{ route('security') }}" class="flex-1 rounded-lg bg-white/5 py-1.5 text-center text-xs text-slate-300 hover:bg-white/10">{{ __('Security') }}</a>
                <form id="logout-form" method="POST" action="{{ route('logout') }}" class="flex-1">@csrf
                    <button class="w-full rounded-lg bg-white/5 py-1.5 text-xs text-slate-300 hover:bg-white/10">{{ __('Sign out') }}</button>
                </form>
            </div>
        </div>
    </aside>
    <div x-show="open" @click="open=false" class="fixed inset-0 z-30 bg-black/50 lg:hidden" x-cloak></div>

    <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
        <header class="sticky top-0 z-20 flex items-center gap-4 border-b border-slate-200/70 bg-white/80 px-4 py-3 backdrop-blur dark:border-white/5 dark:bg-ink-950/80 sm:px-8">
            <button @click="open=true" class="lg:hidden" aria-label="{{ __('Open menu') }}">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-lg font-bold">{{ $title ?? '' }}</h1>
                @isset($subtitle)<p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>@endisset
            </div>
            <form action="{{ route('cases.index') }}" class="hidden md:block">
                <input name="q" value="{{ request('q') }}" placeholder="{{ __('Search case no., ML number…') }}" class="input w-72">
            </form>
<form method="POST" action="{{ route('locale') }}" class="flex overflow-hidden rounded-lg ring-1 ring-slate-300 dark:ring-white/10">@csrf
                @foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $name)
                    <button name="locale" value="{{ $code }}" title="{{ $name }}" class="px-2.5 py-1.5 text-xs font-semibold {{ app()->getLocale() === $code ? 'bg-brand-500 text-white' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-white/5' }}">{{ strtoupper($code) }}</button>
                @endforeach
            </form>
            <button onclick="toggleTheme()" class="btn-secondary !px-3" aria-label="{{ __('Toggle theme') }}">◐</button>
        </header>
        <main class="flex-1 px-4 py-6 sm:px-8">
            @foreach(['success' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300', 'warning' => 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300', 'error' => 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300'] as $key => $cls)
                @if(session($key))
                    <div class="mb-6 rounded-xl border px-4 py-3 text-sm {{ $cls }}">{{ session($key) }}</div>
                @endif
            @endforeach
            @if($errors->any())
                <div class="mb-6 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-300">
                    <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </main>
        <footer class="px-8 py-4 text-xs text-slate-400">{{ __('Ministry of Gender, Community Development and Social Welfare') }} · HGRM MIS v2 · <a class="underline" href="{{ route('help') }}">{{ __('Help') }}</a></footer>
    </div>
</div>
</body>
</html>
