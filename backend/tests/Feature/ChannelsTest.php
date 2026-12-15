<?php

namespace Tests\Feature;

use App\Models\ChannelMessage;
use App\Models\GrmCase;
use Tests\TestCase;

class ChannelsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.africastalking.webhook_token' => 'tok123', 'services.whatsapp.app_secret' => 'wa-secret', 'services.whatsapp.verify_token' => 'verify-me']);
    }

    private function ussd(string $text): string
    {
        return $this->post('/api/channels/ussd?token=tok123', ['sessionId' => 's1', 'phoneNumber' => '+265999123456', 'serviceCode' => '*123#', 'text' => $text])->assertOk()->getContent();
    }

    public function test_ussd_full_flow_registers_a_case(): void
    {
        $this->assertStringStartsWith('CON', $this->ussd(''));
        $this->assertStringContainsString('programme', $this->ussd('1'));
        $this->assertStringStartsWith('CON', $this->ussd('1*1'));
        $this->assertStringStartsWith('CON', $this->ussd('1*1*Zomba'));
        $this->assertStringStartsWith('CON', $this->ussd('1*1*Zomba*I was not paid in November'));
        $this->assertStringStartsWith('CON', $this->ussd('1*1*Zomba*I was not paid in November*ML777'));
        $end = $this->ussd('1*1*Zomba*I was not paid in November*ML777*1');

        $this->assertStringStartsWith('END', $end);
        $case = GrmCase::query()->with(['district', 'programme', 'caseType'])->first();
        $this->assertStringContainsString($case->reference, $end);
        $this->assertSame('ussd', $case->channel->value);
        $this->assertSame('Zomba', $case->district->name);
        $this->assertSame('SCTP', $case->programme->code);
        $this->assertSame('ML777', $case->beneficiary_ref);

        // Status check from the same phone
        $this->assertStringContainsString($case->reference, $this->ussd("4*{$case->reference}"));
    }

    public function test_ussd_in_chichewa(): void
    {
        $this->assertStringContainsString('Kudandaula', $this->ussd('5'));
    }

    public function test_ussd_rejects_requests_without_token(): void
    {
        $this->post('/api/channels/ussd', ['sessionId' => 's', 'phoneNumber' => '+265999', 'text' => ''])->assertForbidden();
    }

    public function test_single_sms_from_deaf_user_creates_case_and_replies(): void
    {
        $this->post('/api/channels/sms/inbound?token=tok123', ['from' => '+265888000111', 'text' => 'I have not received my cash transfer for two months', 'id' => 'ATXid_1'])->assertOk();

        $case = GrmCase::query()->with('complainant')->first();
        $this->assertSame('sms', $case->channel->value);
        $this->assertTrue($case->complainant->is_deaf);
        // Exactly one reply with the case number (no second acknowledgement SMS)
        $this->assertSame(1, ChannelMessage::query()->where('direction', 'out')->where('body', 'like', "%{$case->reference}%")->count());

        // Provider retry with the same id is ignored
        $this->post('/api/channels/sms/inbound?token=tok123', ['from' => '+265888000111', 'text' => 'I have not received my cash transfer for two months', 'id' => 'ATXid_1'])->assertOk();
        $this->assertSame(1, GrmCase::query()->count());
    }

    public function test_whatsapp_verification_and_signed_conversation(): void
    {
        $this->get('/api/channels/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=42')->assertOk()->assertSee('42');
        $this->get('/api/channels/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=42')->assertForbidden();

        $send = function (string $text, string $id) {
            $body = json_encode(['entry' => [['changes' => [['value' => ['messages' => [['from' => '265991234567', 'id' => $id, 'type' => 'text', 'text' => ['body' => $text]]]]]]]]]);

            return $this->call('POST', '/api/channels/whatsapp/webhook', [], [], [], [
                'CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'wa-secret'),
            ], $body);
        };
        foreach (['hi', '1', '2', 'Balaka', 'Public works wages not paid for 3 weeks', '0', '1'] as $i => $msg) {
            $send($msg, "wamid.{$i}")->assertOk();
        }
        $case = GrmCase::query()->with(['programme', 'district'])->first();
        $this->assertNotNull($case);
        $this->assertSame('whatsapp', $case->channel->value);
        $this->assertSame('CSEPWP', $case->programme->code);
        $this->assertSame('Balaka', $case->district->name);

        // Bad signature is rejected
        $this->call('POST', '/api/channels/whatsapp/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad'], '{}')->assertUnauthorized();
    }
}
