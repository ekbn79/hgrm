<x-layouts.app title="Interoperability" subtitle="API keys and webhooks for SCTP, UBR, Mthandizi and other systems">
    <div class="grid gap-6 xl:grid-cols-3">
        <section class="card overflow-x-auto xl:col-span-2">
            <table class="min-w-full text-sm">
                <thead><tr>@foreach(['System', 'Scopes', 'Webhook', 'Last used', 'Status', ''] as $h)<th class="table-th">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                @forelse($clients as $c)
                    <tr>
                        <td class="table-td"><p class="font-semibold">{{ $c->name }}</p><p class="text-xs text-slate-500">{{ $c->system }} · key hgrm_{{ $c->key_prefix }}…{{ $c->programme ? ' · '.$c->programme->code : '' }}</p></td>
                        <td class="table-td">{{ implode(', ', $c->scopes) }}</td>
                        <td class="table-td max-w-48 truncate">{{ $c->webhook_url ?? '–' }}</td>
                        <td class="table-td">{{ $c->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="table-td">{!! $c->is_active ? '<span class="badge bg-emerald-500/15 text-emerald-600">Active</span>' : '<span class="badge bg-slate-500/15 text-slate-500">Revoked</span>' !!}</td>
                        <td class="table-td"><form method="POST" action="{{ route('admin.api-clients.toggle', $c) }}">@csrf<button class="btn-secondary !py-1">{{ $c->is_active ? 'Revoke' : 'Enable' }}</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No partner systems connected yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
        <section class="card p-5">
            <h2 class="mb-3 text-sm font-bold">Connect a system</h2>
            <form method="POST" action="{{ route('admin.api-clients.store') }}" class="space-y-3">@csrf
                <input name="name" required placeholder="e.g. SCTP Target MIS (production)" class="input">
                <select name="system" class="input">@foreach(['SCTP', 'UBR', 'CSEPWP', 'NRIS', 'OTHER'] as $s)<option>{{ $s }}</option>@endforeach</select>
                <select name="programme_id" class="input"><option value="">All programmes</option>@foreach($programmes as $p)<option value="{{ $p->id }}">{{ $p->code }} only</option>@endforeach</select>
                <div class="space-y-1 text-sm">@foreach($scopes as $s => $label)<label class="flex items-center gap-2"><input type="checkbox" name="scopes[]" value="{{ $s }}" @checked($s === 'cases:read')> {{ $label }}</label>@endforeach</div>
                <input name="webhook_url" type="url" placeholder="https://partner.example/hgrm-webhook (optional)" class="input">
                <button class="btn-primary w-full">Create key</button>
            </form>
            <p class="mt-3 text-xs text-slate-500">See docs/interoperability.md for the API contract.</p>
        </section>
    </div>
    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="card overflow-x-auto">
            <h2 class="px-5 pt-5 text-sm font-bold">Recent webhook deliveries</h2>
            <table class="mt-3 min-w-full text-sm"><tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach($events as $e)
                <tr><td class="table-td">{{ $e->apiClient?->system }}</td><td class="table-td">{{ $e->event }}</td><td class="table-td">{{ $e->status }} ({{ $e->attempts }})</td>
                    <td class="table-td text-xs text-rose-500">{{ \Illuminate\Support\Str::limit($e->last_error, 40) }}</td>
                    <td class="table-td">@if($e->status === 'failed')<form method="POST" action="{{ route('admin.api-clients.retry', $e) }}">@csrf<button class="btn-secondary !py-1">Retry</button></form>@endif</td></tr>
            @endforeach
            </tbody></table>
        </section>
        <section class="card overflow-x-auto">
            <h2 class="px-5 pt-5 text-sm font-bold">Recent API requests</h2>
            <table class="mt-3 min-w-full text-sm"><tbody class="divide-y divide-slate-100 dark:divide-white/5">
            @foreach($requests as $r)
                <tr><td class="table-td">{{ $r->created_at->format('d M H:i') }}</td><td class="table-td">{{ $r->method }} /{{ $r->path }}</td><td class="table-td {{ $r->status >= 400 ? 'text-rose-500' : '' }}">{{ $r->status }}</td><td class="table-td">{{ $r->duration_ms }} ms</td></tr>
            @endforeach
            </tbody></table>
        </section>
    </div>
</x-layouts.app>
