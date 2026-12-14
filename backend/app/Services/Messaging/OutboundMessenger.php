<?php

namespace App\Services\Messaging;

use App\Enums\CaseChannel;
use App\Jobs\SendChannelMessage;
use App\Models\ChannelMessage;
use App\Models\GrmCase;
use App\Support\PhoneHasher;

/** Queues a message to a complainant on the channel they used (WhatsApp if they came by WhatsApp, else SMS). */
class OutboundMessenger
{
    public function toComplainant(GrmCase $case, string $body): ?ChannelMessage
    {
        $phone = $case->complainant?->phone;
        if (! $phone) {
            return null;
        }
        $channel = $case->channel === CaseChannel::WhatsApp ? 'whatsapp' : 'sms';

        return $this->queue($channel, $phone, $body, $case->id);
    }

    public function queue(string $channel, string $phone, string $body, ?int $caseId = null, array $buttons = []): ChannelMessage
    {
        $msg = ChannelMessage::query()->create([
            'channel' => $channel,
            'direction' => 'out',
            'phone_hash' => PhoneHasher::hash($phone),
            'phone' => PhoneHasher::normalize($phone),
            'body' => $body,
            'grm_case_id' => $caseId,
            'status' => 'queued',
        ]);
        SendChannelMessage::dispatch($msg->id, $buttons)->afterCommit();

        return $msg;
    }
}
