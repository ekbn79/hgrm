<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Permission;
use App\Models\Programme;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Auth\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()->with(['role', 'district', 'programme'])
            ->when($request->input('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->when($request->input('role_id'), fn ($q, $r) => $q->where('role_id', $r))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::query()->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', $this->formData(new User));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $temp = Str::password(14);
        $user = new User($data + ['password' => $temp]);
        $user->save();
        $user->directPermissions()->sync($request->input('permissions', []));
        AuditLogger::log('user.created', $user, [], $user->only(['name', 'email', 'role_id', 'district_id', 'programme_id']));

        return redirect()->route('admin.users.index')->with('success', "User created. Temporary password: {$temp} (they must change it at first sign-in).");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        $old = $user->only(array_keys($data));
        $user->fill($data)->save();
        $user->directPermissions()->sync($request->input('permissions', []));
        if (! $user->is_active) {
            $user->tokens()->delete();
        }
        AuditLogger::log('user.updated', $user, $old, $user->only(array_keys($data)));

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function unlock(User $user): RedirectResponse
    {
        $user->forceFill(['locked_until' => null, 'failed_login_attempts' => 0, 'is_active' => true, 'last_login_at' => now()])->save();
        AuditLogger::log('user.unlocked', $user);

        return back()->with('success', "{$user->name} unlocked and re-enabled.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $temp = Str::password(14);
        PasswordPolicy::change($user, $temp);
        $user->forceFill(['password_changed_at' => null])->save(); // force change at next sign-in
        $user->tokens()->delete();
        AuditLogger::log('user.password_reset', $user);

        return back()->with('success', "Temporary password for {$user->name}: {$temp}");
    }

    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        $user->tokens()->delete();
        AuditLogger::log('user.two_factor_reset', $user);

        return back()->with('success', "Two-factor sign-in removed for {$user->name}. They can set it up again under Security.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'exists:roles,id'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'programme_id' => ['nullable', 'exists:programmes,id'],
            'is_active' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);
        $data['email'] = strtolower($data['email']);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['permissions']);

        return $data;
    }

    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::query()->orderBy('name')->get(),
            'districts' => District::query()->orderBy('name')->get(),
            'programmes' => Programme::query()->orderBy('name')->get(),
            'permissions' => Permission::query()->orderBy('module')->orderBy('slug')->get(),
            'granted' => $user->exists ? $user->directPermissions()->pluck('permissions.id')->all() : [],
        ];
    }
}
