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
            ->assertSee('Créer un compte client');
    }

    public function test_login_page_renders_with_public_layout(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Connexion client');
    }
}
