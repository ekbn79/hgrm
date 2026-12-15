<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="dark h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Sign in' }} · HGRM MIS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-full place-items-center bg-ink-950 bg-[radial-gradient(ellipse_at_top,rgba(111,92,246,0.25),transparent_55%),radial-gradient(ellipse_at_bottom_left,rgba(20,184,138,0.2),transparent_50%)] p-6 font-sans text-slate-100 antialiased">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <span class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-3xl bg-gradient-to-br from-brand-400 to-accent-500 text-2xl font-black text-white shadow-2xl shadow-brand-500/30">H</span>
            <h1 class="text-2xl font-bold">{{ __('Harmonised GRM MIS') }}</h1>
            <p class="mt-1 text-sm text-slate-400">{{ __('Social protection grievance redress · Malawi') }}</p>
        </div>
        <div class="card-glass p-8 shadow-2xl">{{ $slot }}</div>
        <p class="mt-6 text-center text-xs text-slate-500">{{ __('Authorised users only. All activity is logged.') }}</p>
        <form method="POST" action="{{ route('locale') }}" class="mt-3 flex justify-center gap-3 text-xs">@csrf
            @foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $name)
                <button name="locale" value="{{ $code }}" class="{{ app()->getLocale() === $code ? 'font-semibold text-white' : 'text-slate-500 underline' }}">{{ $name }}</button>
            @endforeach
        </form>
    </div>
</body>
</html>
