<?php

namespace App\Services\Messaging;

interface SmsGateway
{
    /** @return string|null provider message id */
    public function send(string $phone, string $message): ?string;
}
