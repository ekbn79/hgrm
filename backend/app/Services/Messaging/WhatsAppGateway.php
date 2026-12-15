<?php

namespace App\Services\Messaging;

interface WhatsAppGateway
{
    /** @param array<int, array{id: string, title: string}> $buttons up to 3 quick-reply buttons */
    public function send(string $phone, string $message, array $buttons = []): ?string;
}
