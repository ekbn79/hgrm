<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocaleTest extends TestCase
{
    public function test_sign_in_page_and_portal_switch_to_chichewa(): void
    {
        $this->post('/locale', ['locale' => 'ny'])->assertRedirect();
        $this->get('/login')->assertOk()->assertSee('Lowani');

        $user = $this->user('supervisor');
        $this->actingAs($user)->post('/locale', ['locale' => 'ny']);
        $this->assertSame('ny', $user->refresh()->locale);
        foreach (['/dashboard', '/cases', '/cases/create', '/map', '/security'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
        $this->actingAs($user)->get('/cases')->assertSee('Madandaulo');

        $this->actingAs($user)->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }
}
