<?php

namespace Tests\Feature;

use App\Livewire\CatalogBrowser;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_filter_shows_matching_products_by_dynamic_attribute(): void
    {
        $category = Category::create([
            'name' => 'Robes de cérémonie',
            'slug' => 'robes-de-ceremonie',
            'filter_schema' => [
                'silhouette' => ['Sirène', 'Trapèze'],
            ],
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Sirène',
            'slug' => 'robe-sirene',
            'attributes' => ['silhouette' => 'Sirène'],
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Robe Trapèze',
            'slug' => 'robe-trapeze',
            'attributes' => ['silhouette' => 'Trapèze'],
        ]);

        Livewire::test(CatalogBrowser::class)
            ->set('categorySlug', $category->slug)
            ->assertSet('selectedAttributes.silhouette', [])
            ->set('selectedAttributes.silhouette', ['Sirène'])
            ->assertSee('Silhouette')
            ->assertSee('Robe Sirène')
            ->assertDontSee('Robe Trapèze');
    }

    public function test_wedding_guest_category_renders_filters_without_illustrations(): void
    {
        Category::create([
            'name' => 'Invitées Mariage',
            'slug' => 'invitees-mariage',
        ]);

        Livewire::test(CatalogBrowser::class, ['slug' => 'invitees-mariage'])
            ->assertSee('Invitées de mariage')
            ->assertSee('Comme sur l’image')
            ->assertSee('Expédié sous 48 h')
            ->assertSee('Petite fille d’honneur')
            ->assertSee('Coupe trapèze')
            ->assertSee('Royale')
            ->assertSee('Cathédrale')
            ->assertSee('Col en V')
            ->assertSee('Bretelles spaghetti')
            ->assertDontSee('data-filter-icon');
    }
}
