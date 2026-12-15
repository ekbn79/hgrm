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
use Illuminate\Http\Response;

/** WhatsApp Business Cloud API webhook: verification handshake + signed message callbacks. */
class WhatsAppController extends Controller
{
    public function verify(Request $request): Response
    {
        if ($request->query('hub_mode') === 'subscribe'
            && hash_equals((string) config('services.whatsapp.verify_token'), (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200);
        }

        return response('Forbidden', 403);
    }

    public function receive(Request $request, ConversationEngine $engine, OutboundMessenger $messenger): JsonResponse
    {
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), (string) config('services.whatsapp.app_secret'));
        if (! hash_equals($expected, (string) $request->header('X-Hub-Signature-256'))) {
            return response()->json(['error' => 'invalid signature'], 401);
        }

        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['messages'] ?? [] as $message) {
                    $this->handleMessage($message, $engine, $messenger);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    private function handleMessage(array $message, ConversationEngine $engine, OutboundMessenger $messenger): void
    {
        $from = (string) ($message['from'] ?? '');
        $id = (string) ($message['id'] ?? '');
        $text = match ($message['type'] ?? '') {
            'text' => $message['text']['body'] ?? '',
            'interactive' => $message['interactive']['button_reply']['id'] ?? $message['interactive']['list_reply']['id'] ?? '',
            'button' => $message['button']['payload'] ?? $message['button']['text'] ?? '',
            default => '',
        };
        if ($from === '' || $text === '' || ($id && ChannelMessage::query()->where('provider_message_id', $id)->exists())) {
            return;
        }
        ChannelMessage::query()->create([
            'channel' => 'whatsapp', 'direction' => 'in', 'phone_hash' => PhoneHasher::hash($from),
            'phone' => PhoneHasher::normalize($from), 'body' => mb_substr($text, 0, 4000),
            'provider_message_id' => $id ?: null, 'status' => 'received',
        ]);
        $result = $engine->handle(CaseChannel::WhatsApp, $from, $text);
        $messenger->queue('whatsapp', $from, $result['reply'], null, $result['buttons']);
    }
}
