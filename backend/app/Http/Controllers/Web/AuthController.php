<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Auth\LoginService;
use App\Services\Auth\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, LoginService $login): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = $login->attempt($data['email'], $data['password']);
        if ($user->hasTwoFactor()) {
            $request->session()->put('two_factor', ['user_id' => $user->id, 'expires' => now()->addMinutes(5)->timestamp]);

            return redirect()->route('two-factor.challenge');
        }
        $login->complete($user);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function showTwoFactor(Request $request): View|RedirectResponse
    {
        return $this->pendingUser($request) ? view('auth.two-factor') : redirect()->route('login');
    }

    public function twoFactor(Request $request, LoginService $login): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Your sign-in timed out. Please start again.']);
        }
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $login->verifySecondFactor($user, $data['code']);
        $request->session()->forget('two_factor');
        $login->complete($user);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('two_factor');
        if (! $pending || $pending['expires'] < now()->timestamp) {
            return null;
        }

        return User::query()->find($pending['user_id']);
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLogger::log('auth.logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showChangePassword(): View
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate(['current_password' => ['required', 'string'], 'password' => PasswordPolicy::rules($user)]);
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }
        PasswordPolicy::change($user, $data['password']);
        Auth::logoutOtherDevices($data['password']);
        $user->tokens()->delete();
        AuditLogger::log('auth.password_changed', $user);

        return redirect('/')->with('success', 'Password changed.');
    }
}
