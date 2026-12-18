<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ProductManager;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_render_the_product_catalogue(): void
    {
        $category = Category::create([
            'name' => 'Robes de mariée',
            'slug' => 'robes-de-mariee',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Céleste',
            'slug' => 'robe-celeste',
            'attributes' => ['couleur' => 'Ivoire'],
        ]);
        ProductMedia::create([
            'product_id' => $product->id,
            'file_path' => 'products/robe-celeste.jpg',
            'is_primary' => true,
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.products'))
            ->assertOk()
            ->assertSee('Catalogue produits')
            ->assertSee('Robe Céleste')
            ->assertSee('storage/products/robe-celeste.jpg');
    }

    public function test_product_form_exposes_wedding_guest_category_attributes(): void
    {
        Category::create([
            'name' => 'Invitées Mariage',
            'slug' => 'invitees-mariage',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ProductManager::class)
            ->call('createProduct')
            ->assertSet('filterAttributes.silhouette', [])
            ->assertSee('Trompette / Sirène')
            ->assertSee('Mousseline stretch')
            ->assertSee('Bretelles spaghetti')
            ->assertSee('Expédié sous 48 h');
    }

    public function test_admin_can_toggle_product_active_status(): void
    {
        $category = Category::create([
            'name' => 'Robes de soirée',
            'slug' => 'robes-de-soiree',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Gala',
            'slug' => 'robe-gala',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ProductManager::class)
            ->call('toggleActive', $product->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_edit_a_product_with_existing_media(): void
    {
        $category = Category::create([
            'name' => 'Robes de cérémonie',
            'slug' => 'robes-de-ceremonie',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Élise',
            'slug' => 'robe-elise',
            'attributes' => [
                'silhouette' => 'Sirène',
                'composition' => 'Soie',
            ],
        ]);
        ProductMedia::create([
            'product_id' => $product->id,
            'file_path' => 'products/robe-elise.jpg',
            'is_primary' => true,
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ProductManager::class)
            ->call('editProduct', $product->id)
            ->assertSet('editingId', $product->id)
            ->assertSet('filterAttributes.silhouette', ['Sirène'])
            ->assertSee('Photos enregistrées')
            ->assertSee('storage/products/robe-elise.jpg')
            ->call('cancelForm')
            ->assertSet('editingId', null);
    }

    public function test_admin_can_save_category_specific_product_filters_without_losing_other_attributes(): void
    {
        $category = Category::create([
            'name' => 'Robes de cérémonie',
            'slug' => 'robes-de-ceremonie',
            'filter_schema' => [
                'silhouette' => ['Sirène', 'Trapèze'],
            ],
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Élise',
            'slug' => 'robe-elise',
            'attributes' => [
                'couleur' => 'Ivoire',
                'tailles' => ['S', 'M'],
                'silhouette' => 'Sirène',
                'composition' => 'Soie',
            ],
        ]);
        ProductMedia::create([
            'product_id' => $product->id,
            'file_path' => 'products/robe-elise.jpg',
            'is_primary' => true,
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ProductManager::class)
            ->call('editProduct', $product->id)
            ->assertSee('Silhouette')
            ->assertSee('Trapèze')
            ->set('filterAttributes.silhouette', ['Trapèze'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['Trapèze'], $product->fresh()->attributes['silhouette']);
        $this->assertSame('Soie', $product->fresh()->attributes['composition']);
    }

    public function test_admin_cannot_save_a_product_filter_value_outside_its_category_schema(): void
    {
        $category = Category::create([
            'name' => 'Robes de cérémonie',
            'slug' => 'robes-de-ceremonie',
            'filter_schema' => [
                'silhouette' => ['Sirène', 'Trapèze'],
            ],
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Élise',
            'slug' => 'robe-elise',
            'attributes' => ['silhouette' => 'Sirène'],
        ]);
        ProductMedia::create([
            'product_id' => $product->id,
            'file_path' => 'products/robe-elise.jpg',
            'is_primary' => true,
        ]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ProductManager::class)
            ->call('editProduct', $product->id)
            ->set('filterAttributes.silhouette', ['Valeur invalide'])
            ->call('save')
            ->assertHasErrors('filterAttributes.silhouette');

        $this->assertSame('Sirène', $product->fresh()->attributes['silhouette']);
    }
}
