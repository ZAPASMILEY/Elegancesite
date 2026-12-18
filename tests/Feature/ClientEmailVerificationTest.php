<?php

namespace Tests\Feature;

use App\Livewire\CartManager;
use App\Livewire\ProductDetail;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class ClientEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_a_confirmation_email_and_redirects_to_notice(): void
    {
        Notification::fake();

        $response = $this->post(route('register.submit'), [
            'name' => 'Awa Traoré',
            'email' => 'awa@example.com',
            'phone' => '70123456',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ]);
        $user = User::where('email', 'awa@example.com')->firstOrFail();

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_signed_confirmation_link_verifies_the_authenticated_user(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect(route('home'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_signed_confirmation_link_with_an_invalid_email_hash_is_forbidden(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->getKey(),
            'hash' => sha1('another@example.com'),
        ]);

        $this->actingAs($user)
            ->get($url)
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_client_login_redirects_to_confirmation_notice(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'unverified@example.com',
            'password' => 'password',
        ]);

        $this->post(route('login.submit'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('verification.notice'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_unverified_client_can_view_the_confirmation_notice(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'unverified@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Renvoyer le lien de confirmation');
    }

    public function test_unverified_client_can_request_another_confirmation_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_client_cannot_submit_a_product_order(): void
    {
        $user = User::factory()->unverified()->create();
        $product = $this->createProduct();

        $this->actingAs($user);

        Livewire::test(ProductDetail::class, ['slug' => $product->slug])
            ->call('submitOrder')
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unverified_client_cannot_checkout_the_cart(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->withSession([
            'cart' => [
                'item' => [
                    'key' => 'item',
                    'product_id' => 1,
                    'name' => 'Robe Élégante',
                    'transaction_type' => 'sale',
                    'quantity' => 1,
                    'unit_price' => 100,
                ],
            ],
        ]);

        Livewire::test(CartManager::class)
            ->call('checkout')
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('orders', 0);
    }

    private function createProduct(): Product
    {
        $category = Category::create([
            'name' => 'Robes de soirée',
            'slug' => 'robes-de-soiree',
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Élégante',
            'slug' => 'robe-elegante',
        ]);
    }
}
