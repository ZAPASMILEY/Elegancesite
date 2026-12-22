<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_can_create_a_verified_account_and_redirect_to_home(): void
    {
        $this->mockGoogleUser([
            'id' => 'google-user-001',
            'email' => 'client@example.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('home'));

        $user = User::query()->where('email', 'client@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-user-001', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_google_callback_rejects_an_unverified_email(): void
    {
        $this->mockGoogleUser([
            'id' => 'google-user-002',
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_login_links_to_an_existing_account_by_verified_email(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'google_id' => null,
        ]);
        $this->mockGoogleUser([
            'id' => 'google-user-003',
            'email' => 'existing@example.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-user-003', $user->fresh()->google_id);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_google_callback_rejects_a_different_identity_for_a_linked_email(): void
    {
        User::factory()->create([
            'email' => 'linked@example.com',
            'google_id' => 'google-user-original',
        ]);
        $this->mockGoogleUser([
            'id' => 'google-user-other',
            'email' => 'linked@example.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'email' => 'linked@example.com',
            'google_id' => 'google-user-original',
        ]);
    }

    public function test_unverified_email_password_login_is_rejected_until_google_confirms_it(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'unverified@example.com',
            'password' => 'password',
        ]);

        $this->from(route('login'))
            ->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_google_redirect_route_is_public_and_not_nested_under_admin(): void
    {
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->get(route('google.redirect'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');

        $this->assertSame('/auth/google/redirect', parse_url(route('google.redirect'), PHP_URL_PATH));
        $this->assertSame('/auth/google/callback', parse_url(route('google.callback'), PHP_URL_PATH));
    }

    private function mockGoogleUser(array $attributes): void
    {
        $googleUser = GoogleUser::fake($attributes);
        $provider = \Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);
    }
}
