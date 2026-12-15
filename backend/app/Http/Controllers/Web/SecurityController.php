<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Auth\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** The signed-in user's own two-factor settings. */
class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $setup = null;
        if (! $user->hasTwoFactor()) {
            $secret = $request->session()->get('two_factor_setup') ?? TwoFactor::generateSecret();
            $request->session()->put('two_factor_setup', $secret);
            $setup = ['secret' => $secret, 'qr' => TwoFactor::qrSvg(TwoFactor::otpauthUrl($user, $secret))];
        }

        return view('security', [
            'user' => $user,
            'setup' => $setup,
            'recoveryCodes' => $request->session()->pull('recovery_codes'),
            'remaining' => count($user->two_factor_recovery_codes ?? []),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $secret = $request->session()->get('two_factor_setup');
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        if (! $secret || ! TwoFactor::verify($secret, $data['code'], $user)) {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Scan the QR code again and enter the current code.']);
        }
        [$plain, $hashes] = TwoFactor::recoveryCodes();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $hashes, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('two_factor_setup');
        AuditLogger::log('auth.two_factor_enabled', $user);

        return redirect()->route('security')->with('recovery_codes', $plain)->with('success', 'Two-factor sign-in is on.');
    }

    public function regenerateCodes(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->confirmPassword($request);
        [$plain, $hashes] = TwoFactor::recoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $hashes])->save();
        AuditLogger::log('auth.recovery_codes_regenerated', $user);

        return redirect()->route('security')->with('recovery_codes', $plain);
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->confirmPassword($request);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        AuditLogger::log('auth.two_factor_disabled', $user);

        return redirect()->route('security')->with('success', 'Two-factor sign-in is off.');
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(['password' => ['required', 'string']]);
        if (! Hash::check($request->input('password'), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'The password is incorrect.']);
        }
    }
}
