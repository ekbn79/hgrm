<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\ApiRequestLog;
use App\Models\IntegrationEvent;
use App\Models\Programme;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** API key management and usage logs for partner systems (admin FR 11). */
class ApiClientController extends Controller
{
    public const SCOPES = ['cases:read' => 'Read cases', 'cases:write' => 'Create / update cases', 'webhooks:cases' => 'Receive case events (webhook)'];

    public function index(): View
    {
        return view('admin.api-clients', [
            'clients' => ApiClient::query()->with('programme')->orderBy('name')->get(),
            'programmes' => Programme::query()->orderBy('name')->get(),
            'scopes' => self::SCOPES,
            'events' => IntegrationEvent::query()->with('apiClient')->latest('id')->limit(25)->get(),
            'requests' => ApiRequestLog::query()->latest('id')->limit(25)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'system' => ['required', 'in:SCTP,UBR,CSEPWP,NRIS,OTHER'],
            'programme_id' => ['nullable', 'exists:programmes,id'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['in:'.implode(',', array_keys(self::SCOPES))],
            'webhook_url' => ['nullable', 'url:https', 'max:255'],
        ]);
        $secret = $data['webhook_url'] ? Str::random(40) : null;
        [$client, $key] = ApiClient::issue($data + ['webhook_secret' => $secret, 'is_active' => true]);
        AuditLogger::log('api_client.created', $client, [], $client->only(['name', 'system', 'scopes']));

        return back()->with('success', "API key for {$client->name}: {$key}".($secret ? " · Webhook signing secret: {$secret}" : '').' — copy them now, they will not be shown again.');
    }

    public function toggle(ApiClient $apiClient): RedirectResponse
    {
        $apiClient->update(['is_active' => ! $apiClient->is_active]);
        AuditLogger::log('api_client.toggled', $apiClient, [], ['is_active' => $apiClient->is_active]);

        return back()->with('success', $apiClient->is_active ? 'Key enabled.' : 'Key revoked.');
    }

    public function retry(IntegrationEvent $event): RedirectResponse
    {
        $event->update(['status' => 'pending', 'available_at' => now()]);

        return back()->with('success', 'Event queued for redelivery.');
    }
}
