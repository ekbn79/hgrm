<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Role × permission matrix (granular RBAC, NFFRQ013). The admin role always keeps every permission. */
class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles', [
            'roles' => Role::query()->with('permissions:id')->orderBy('id')->get(),
            'permissions' => Permission::query()->orderBy('module')->orderBy('slug')->get()->groupBy('module'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $matrix = $request->validate(['matrix' => ['array'], 'matrix.*' => ['array'], 'matrix.*.*' => ['integer', 'exists:permissions,id']])['matrix'] ?? [];
        foreach (Role::query()->where('slug', '!=', 'admin')->get() as $role) {
            $before = $role->permissions()->pluck('permissions.id')->sort()->values()->all();
            $after = collect($matrix[$role->id] ?? [])->map(fn ($v) => (int) $v)->sort()->values()->all();
            if ($before !== $after) {
                $role->permissions()->sync($after);
                AuditLogger::log('role.permissions_changed', $role, ['permissions' => $before], ['permissions' => $after]);
            }
        }

        return back()->with('success', 'Permissions saved.');
    }
}
