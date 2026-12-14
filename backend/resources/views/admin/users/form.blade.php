<x-layouts.app :title="$user->exists ? 'Edit user' : 'New user'">
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid gap-6 lg:grid-cols-2">
        @csrf @if($user->exists) @method('PUT') @endif
        <section class="card space-y-4 p-6">
            <div><label class="label">Full name</label><input name="name" value="{{ old('name', $user->name) }}" required class="input"></div>
            <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="input"></div>
            <div><label class="label">Phone</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="input"></div>
            <div><label class="label">Role</label><select name="role_id" class="input" required>@foreach($roles as $r)<option value="{{ $r->id }}" @selected(old('role_id', $user->role_id) == $r->id)>{{ $r->name }}</option>@endforeach</select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">District (data scope)</label><select name="district_id" class="input"><option value="">–</option>@foreach($districts as $d)<option value="{{ $d->id }}" @selected(old('district_id', $user->district_id) == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
                <div><label class="label">Programme (data scope)</label><select name="programme_id" class="input"><option value="">–</option>@foreach($programmes as $p)<option value="{{ $p->id }}" @selected(old('programme_id', $user->programme_id) == $p->id)>{{ $p->code }}</option>@endforeach</select></div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->exists ? $user->is_active : true))> Active</label>
            <button class="btn-primary">Save</button>
        </section>
        <section class="card p-6">
            <h2 class="mb-1 text-sm font-bold">Extra permissions</h2>
            <p class="mb-4 text-xs text-slate-500">Added on top of the role's permissions.</p>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach($permissions as $p)
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="permissions[]" value="{{ $p->id }}" @checked(in_array($p->id, old('permissions', $granted)))><span>{{ $p->description }}<span class="block text-xs text-slate-500">{{ $p->slug }}</span></span></label>
                @endforeach
            </div>
        </section>
    </form>
</x-layouts.app>
