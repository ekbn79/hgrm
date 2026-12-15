<x-layouts.app title="{{ __('Security') }}">
    <div class="mx-auto max-w-2xl space-y-6">
        @if($recoveryCodes)
            <div class="card border border-amber-500/30 p-6">
                <h2 class="text-base font-semibold">{{ __('Save your recovery codes') }}</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('If you lose your phone, each of these codes lets you sign in once. Print them or keep them somewhere safe. They will not be shown again.') }}</p>
                <div class="mt-4 grid grid-cols-2 gap-2 font-mono text-sm">
                    @foreach($recoveryCodes as $c)<div class="rounded-lg bg-slate-500/10 px-3 py-2">{{ $c }}</div>@endforeach
                </div>
            </div>
        @endif

        <div class="card p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold">{{ __('Two-factor sign-in') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('After your password, you also enter a code from an authenticator app (Google Authenticator, Microsoft Authenticator, Authy and others) on your phone.') }}</p>
                </div>
                @if($user->hasTwoFactor())<span class="badge bg-emerald-500/15 text-emerald-600 dark:text-emerald-300">{{ __('On') }}</span>
                @else<span class="badge bg-slate-500/15 text-slate-500">{{ __('Off') }}</span>@endif
            </div>

            @if($setup)
                <ol class="mt-5 list-decimal space-y-4 pl-5 text-sm">
                    <li>{{ __('Install an authenticator app on your phone.') }}</li>
                    <li>{{ __('Scan this QR code with the app, or type the key manually.') }}
                        <div class="mt-3 flex flex-wrap items-center gap-5">
                            <div class="rounded-xl bg-white p-2">{!! $setup['qr'] !!}</div>
                            <code class="break-all rounded-lg bg-slate-500/10 px-3 py-2 text-xs">{{ trim(chunk_split($setup['secret'], 4, ' ')) }}</code>
                        </div>
                    </li>
                    <li>{{ __('Enter the 6-digit code the app shows.') }}
                        <form method="POST" action="{{ route('security.enable') }}" class="mt-3 flex gap-3">@csrf
                            <input name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required class="input max-w-40 tracking-widest" placeholder="123456">
                            <button class="btn-primary">{{ __('Turn on') }}</button>
                        </form>
                    </li>
                </ol>
            @else
                <p class="mt-4 text-sm">{{ __('Recovery codes left:') }} <strong>{{ $remaining }}</strong></p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <form method="POST" action="{{ route('security.codes') }}" class="space-y-2">@csrf
                        <input type="password" name="password" required autocomplete="current-password" class="input" placeholder="{{ __('Your password') }}">
                        <button class="btn-secondary w-full">{{ __('New recovery codes') }}</button>
                    </form>
                    @unless(\App\Models\Setting::get('auth.two_factor_required', false))
                    <form method="POST" action="{{ route('security.disable') }}" class="space-y-2" onsubmit="return confirm('Turn off two-factor sign-in?')">@csrf
                        <input type="password" name="password" required autocomplete="current-password" class="input" placeholder="{{ __('Your password') }}">
                        <button class="btn-secondary w-full">{{ __('Turn off') }}</button>
                    </form>
                    @endunless
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
