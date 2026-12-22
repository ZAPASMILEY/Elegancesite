<?php

namespace Tests\Feature;

use App\Livewire\CatalogBrowser;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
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

    public function test_homepage_hides_category_filters_while_category_pages_keep_them(): void
    {
        $category = Category::create([
            'name' => 'Robes de cérémonie',
            'slug' => 'robes-de-ceremonie',
            'is_active' => true,
            'filter_schema' => [
                'silhouette' => ['Sirène'],
            ],
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Robe élégante',
            'slug' => 'robe-elegante',
            'is_active' => true,
        ]);

        Livewire::test(CatalogBrowser::class)
            ->assertSee('Nouveautés')
            ->assertSee('Une robe pour les grands moments')
            ->assertSee('Tendances pour')
            ->assertSee('href="#home-collection-heading-'.$category->id.'"', false)
            ->assertDontSee('Filtres')
            ->assertDontSee('Budget')
            ->assertDontSee('Tout voir')
            ->assertDontSee('Trier par :');

        Livewire::test(CatalogBrowser::class, ['slug' => $category->slug])
            ->assertSee('Filtres')
            ->assertSee('Budget')
            ->assertSee('Silhouette')
            ->assertSee('Trier par :')
            ->assertDontSee('Tout voir');
    }

    public function test_homepage_groups_new_products_by_category_and_search_keeps_results_list(): void
    {
        $weddingCategory = Category::create([
            'name' => 'Robes de mariée',
            'slug' => 'robes-de-mariee',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $eveningCategory = Category::create([
            'name' => 'Robes de soirée',
            'slug' => 'robes-de-soiree',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $hatCategory = Category::create([
            'name' => 'Chapeau',
            'slug' => 'chapeau',
            'is_active' => true,
            'sort_order' => 3,
        ]);
        $weddingGuestCategory = Category::create([
            'name' => 'Invitées Mariage',
            'slug' => 'invitees-mariage',
            'is_active' => true,
            'sort_order' => 4,
        ]);
        $weddingProduct = Product::create([
            'category_id' => $weddingCategory->id,
            'name' => 'Création dentelle',
            'slug' => 'creation-dentelle',
            'is_active' => true,
        ]);
        ProductMedia::create([
            'product_id' => $weddingProduct->id,
            'file_path' => 'products/creation-dentelle.jpg',
            'is_primary' => true,
        ]);
        $eveningProduct = Product::create([
            'category_id' => $eveningCategory->id,
            'name' => 'Création satin',
            'slug' => 'creation-satin',
            'is_active' => true,
        ]);
        ProductMedia::create([
            'product_id' => $eveningProduct->id,
            'file_path' => 'products/creation-satin.jpg',
            'is_primary' => true,
        ]);

        $homepage = Livewire::test(CatalogBrowser::class);

        $homepage
            ->assertSee('Tendances pour')
            ->assertSee('Robes de mariée')
            ->assertSee('Robes de soirée')
            ->assertSee('Chapeau')
            ->assertSee('Invitées Mariage')
            ->assertSee('href="#home-collection-heading-'.$weddingCategory->id.'"', false)
            ->assertSee('href="#home-collection-heading-'.$eveningCategory->id.'"', false)
            ->assertSee('aria-label="Accéder aux catégories"', false)
            ->assertSee('Création dentelle')
            ->assertSee('Création satin')
            ->assertSee('Voir toute la collection')
            ->assertSee('Diaporama des nouveautés')
            ->assertSee('Diapositive précédente')
            ->assertSee('Diapositive suivante')
            ->assertSee('Afficher la photo 1')
            ->assertSee('Afficher la photo 2')
            ->assertSee('products/creation-dentelle.jpg')
            ->assertSee('products/creation-satin.jpg');
        $categoryNav = Str::before(
            Str::after($homepage->html(), '<nav aria-label="Accéder aux catégories"'),
            '</nav>'
        );
        $this->assertStringContainsString(
            'href="'.route('category.show', $hatCategory->slug).'"',
            $categoryNav
        );
        $this->assertStringContainsString(
            'href="'.route('category.show', $weddingGuestCategory->slug).'"',
            $categoryNav
        );
        $this->assertSame(2, substr_count($homepage->html(), 'Voir toute la collection'));

        Livewire::test(CatalogBrowser::class)
            ->set('search', 'Création dentelle')
            ->assertSee('Création dentelle')
            ->assertDontSee('Voir toute la collection')
            ->assertDontSee('Création satin');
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
