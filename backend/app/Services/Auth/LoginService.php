<?php

namespace App\Services\Auth;

use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Credential check (password, then optional two-factor code) with lockout after N failures (NFFRQ023) and idle-account disabling (NFFRQ009). */
class LoginService
{
    public function attempt(string $email, string $password): User
    {
        $user = User::query()->where('email', strtolower(trim($email)))->first();

        if (! $user) {
            AuditLogger::log('auth.failed', null, [], ['email' => $email]);
            Hash::make($password); // keep response time similar to a real check
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }
        if ($user->isLocked()) {
            AuditLogger::log('auth.locked_attempt', $user, [], [], $user->id);
            throw ValidationException::withMessages(['email' => 'Account temporarily locked after repeated failed attempts. Try again later or contact the administrator.']);
        }
        if (! $user->is_active) {
            AuditLogger::log('auth.inactive_attempt', $user, [], [], $user->id);
            throw ValidationException::withMessages(['email' => 'This account is disabled. Contact the system administrator.']);
        }
        if (! Hash::check($password, $user->password)) {
            $this->recordFailure($user);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        return $user;
    }

    /** Second step for users with two-factor sign-in: an authenticator code or an unused recovery code. */
    public function verifySecondFactor(User $user, string $code): void
    {
        if ($user->isLocked()) {
            throw ValidationException::withMessages(['code' => 'Account temporarily locked after repeated failed attempts. Try again later.']);
        }
        $ok = TwoFactor::verify((string) $user->two_factor_secret, $code, $user);
        if (! $ok && strlen(trim($code)) > 6 && TwoFactor::useRecoveryCode($user, $code)) {
            $ok = true;
            AuditLogger::log('auth.recovery_code_used', $user, [], [], $user->id);
        }
        if (! $ok) {
            $this->recordFailure($user, 'auth.two_factor_failed');
            throw ValidationException::withMessages(['code' => 'That code is not valid. Check the time on your phone and try again.']);
        }
    }

    /** Marks a completed sign-in (after the second factor where one is set up). */
    public function complete(User $user): void
    {
        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => now(), 'last_activity_at' => now()])->save();
        AuditLogger::log('auth.login', $user, [], [], $user->id);
    }

    public function recordFailure(User $user, string $event = 'auth.failed'): void
    {
        $user->failed_login_attempts++;
        $max = (int) Setting::get('auth.max_attempts', 4);
        if ($user->failed_login_attempts >= $max) {
            $user->locked_until = now()->addMinutes((int) Setting::get('auth.lockout_minutes', 15));
            $user->failed_login_attempts = 0;
            AuditLogger::log('auth.locked', $user, [], [], $user->id);
        }
        $user->save();
        AuditLogger::log($event, $user, [], [], $user->id);
    }
}
