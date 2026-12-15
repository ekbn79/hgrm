<x-layouts.app title="Users">
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <form class="flex flex-wrap items-end gap-3">
            <input name="q" value="{{ request('q') }}" placeholder="Name or email" class="input w-64">
            <select name="role_id" class="input w-56"><option value="">All roles</option>@foreach($roles as $r)<option value="{{ $r->id }}" @selected(request('role_id') == $r->id)>{{ $r->name }}</option>@endforeach</select>
            <button class="btn-secondary">Filter</button>
        </form>
        <a href="{{ route('admin.users.create') }}" class="btn-primary ml-auto">+ New user</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5">
            <thead><tr>@foreach(['Name', 'Role', 'Scope', 'Last sign-in', 'Status', ''] as $h)<th class="table-th">{{ $h }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach($users as $usr)
                <tr>
                    <td class="table-td"><p class="font-semibold">{{ $usr->name }}</p><p class="text-xs text-slate-500">{{ $usr->email }}</p></td>
                    <td class="table-td">{{ $usr->role?->name }}</td>
                    <td class="table-td">{{ $usr->district?->name ?? $usr->programme?->code ?? 'National' }}</td>
                    <td class="table-td">{{ $usr->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td class="table-td">
                        @if($usr->isLocked())<span class="badge bg-amber-500/15 text-amber-600">Locked</span>
                        @elseif(!$usr->is_active)<span class="badge bg-slate-500/15 text-slate-500">Disabled</span>
                        @else<span class="badge bg-emerald-500/15 text-emerald-600 dark:text-emerald-300">Active</span>@endif
                    </td>
                    <td class="table-td whitespace-nowrap text-right">
                        <a href="{{ route('admin.users.edit', $usr) }}" class="btn-secondary !py-1">Edit</a>
                        @if($usr->isLocked() || !$usr->is_active)<form method="POST" action="{{ route('admin.users.unlock', $usr) }}" class="inline">@csrf<button class="btn-secondary !py-1">Unlock</button></form>@endif
                        <form method="POST" action="{{ route('admin.users.reset-password', $usr) }}" class="inline" onsubmit="return confirm('Reset this user\'s password?')">@csrf<button class="btn-secondary !py-1">Reset password</button></form>
                        @if($usr->hasTwoFactor())<form method="POST" action="{{ route('admin.users.reset-two-factor', $usr) }}" class="inline" onsubmit="return confirm('Remove this user\'s two-factor sign-in? They will need to set it up again.')">@csrf<button class="btn-secondary !py-1">Reset 2FA</button></form>@endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.app>
