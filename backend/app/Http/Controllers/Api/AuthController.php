<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\Auth\LoginService;
use App\Services\Auth\PasswordPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request, LoginService $login): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20'],
        ]);
        $user = $login->attempt($data['email'], $data['password']);
        if ($user->hasTwoFactor()) {
            if (empty($data['code'])) {
                return response()->json([
                    'message' => 'Enter the 6-digit code from your authenticator app.',
                    'two_factor_required' => true,
                    'errors' => ['code' => ['Enter the 6-digit code from your authenticator app.']],
                ], 422);
            }
            $login->verifySecondFactor($user, $data['code']);
        } elseif (Setting::get('auth.two_factor_required', false)) {
            return response()->json(['message' => 'Two-factor sign-in is required. Set it up in the web portal under Security first.', 'code' => 'two_factor_setup_required'], 403);
        }
        $login->complete($user);
        $token = $user->createToken($data['device_name'], ['*'], now()->addDays(30));

        return response()->json(['token' => $token->plainTextToken, 'user' => $this->profile($user)]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        AuditLogger::log('auth.logout', $request->user());

        return response()->json(['status' => 'ok']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['current_password' => ['required', 'string'], 'password' => PasswordPolicy::rules($user)]);
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }
        PasswordPolicy::change($user, $data['password']);
        AuditLogger::log('auth.password_changed', $user);

        return response()->json(['status' => 'ok']);
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255'], 'platform' => ['required', 'in:ios,android,web']]);
        DeviceToken::query()->updateOrCreate(['token' => $data['token']], ['user_id' => $request->user()->id, 'platform' => $data['platform']]);

        return response()->json(['status' => 'ok']);
    }

    private function profile($user): array
    {
        $user->loadMissing(['role', 'district', 'programme']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->only(['slug', 'name']),
            'district' => $user->district?->only(['id', 'name']),
            'programme' => $user->programme?->only(['id', 'code', 'name']),
            'permissions' => $user->permissionSlugs(),
            'password_expired' => $user->passwordExpired(),
        ];
    }
}
