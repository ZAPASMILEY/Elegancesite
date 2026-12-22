<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\PromotionManager;
use App\Livewire\CatalogBrowser;
use App\Models\Category;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PromotionManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_promotion_with_a_poster_and_share_it_manually(): void
    {
        $this->freezeTime();
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Robes de mariée',
            'slug' => 'robes-de-mariee',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(PromotionManager::class)
            ->call('create')
            ->set('title', 'Offre de printemps')
            ->set('discountPercentage', '20')
            ->set('startsAt', now()->subDay()->format('Y-m-d\TH:i'))
            ->set('endsAt', now()->addDay()->format('Y-m-d\TH:i'))
            ->set('categoryIds', [$category->id])
            ->set('poster', $this->fakePoster())
            ->call('save')
            ->assertHasNoErrors();

        $promotion = Promotion::query()->firstOrFail();

        $this->assertDatabaseHas('promotions', [
            'id' => $promotion->id,
            'title' => 'Offre de printemps',
            'discount_percentage' => 20,
            'is_active' => true,
        ]);
        $this->assertTrue($promotion->categories()->whereKey($category->id)->exists());
        Storage::disk('public')->assertExists($promotion->poster_path);

        $this->get(route('admin.promotions'))
            ->assertOk()
            ->assertSee('Partager sur WhatsApp')
            ->assertSee('https://wa.me/?text=', false);
    }

    public function test_admin_can_publish_a_promotion_on_the_site_without_a_whatsapp_share_link(): void
    {
        $this->freezeTime();
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Robes de mariée',
            'slug' => 'robes-de-mariee',
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(PromotionManager::class)
            ->call('create')
            ->set('title', 'Offre sur le site')
            ->set('discountPercentage', '15')
            ->set('startsAt', now()->subDay()->format('Y-m-d\TH:i'))
            ->set('endsAt', now()->addDay()->format('Y-m-d\TH:i'))
            ->set('distributionChannel', Promotion::CHANNEL_SITE)
            ->set('categoryIds', [$category->id])
            ->set('poster', $this->fakePoster())
            ->call('save')
            ->assertHasNoErrors()
            ->assertDontSee('Partager sur WhatsApp');

        $promotion = Promotion::query()->firstOrFail();

        $this->assertDatabaseHas('promotions', [
            'id' => $promotion->id,
            'distribution_channel' => Promotion::CHANNEL_SITE,
        ]);

        Livewire::test(CatalogBrowser::class)
            ->assertSee('Offre sur le site')
            ->assertSee('Fermer l’annonce Offre sur le site')
            ->assertSee('promotion-banner-dismissed-', false);
    }

    public function test_whatsapp_only_promotion_shares_a_link_to_its_category(): void
    {
        $category = Category::create([
            'name' => 'Robes de soirée',
            'slug' => 'robes-de-soiree',
        ]);
        $promotion = Promotion::create([
            'title' => 'Offre WhatsApp',
            'discount_percentage' => 10,
            'poster_path' => 'promotions/whatsapp.jpg',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'distribution_channel' => Promotion::CHANNEL_WHATSAPP,
        ]);
        $promotion->categories()->attach($category);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(PromotionManager::class)
            ->assertSee('Partager sur WhatsApp')
            ->assertSee(rawurlencode(route('category.show', $category->slug)), false)
            ->assertDontSee(rawurlencode(route('home').'#promotion-'.$promotion->id), false);
    }

    public function test_admin_cannot_create_overlapping_active_promotions_for_the_same_category(): void
    {
        $this->freezeTime();
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Robes de soirée',
            'slug' => 'robes-de-soiree',
        ]);
        $existingPromotion = Promotion::create([
            'title' => 'Première offre',
            'discount_percentage' => 10,
            'poster_path' => 'promotions/premiere.jpg',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'is_active' => true,
        ]);
        $existingPromotion->categories()->attach($category);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(PromotionManager::class)
            ->call('create')
            ->set('title', 'Deuxième offre')
            ->set('discountPercentage', '15')
            ->set('startsAt', now()->format('Y-m-d\TH:i'))
            ->set('endsAt', now()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('categoryIds', [$category->id])
            ->set('poster', $this->fakePoster())
            ->call('save')
            ->assertHasErrors('categoryIds');

        $this->assertDatabaseCount('promotions', 1);
    }

    public function test_admin_can_schedule_an_overlapping_promotion_for_a_different_category(): void
    {
        $this->freezeTime();
        Storage::fake('public');

        $firstCategory = Category::create([
            'name' => 'Robes de soirée',
            'slug' => 'robes-de-soiree',
        ]);
        $secondCategory = Category::create([
            'name' => 'Accessoires',
            'slug' => 'accessoires',
        ]);
        $existingPromotion = Promotion::create([
            'title' => 'Première offre',
            'discount_percentage' => 10,
            'poster_path' => 'promotions/premiere.jpg',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'is_active' => true,
        ]);
        $existingPromotion->categories()->attach($firstCategory);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(PromotionManager::class)
            ->call('create')
            ->set('title', 'Offre accessoires')
            ->set('discountPercentage', '15')
            ->set('startsAt', now()->format('Y-m-d\TH:i'))
            ->set('endsAt', now()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('categoryIds', [$secondCategory->id])
            ->set('poster', $this->fakePoster())
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('promotions', 2);
        $this->assertDatabaseHas('category_promotion', [
            'promotion_id' => Promotion::query()->where('title', 'Offre accessoires')->value('id'),
            'category_id' => $secondCategory->id,
        ]);
    }

    public function test_inactive_promotion_does_not_block_an_overlapping_active_promotion(): void
    {
        $this->freezeTime();
        Storage::fake('public');

        $category = Category::create([
            'name' => 'Accessoires',
            'slug' => 'accessoires',
        ]);
        $inactivePromotion = Promotion::create([
            'title' => 'Ancienne offre',
            'discount_percentage' => 10,
            'poster_path' => 'promotions/ancienne.jpg',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'is_active' => false,
        ]);
        $inactivePromotion->categories()->attach($category);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(PromotionManager::class)
            ->call('create')
            ->set('title', 'Nouvelle offre')
            ->set('discountPercentage', '15')
            ->set('startsAt', now()->format('Y-m-d\TH:i'))
            ->set('endsAt', now()->addHours(3)->format('Y-m-d\TH:i'))
            ->set('categoryIds', [$category->id])
            ->set('poster', $this->fakePoster())
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('promotions', 2);
    }

    public function test_non_admin_cannot_open_promotion_management(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('admin.promotions'))
            ->assertRedirect(route('admin.login'));
    }

    private function fakePoster(): File
    {
        return UploadedFile::fake()->createWithContent(
            'promotion.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jVpQAAAAASUVORK5CYII=')
        );
    }
}
