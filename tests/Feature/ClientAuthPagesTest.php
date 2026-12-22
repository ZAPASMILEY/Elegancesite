<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_renders_with_public_layout(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Créer un compte')
            ->assertSee('Créer un compte avec Google')
            ->assertSee('href="'.route('google.redirect').'"', false)
            ->assertDontSee('Numéro WhatsApp')
            ->assertDontSee('name="password"', false);
    }

    public function test_registration_does_not_accept_manual_account_creation(): void
    {
        $this->post('/inscription')
            ->assertStatus(405);
    }

    public function test_login_page_renders_with_public_layout(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Adresse e-mail')
            ->assertSee('Continuer avec Google')
            ->assertSee('action="'.route('login.submit').'"', false);
    }
}
