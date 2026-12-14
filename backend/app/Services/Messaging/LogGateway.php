<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Development / training gateway: writes messages to the log instead of sending them. */
class LogGateway implements SmsGateway, WhatsAppGateway
{
    public function send(string $phone, string $message, array $buttons = []): ?string
    {
        Log::channel(config('logging.default'))->info('[messaging] outbound', ['to' => Str::mask($phone, '*', 4, 5), 'message' => $message]);

        return 'log-'.Str::uuid();
    }
}
