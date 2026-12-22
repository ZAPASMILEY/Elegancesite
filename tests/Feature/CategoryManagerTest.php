<?php

namespace Tests\Feature;

use App\Livewire\Admin\CategoryManager;
use App\Livewire\CatalogBrowser;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_define_category_criteria_and_sort_products_by_the_configured_order(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(CategoryManager::class)
            ->set('name', 'Robes personnalisées')
            ->set('criteria', [
                ['key' => '', 'label' => 'Coupe personnalisée', 'options' => 'Trapèze, Sirène'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::query()->where('slug', 'robes-personnalisees')->firstOrFail();

        $this->assertSame(['Trapèze', 'Sirène'], $category->filter_schema['coupe_personnalisee']);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Robe B',
            'slug' => 'robe-b',
            'attributes' => ['coupe_personnalisee' => ['Sirène']],
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Robe A',
            'slug' => 'robe-a',
            'attributes' => ['coupe_personnalisee' => ['Trapèze']],
        ]);

        Livewire::test(CatalogBrowser::class, ['slug' => $category->slug])
            ->assertSee('Ordre : Coupe personnalisée')
            ->assertSee('Coupe personnalisée')
            ->set('sort', 'criteria:coupe_personnalisee')
            ->assertSeeInOrder(['Robe A', 'Robe B']);
    }

    public function test_category_criteria_cannot_be_saved_without_values(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(CategoryManager::class)
            ->set('name', 'Robes personnalisées')
            ->set('criteria', [
                ['key' => '', 'label' => 'Silhouette', 'options' => ' , '],
            ])
            ->call('save')
            ->assertHasErrors('criteria.0.options');

        $this->assertDatabaseMissing('categories', [
            'slug' => 'robes-personnalisees',
        ]);
    }

    public function test_saved_criterion_order_precedes_default_category_values_when_sorting(): void
    {
        $category = Category::create([
            'name' => 'Robes de mariée',
            'slug' => 'robes-de-mariee',
            'filter_schema' => [
                'silhouette' => ['Trapèze', 'Sirène'],
            ],
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Robe B',
            'slug' => 'robe-b',
            'attributes' => ['silhouette' => ['Sirène']],
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Robe A',
            'slug' => 'robe-a',
            'attributes' => ['silhouette' => ['Trapèze']],
        ]);

        Livewire::test(CatalogBrowser::class, ['slug' => $category->slug])
            ->set('sort', 'criteria:silhouette')
            ->assertSeeInOrder(['Robe A', 'Robe B']);
    }

    public function test_admin_can_remove_default_criteria_from_a_category(): void
    {
        $category = Category::create([
            'name' => 'Robes de mariée',
            'slug' => 'robes-de-mariee',
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(CategoryManager::class)
            ->call('edit', $category->id)
            ->set('criteria', [])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([], $category->fresh()->availableFilterSchema());
    }
}
