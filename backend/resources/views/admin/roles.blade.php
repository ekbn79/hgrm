<x-layouts.app title="Roles & permissions" subtitle="Tick what each role may do. The System Administrator role always has every permission.">
    <form method="POST" action="{{ route('admin.roles.update') }}">@csrf @method('PUT')
        <div class="card overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead><tr><th class="table-th sticky left-0 bg-white dark:bg-ink-800">Permission</th>@foreach($roles as $r)<th class="table-th text-center">{{ $r->name }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach($permissions as $module => $perms)
                    <tr><td colspan="{{ $roles->count() + 1 }}" class="bg-slate-50 px-4 py-2 text-xs font-bold tracking-widest text-slate-500 uppercase dark:bg-ink-900">{{ $module }}</td></tr>
                    @foreach($perms as $p)
                        <tr class="border-t border-slate-100 dark:border-white/5">
                            <td class="table-td sticky left-0 bg-white dark:bg-ink-800">{{ $p->description }}<span class="block text-xs text-slate-500">{{ $p->slug }}</span></td>
                            @foreach($roles as $r)
                                <td class="text-center"><input type="checkbox" name="matrix[{{ $r->id }}][]" value="{{ $p->id }}" @checked($r->permissions->contains('id', $p->id)) @disabled($r->slug === 'admin')></td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table>
        </div>
        <button class="btn-primary mt-4">Save permissions</button>
    </form>
</x-layouts.app>
