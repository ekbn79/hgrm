<x-layouts.app title="System health" :subtitle="'PHP '.$php.' · Laravel '.$laravel.' · '.$environment">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($checks as $name => [$ok, $detail])
            <div class="card p-5">
                <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full {{ $ok ? 'bg-emerald-500' : 'bg-rose-500' }}"></span><p class="text-sm font-semibold">{{ $name }}</p></div>
                <p class="mt-2 text-2xl font-black">{{ $detail }}</p>
            </div>
        @endforeach
    </div>
    <p class="mt-6 text-sm text-slate-500">Machine-readable health check: <code>/up</code>. Backups, firewall and server monitoring are described in docs/operations.md.</p>
</x-layouts.app>
