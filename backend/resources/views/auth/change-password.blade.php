<x-layouts.app title="{{ __('Change password') }}">
    <div class="card mx-auto max-w-lg p-6">
        <form method="POST" action="{{ route('password.change.store') }}" class="space-y-4">
            @csrf
            <div><label class="label">{{ __('Current password') }}</label><input type="password" name="current_password" class="input" required autocomplete="current-password"></div>
            <div><label class="label">{{ __('New password') }}</label><input type="password" name="password" class="input" required autocomplete="new-password"></div>
            <div><label class="label">{{ __('Confirm new password') }}</label><input type="password" name="password_confirmation" class="input" required autocomplete="new-password"></div>
            <p class="text-xs text-slate-500 dark:text-slate-400">At least {{ \App\Models\Setting::get('password.min_length', 10) }} characters with upper and lower case letters, a number and a symbol. You cannot reuse your last {{ \App\Models\Setting::get('password.history', 5) }} passwords. Passwords expire every {{ \App\Models\Setting::get('password.expiry_days', 90) }} days.</p>
            <button class="btn-primary">{{ __('Change password') }}</button>
        </form>
    </div>
</x-layouts.app>
