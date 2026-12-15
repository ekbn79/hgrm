<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Auth\TwoFactor;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    private function withTwoFactor(): array
    {
        $secret = TwoFactor::generateSecret();
        [$plain, $hashes] = TwoFactor::recoveryCodes();
        $user = $this->user('operator', ['email' => 'tf@example.org']);
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $hashes, 'two_factor_confirmed_at' => now()])->save();

        return [$user, $secret, $plain];
    }

    public function test_totp_matches_rfc_6238_vector(): void
    {
        // RFC 6238 appendix B, SHA-1 secret "12345678901234567890", T = 59 s -> 94287082 (last 6 digits)
        $this->assertSame('287082', TwoFactor::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
    }

    public function test_user_turns_on_two_factor_and_gets_recovery_codes(): void
    {
        $user = $this->user('operator');
        $this->actingAs($user)->get('/security')->assertOk()->assertSee('Turn on');
        $secret = session('two_factor_setup');
        $this->actingAs($user)->post('/security/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($user)->post('/security/two-factor', ['code' => TwoFactor::code($secret, intdiv(time(), 30))])->assertRedirect('/security');
        $this->assertTrue($user->refresh()->hasTwoFactor());
        $this->assertCount(8, $user->two_factor_recovery_codes);
    }

    public function test_web_sign_in_asks_for_code_and_blocks_replay(): void
    {
        [$user, $secret] = $this->withTwoFactor();
        $this->post('/login', ['email' => 'tf@example.org', 'password' => 'Secret#Pass2026'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $code = TwoFactor::code($secret, intdiv(time(), 30));
        $this->post('/two-factor', ['code' => $code])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        // The same code cannot be used again
        $this->post('/logout');
        $this->post('/login', ['email' => 'tf@example.org', 'password' => 'Secret#Pass2026']);
        $this->post('/two-factor', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_once(): void
    {
        [$user, , $plain] = $this->withTwoFactor();
        $this->post('/login', ['email' => 'tf@example.org', 'password' => 'Secret#Pass2026']);
        $this->post('/two-factor', ['code' => $plain[0]])->assertRedirect('/');
        $this->assertCount(7, $user->refresh()->two_factor_recovery_codes);
        $this->post('/logout');
        $this->post('/login', ['email' => 'tf@example.org', 'password' => 'Secret#Pass2026']);
        $this->post('/two-factor', ['code' => $plain[0]])->assertSessionHasErrors('code');
    }

    public function test_wrong_codes_lock_the_account(): void
    {
        [$user] = $this->withTwoFactor();
        $this->post('/login', ['email' => 'tf@example.org', 'password' => 'Secret#Pass2026']);
        foreach (range(1, 4) as $i) {
            $this->post('/two-factor', ['code' => '000000']);
        }
        $this->assertTrue($user->refresh()->isLocked());
    }

    public function test_mobile_login_requires_code_when_enabled(): void
    {
        [, $secret] = $this->withTwoFactor();
        $body = ['email' => 'tf@example.org', 'password' => 'Secret#Pass2026', 'device_name' => 'phone'];
        $this->postJson('/api/v1/auth/login', $body)->assertStatus(422)->assertJson(['two_factor_required' => true]);
        $this->postJson('/api/v1/auth/login', $body + ['code' => TwoFactor::code($secret, intdiv(time(), 30))])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_required_setting_sends_users_to_setup(): void
    {
        Setting::put('auth.two_factor_required', true);
        $user = $this->user('operator');
        $this->actingAs($user)->get('/cases')->assertRedirect(route('security'));
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Secret#Pass2026', 'device_name' => 'p'])
            ->assertStatus(403)->assertJson(['code' => 'two_factor_setup_required']);
    }

    public function test_admin_can_reset_a_users_two_factor(): void
    {
        [$user] = $this->withTwoFactor();
        $this->actingAs($this->user('admin'))->post("/admin/users/{$user->id}/reset-two-factor")->assertRedirect();
        $this->assertFalse(User::query()->find($user->id)->hasTwoFactor());
    }
}
