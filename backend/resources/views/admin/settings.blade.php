<x-layouts.app title="Settings" subtitle="Service standards, notifications and security policy">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="card divide-y divide-slate-100 dark:divide-white/5">@csrf @method('PUT')
        @foreach($settings as $s)
            <div class="flex flex-wrap items-center gap-4 px-5 py-4">
                <div class="min-w-64 flex-1"><p class="text-sm font-semibold">{{ $s->description ?? $s->key }}</p><p class="text-xs text-slate-500">{{ $s->key }}</p></div>
                @if(is_bool($s->value))
                    <input type="checkbox" name="settings[{{ $s->key }}]" value="1" @checked($s->value) class="h-5 w-5">
                @elseif(is_int($s->value))
                    <input type="number" min="0" name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="input w-32">
                @elseif(is_array($s->value))
                    <input name="settings[{{ $s->key }}]" value="{{ implode(', ', $s->value) }}" class="input w-96">
                @else
                    <input name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="input w-64">
                @endif
            </div>
        @endforeach
        <div class="px-5 py-4"><button class="btn-primary">Save settings</button></div>
    </form>
</x-layouts.app>
