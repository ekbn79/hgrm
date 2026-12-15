<x-layouts.guest title="{{ __('Two-factor sign-in') }}">
    <form method="POST" action="{{ route('two-factor.challenge') }}" class="space-y-5" x-data="{ recovery: false }">
        @csrf
        @if($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">{{ $errors->first() }}</div>
        @endif
        <p class="text-sm text-slate-300" x-show="!recovery">{{ __('Open your authenticator app and enter the 6-digit code for HGRM MIS.') }}</p>
        <p class="text-sm text-slate-300" x-show="recovery" x-cloak>{{ __('Enter one of the recovery codes you saved when you set up two-factor sign-in. Each code works once.') }}</p>
        <div>
            <label class="label" for="code" x-text="recovery ? 'Recovery code' : 'Authentication code'">{{ __('Authentication code') }}</label>
            <input id="code" name="code" required autofocus autocomplete="one-time-code" class="input !bg-ink-900/70 tracking-widest"
                   :inputmode="recovery ? 'text' : 'numeric'" :maxlength="recovery ? 11 : 6" inputmode="numeric" maxlength="6">
        </div>
        <button class="btn-primary w-full py-3">{{ __('Verify') }}</button>
        <button type="button" class="w-full text-center text-xs text-slate-400 underline" @click="recovery = !recovery"
                x-text="recovery ? 'Use an authenticator code instead' : 'Lost your phone? Use a recovery code'">{{ __('Lost your phone? Use a recovery code') }}</button>
        <p class="text-center text-xs"><a class="text-slate-500 underline" href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
    </form>
</x-layouts.guest>
