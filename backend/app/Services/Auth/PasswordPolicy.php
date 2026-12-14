<?php

namespace App\Services\Auth;

use App\Models\Setting;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Configurable password policy (NFFRQ015, NFFRQ006): complexity, history/reuse, forbidden list. */
class PasswordPolicy
{
    public static function rules(?User $user = null): array
    {
        $rule = Password::min((int) Setting::get('password.min_length', 10));
        if (Setting::get('password.require_mixed_case', true)) {
            $rule->mixedCase();
        }
        if (Setting::get('password.require_numbers', true)) {
            $rule->numbers();
        }
        if (Setting::get('password.require_symbols', true)) {
            $rule->symbols();
        }

        return ['required', 'string', 'confirmed', $rule, function (string $attr, mixed $value, Closure $fail) use ($user) {
            $forbidden = array_map('strtolower', (array) Setting::get('password.forbidden', ['password', 'malawi', 'hgrm', 'welcome', '12345678']));
            foreach ($forbidden as $word) {
                if ($word !== '' && str_contains(strtolower((string) $value), $word)) {
                    $fail('The password contains a forbidden word.');

                    return;
                }
            }
            if ($user) {
                $history = (int) Setting::get('password.history', 5);
                $previous = $user->passwordHistories()->latest('id')->limit($history)->pluck('password')->push($user->password);
                foreach ($previous as $hash) {
                    if ($hash && Hash::check((string) $value, $hash)) {
                        $fail('You cannot reuse one of your recent passwords.');

                        return;
                    }
                }
            }
        }];
    }

    public static function change(User $user, string $plain): void
    {
        if ($user->password) {
            $user->passwordHistories()->create(['password' => $user->password]);
        }
        $user->password = $plain;
        $user->password_changed_at = now();
        $user->save();
    }
}
