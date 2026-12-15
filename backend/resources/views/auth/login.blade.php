<x-layouts.guest title="{{ __('Sign in') }}">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        @if($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">{{ $errors->first() }}</div>
        @endif
        <div>
            <label class="label" for="email">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input !bg-ink-900/70">
        </div>
        <div>
            <label class="label" for="password">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input !bg-ink-900/70">
        </div>
        <button class="btn-primary w-full py-3">{{ __('Sign in') }}</button>
        <p class="text-center text-xs text-slate-500">{{ __('Forgot your password? Ask your system administrator to reset it.') }}</p>
    </form>
</x-layouts.guest>
