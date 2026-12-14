<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Africa's Talking bulk SMS (covers Airtel and TNM in Malawi). Shortcode can be zero-rated / reverse-billed. */
class AfricasTalkingSmsGateway implements SmsGateway
{
    public function send(string $phone, string $message): ?string
    {
        $cfg = config('services.africastalking');
        $base = $cfg['username'] === 'sandbox' ? 'https://api.sandbox.africastalking.com' : 'https://api.africastalking.com';
        $response = Http::asForm()->acceptJson()->timeout(15)
            ->withHeaders(['apiKey' => $cfg['api_key']])
            ->post("{$base}/version1/messaging", array_filter([
                'username' => $cfg['username'],
                'to' => $phone,
                'message' => $message,
                'from' => $cfg['sender_id'] ?: null,
            ]));
        if ($response->failed()) {
            throw new RuntimeException("SMS gateway returned HTTP {$response->status()}");
        }

        return $response->json('SMSMessageData.Recipients.0.messageId');
    }
}
