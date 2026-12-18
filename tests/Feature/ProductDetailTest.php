<?php

namespace Tests\Feature;

use App\Livewire\ProductDetail;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_detail_shows_characteristics_and_all_product_photos(): void
    {
        $category = Category::create([
            'name' => 'Robes de mariée',
            'slug' => 'robes-de-mariee',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Céleste',
            'slug' => 'robe-celeste',
            'description' => 'Robe en tulle avec une coupe princesse.',
            'attributes' => [
                'couleur' => 'Ivoire',
                'tailles' => ['S', 'M'],
                'silhouette' => 'Princesse',
                'tissu' => 'Tulle',
            ],
        ]);
        ProductMedia::create([
            'product_id' => $product->id,
            'file_path' => 'products/robe-celeste-face.jpg',
            'is_primary' => true,
        ]);
        ProductMedia::create([
            'product_id' => $product->id,
            'file_path' => 'products/robe-celeste-dos.jpg',
            'sort_order' => 1,
        ]);

        $this->get(route('product.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('Caractéristiques')
            ->assertSee('Silhouette')
            ->assertSee('Princesse')
            ->assertSee('Tailles')
            ->assertSee('S, M')
            ->assertSee('Robe en tulle avec une coupe princesse.')
            ->assertSee('storage/products/robe-celeste-face.jpg')
            ->assertSee('storage/products/robe-celeste-dos.jpg');
    }

    public function test_customer_can_select_another_product_photo(): void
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
        ProductMedia::create([
            'product_id' => $product->id,
            'file_path' => 'products/robe-gala-face.jpg',
            'is_primary' => true,
        ]);
        $alternateImage = ProductMedia::create([
            'product_id' => $product->id,
            'file_path' => 'products/robe-gala-dos.jpg',
            'sort_order' => 1,
        ]);

        Livewire::test(ProductDetail::class, ['slug' => $product->slug])
            ->call('selectMedia', $alternateImage->id)
            ->assertSet('selectedMediaId', $alternateImage->id)
            ->assertSee('product-main-image-'.$alternateImage->id);
    }
}
