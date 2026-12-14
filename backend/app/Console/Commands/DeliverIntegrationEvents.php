<?php

namespace App\Console\Commands;

use App\Models\IntegrationEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

#[Signature('hgrm:deliver-integration-events {--limit=100}')]
#[Description('Deliver pending case events to partner MIS webhooks (signed, retried with backoff)')]
class DeliverIntegrationEvents extends Command
{
    public function handle(): int
    {
        $events = IntegrationEvent::query()->with('apiClient')
            ->whereIn('status', ['pending', 'retrying'])
            ->where('available_at', '<=', now())
            ->orderBy('id')->limit((int) $this->option('limit'))->get();

        foreach ($events as $event) {
            $client = $event->apiClient;
            $body = json_encode(['id' => $event->uuid, 'event' => $event->event, 'data' => $event->payload], JSON_UNESCAPED_SLASHES);
            $signature = hash_hmac('sha256', $body, (string) $client->webhook_secret);
            $event->attempts++;
            try {
                $response = Http::timeout(15)->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-HGRM-Event' => $event->event,
                    'X-HGRM-Delivery' => $event->uuid,
                    'X-HGRM-Signature' => "sha256={$signature}",
                ])->withBody($body, 'application/json')->post($client->webhook_url);
                if ($response->successful()) {
                    $event->forceFill(['status' => 'delivered', 'delivered_at' => now(), 'last_error' => null])->save();

                    continue;
                }
                $error = "HTTP {$response->status()}";
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
            $dead = $event->attempts >= 10;
            $event->forceFill([
                'status' => $dead ? 'failed' : 'retrying',
                'last_error' => mb_substr($error, 0, 1000),
                'available_at' => now()->addMinutes(min(2 ** $event->attempts, 720)),
            ])->save();
        }
        $this->info("Processed {$events->count()} event(s).");

        return self::SUCCESS;
    }
}
