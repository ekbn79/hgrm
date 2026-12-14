<x-layouts.app title="Audit trail" subtitle="Append-only record of sign-ins, case actions and configuration changes">
    <form class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div><label class="label">Event starts with</label><input name="event" value="{{ request('event') }}" placeholder="auth., case., user." class="input w-48"></div>
        <div><label class="label">User</label><select name="user_id" class="input w-56"><option value="">Anyone</option>@foreach($users as $usr)<option value="{{ $usr->id }}" @selected(request('user_id') == $usr->id)>{{ $usr->name }}</option>@endforeach</select></div>
        <div><label class="label">From</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">To</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <button class="btn-secondary">Filter</button>
    </form>
    <div class="card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead><tr>@foreach(['When', 'User', 'Event', 'Record', 'Change', 'IP'] as $h)<th class="table-th">{{ $h }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach($logs as $l)
                <tr class="align-top">
                    <td class="table-td whitespace-nowrap">{{ $l->created_at->format('d M Y H:i:s') }}</td>
                    <td class="table-td">{{ $l->user?->name ?? 'System' }}</td>
                    <td class="table-td font-mono text-xs">{{ $l->event }}</td>
                    <td class="table-td">{{ $l->auditable_type }} {{ $l->auditable_id }}</td>
                    <td class="table-td max-w-md font-mono text-xs break-all text-slate-500">@if($l->old_values)<span class="text-rose-500">− {{ json_encode($l->old_values) }}</span><br>@endif @if($l->new_values)<span class="text-emerald-500">+ {{ json_encode($l->new_values) }}</span>@endif</td>
                    <td class="table-td">{{ $l->ip_address }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.app>
