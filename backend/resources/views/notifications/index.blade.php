<x-layouts.app title="{{ __('Alerts') }}">
    <form method="POST" action="{{ route('notifications.read') }}" class="mb-4">@csrf<button class="btn-secondary">{{ __('Mark all as read') }}</button></form>
    <div class="card divide-y divide-slate-100 dark:divide-white/5">
        @forelse($notifications as $n)
            <a href="{{ isset($n->data['case_reference']) ? route('cases.show', $n->data['case_reference']) : '#' }}" class="flex items-start gap-3 px-5 py-4 hover:bg-slate-50 dark:hover:bg-white/5">
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-slate-400/40' : 'bg-brand-500' }}"></span>
                <div class="flex-1"><p class="text-sm {{ $n->read_at ? '' : 'font-semibold' }}">{{ $n->data['message'] ?? '' }}</p><p class="text-xs text-slate-500">{{ $n->created_at->diffForHumans() }}</p></div>
            </a>
        @empty
            <p class="px-5 py-8 text-center text-sm text-slate-500">{{ __('No alerts.') }}</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</x-layouts.app>
