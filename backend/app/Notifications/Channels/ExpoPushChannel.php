<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Mobile push via the Expo push service (FRQ024). Disabled unless services.expo.enabled is true. */
class ExpoPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! config('services.expo.enabled') || ! method_exists($notification, 'toExpoPush')) {
            return;
        }
        $payload = $notification->toExpoPush($notifiable);
        $messages = $notifiable->deviceTokens()->pluck('token')
            ->map(fn ($t) => ['to' => $t, 'sound' => 'default'] + $payload)->values()->all();
        if (! $messages) {
            return;
        }
        $response = Http::timeout(10)->withToken((string) config('services.expo.access_token'))
            ->post('https://exp.host/--/api/v2/push/send', $messages);
        if ($response->failed()) {
            Log::warning('Expo push failed', ['status' => $response->status()]);
        }
    }
}
