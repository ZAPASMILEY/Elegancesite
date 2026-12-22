<?php

namespace Tests\Feature;

use App\Livewire\CartManager;
use App\Livewire\CatalogBrowser;
use App\Livewire\ProductDetail;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PromotionPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_promotion_displays_discounted_sale_and_rental_prices(): void
    {
        $this->freezeTime();

        $category = Category::create([
            'name' => 'Robes de cérémonie',
            'slug' => 'robes-de-ceremonie',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Élise',
            'slug' => 'robe-elise',
            'price_sale' => 100000,
            'price_rent' => 50000,
            'is_available_sale' => true,
            'is_available_rent' => true,
        ]);
        $promotion = Promotion::create([
            'title' => 'Offre Élise',
            'discount_percentage' => 20,
            'poster_path' => 'promotions/offre-elise.jpg',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $promotion->categories()->attach($category);

        Livewire::test(CatalogBrowser::class)
            ->assertSee('Offre Élise')
            ->assertSee('Jusqu’au')
            ->assertSee('100 000 FCFA')
            ->assertSee('80 000 FCFA')
            ->assertSee('id="promotion-'.$promotion->id.'"', false);

        Livewire::test(ProductDetail::class, ['slug' => $product->slug])
            ->assertSee('100 000 FCFA')
            ->assertSee('80 000 FCFA')
            ->assertSee('Vente')
            ->assertSee('Location')
            ->assertSee('-20 %')
            ->set('transactionType', 'rent')
            ->assertSee('50 000 FCFA')
            ->assertSee('40 000 FCFA');
    }

    public function test_product_order_saves_the_discounted_rental_price(): void
    {
        $this->freezeTime();

        $category = Category::create([
            'name' => 'Robes de cérémonie',
            'slug' => 'robes-de-ceremonie',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Ambre',
            'slug' => 'robe-ambre',
            'price_sale' => 100000,
            'price_rent' => 50000,
            'is_available_sale' => true,
            'is_available_rent' => true,
        ]);
        $promotion = Promotion::create([
            'title' => 'Offre Ambre',
            'discount_percentage' => 20,
            'poster_path' => 'promotions/offre-ambre.jpg',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $promotion->categories()->attach($category);
        $this->actingAs(User::factory()->create());

        Livewire::test(ProductDetail::class, ['slug' => $product->slug])
            ->set('transactionType', 'rent')
            ->set('customerName', 'Cliente Élise')
            ->set('customerPhone', '5550100')
            ->set('rentalStartDate', now()->addWeek()->toDateString())
            ->set('rentalEndDate', now()->addDays(8)->toDateString())
            ->call('submitOrder')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'transaction_type' => 'rent',
            'unit_price' => 40000,
        ]);
    }

    public function test_expired_promotion_does_not_change_prices_or_appear_on_homepage(): void
    {
        $this->freezeTime();

        $category = Category::create([
            'name' => 'Robes de soirée',
            'slug' => 'robes-de-soiree',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Lune',
            'slug' => 'robe-lune',
            'price_sale' => 100000,
        ]);
        $promotion = Promotion::create([
            'title' => 'Offre terminée',
            'discount_percentage' => 25,
            'poster_path' => 'promotions/offre-terminee.jpg',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subMinute(),
            'is_active' => true,
        ]);
        $promotion->categories()->attach($category);

        Livewire::test(CatalogBrowser::class)
            ->assertDontSee('Offre terminée')
            ->assertSee('100 000 FCFA')
            ->assertDontSee('75 000 FCFA');

        Livewire::test(ProductDetail::class, ['slug' => $product->slug])
            ->assertSee('100 000 FCFA')
            ->assertDontSee('-25 %');
    }

    public function test_whatsapp_only_promotion_is_not_published_on_the_homepage(): void
    {
        $this->freezeTime();

        $category = Category::create([
            'name' => 'Robes de soirée',
            'slug' => 'robes-de-soiree',
        ]);
        $promotion = Promotion::create([
            'title' => 'Offre WhatsApp uniquement',
            'discount_percentage' => 10,
            'poster_path' => 'promotions/whatsapp.jpg',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'is_active' => true,
            'distribution_channel' => Promotion::CHANNEL_WHATSAPP,
        ]);
        $promotion->categories()->attach($category);

        Livewire::test(CatalogBrowser::class)
            ->assertDontSee('Offre WhatsApp uniquement');
    }

    public function test_checkout_recalculates_an_active_discount_and_saves_it_on_the_order_item(): void
    {
        $this->freezeTime();

        $category = Category::create([
            'name' => 'Robes de mariée',
            'slug' => 'robes-de-mariee',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Céleste',
            'slug' => 'robe-celeste',
            'price_sale' => 100000,
        ]);
        $promotion = Promotion::create([
            'title' => 'Offre Céleste',
            'discount_percentage' => 20,
            'poster_path' => 'promotions/offre-celeste.jpg',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $promotion->categories()->attach($category);
        $user = User::factory()->create();

        $this->actingAs($user)->withSession([
            'cart' => [
                'robe-celeste-line' => [
                    'key' => 'robe-celeste-line',
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'transaction_type' => 'sale',
                    'quantity' => 1,
                    'unit_price' => 100000,
                    'deposit_amount' => 0,
                ],
            ],
        ]);

        Livewire::test(CartManager::class)
            ->assertSee('100 000 FCFA')
            ->assertSee('80 000 FCFA')
            ->set('customerPhone', '5550100')
            ->call('checkout')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'product_name' => 'Robe Céleste',
            'transaction_type' => 'sale',
            'unit_price' => 80000,
        ]);

        $this->assertSame(1, OrderItem::query()->where('product_id', $product->id)->count());
    }
}
