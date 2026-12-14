<?php

namespace App\Jobs;

use App\Models\ChannelMessage;
use App\Services\Messaging\SmsGateway;
use App\Services\Messaging\WhatsAppGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendChannelMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $messageId, public array $buttons = []) {}

    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(SmsGateway $sms, WhatsAppGateway $whatsapp): void
    {
        $msg = ChannelMessage::query()->find($this->messageId);
        if (! $msg || $msg->status === 'sent') {
            return; // idempotent on retry
        }
        $id = $msg->channel === 'whatsapp'
            ? $whatsapp->send($msg->phone, $msg->body, $this->buttons)
            : $sms->send($msg->phone, $msg->body);
        $msg->forceFill(['status' => 'sent', 'provider_message_id' => $id])->save();
    }

    public function failed(Throwable $e): void
    {
        ChannelMessage::query()->whereKey($this->messageId)->update(['status' => 'failed']);
    }
}
