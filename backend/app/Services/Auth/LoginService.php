<?php

namespace App\Services\Auth;

use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Credential check with lockout after N failures (NFFRQ023) and idle-account disabling (NFFRQ009). */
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
            $user->failed_login_attempts++;
            $max = (int) Setting::get('auth.max_attempts', 4);
            if ($user->failed_login_attempts >= $max) {
                $user->locked_until = now()->addMinutes((int) Setting::get('auth.lockout_minutes', 15));
                $user->failed_login_attempts = 0;
                AuditLogger::log('auth.locked', $user, [], [], $user->id);
            }
            $user->save();
            AuditLogger::log('auth.failed', $user, [], [], $user->id);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => now(), 'last_activity_at' => now()])->save();
        AuditLogger::log('auth.login', $user, [], [], $user->id);

        return $user;
    }
}
