<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** WhatsApp Business Cloud API (Meta). */
class MetaWhatsAppGateway implements WhatsAppGateway
{
    public function send(string $phone, string $message, array $buttons = []): ?string
    {
        $cfg = config('services.whatsapp');
        $to = ltrim($phone, '+');
        $payload = $buttons
            ? ['type' => 'interactive', 'interactive' => [
                'type' => 'button',
                'body' => ['text' => mb_substr($message, 0, 1024)],
                'action' => ['buttons' => array_map(fn ($b) => ['type' => 'reply', 'reply' => ['id' => $b['id'], 'title' => mb_substr($b['title'], 0, 20)]], array_slice($buttons, 0, 3))],
            ]]
            : ['type' => 'text', 'text' => ['body' => mb_substr($message, 0, 4096)]];

        $response = Http::withToken($cfg['access_token'])->timeout(15)
            ->post("https://graph.facebook.com/{$cfg['api_version']}/{$cfg['phone_number_id']}/messages",
                ['messaging_product' => 'whatsapp', 'to' => $to] + $payload);
        if ($response->failed()) {
            throw new RuntimeException("WhatsApp API returned HTTP {$response->status()}");
        }

        return $response->json('messages.0.id');
    }
}
