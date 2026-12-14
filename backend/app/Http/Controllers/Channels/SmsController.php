<?php

namespace App\Http\Controllers\Channels;

use App\Enums\CaseChannel;
use App\Http\Controllers\Controller;
use App\Models\ChannelMessage;
use App\Services\ConversationEngine;
use App\Services\Messaging\OutboundMessenger;
use App\Support\PhoneHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Inbound two-way SMS (Africa's Talking callback). Replies are queued, not returned inline. */
class SmsController extends Controller
{
    public function __invoke(Request $request, ConversationEngine $engine, OutboundMessenger $messenger): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'string', 'max:20'],
            'text' => ['required', 'string', 'max:2000'],
            'id' => ['nullable', 'string', 'max:120'],
        ]);
        if (! empty($data['id']) && ChannelMessage::query()->where('provider_message_id', $data['id'])->exists()) {
            return response()->json(['status' => 'duplicate']); // provider retried the callback
        }
        ChannelMessage::query()->create([
            'channel' => 'sms', 'direction' => 'in', 'phone_hash' => PhoneHasher::hash($data['from']),
            'phone' => PhoneHasher::normalize($data['from']), 'body' => $data['text'],
            'provider_message_id' => $data['id'] ?? null, 'status' => 'received',
        ]);
        $result = $engine->handle(CaseChannel::Sms, $data['from'], $data['text']);
        $messenger->queue('sms', $data['from'], $result['reply']);

        return response()->json(['status' => 'ok']);
    }
}
