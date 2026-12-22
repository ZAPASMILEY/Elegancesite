<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\Promotion;
use App\Models\Setting;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class CatalogBrowser extends Component
{
    use WithPagination;

    #[Url(as: 'category')]
    public ?string $categorySlug = null;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'min')]
    public ?int $minPrice = null;

    #[Url(as: 'max')]
    public ?int $maxPrice = null;

    #[Url(as: 'sort')]
    public string $sort = 'featured'; // featured | price_asc | price_desc | newest

    /** @var array<int, string> */
    #[Url(as: 'sizes')]
    public array $selectedSizes = [];

    /** @var array<int, string> */
    #[Url(as: 'colors')]
    public array $selectedColors = [];

    /** @var array<int, string> */
    #[Url(as: 'modes')]
    public array $modes = []; // sale, rent

    /** @var array<string, array<int, string>> */
    public array $selectedAttributes = [];

    public function mount(?string $slug = null): void
    {
        if ($slug) {
            $this->categorySlug = $slug;
        }

        if (request()->filled('q') && $this->search === '') {
            $this->search = (string) request('q');
        }
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['categorySlug', 'search', 'minPrice', 'maxPrice', 'sort', 'selectedSizes', 'selectedColors', 'modes'], true)
            || str_starts_with($property, 'selectedAttributes.')) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->minPrice = null;
        $this->maxPrice = null;
        $this->selectedSizes = [];
        $this->selectedColors = [];
        $this->modes = [];
        $this->selectedAttributes = [];
        $this->search = '';
        $this->sort = 'featured';
        $this->resetPage();
    }

    public function toggleSize(string $size): void
    {
        $this->selectedSizes = in_array($size, $this->selectedSizes, true)
            ? array_values(array_diff($this->selectedSizes, [$size]))
            : [...$this->selectedSizes, $size];
        $this->resetPage();
    }

    public function toggleColor(string $color): void
    {
        $this->selectedColors = in_array($color, $this->selectedColors, true)
            ? array_values(array_diff($this->selectedColors, [$color]))
            : [...$this->selectedColors, $color];
        $this->resetPage();
    }

    public function render()
    {
        $activeCategory = null;
        if ($this->categorySlug) {
            $activeCategory = Category::query()
                ->where('is_active', true)
                ->where('slug', $this->categorySlug)
                ->firstOrFail();
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        $categorySlug = $activeCategory?->slug ?? '';

        $filterSchema = [];
        $categoryCriteria = $activeCategory?->availableFilterSchema() ?? [];
        $schemaCategories = $activeCategory ? collect([$activeCategory]) : $categories;
        foreach ($schemaCategories as $category) {
            foreach ($category->availableFilterSchema() as $key => $options) {
                $filterSchema[$key] = array_values(array_unique([
                    ...($filterSchema[$key] ?? []),
                    ...$options,
                ]));
            }
        }

        $facetProducts = Product::query()
            ->where('is_active', true)
            ->when($activeCategory, fn ($q) => $q->where('category_id', $activeCategory->id))
            ->get(['attributes']);

        $availableSizes = collect($filterSchema['tailles'] ?? []);
        $availableColors = collect($filterSchema['couleur'] ?? []);
        foreach ($facetProducts as $p) {
            $attrs = is_array($p->attributes) ? $p->attributes : [];
            if (! empty($attrs['tailles']) && is_array($attrs['tailles'])) {
                $availableSizes = $availableSizes->merge($attrs['tailles']);
            }
            if (! empty($attrs['couleur'])) {
                $availableColors->push((string) $attrs['couleur']);
            }

            foreach ($attrs as $key => $value) {
                if (! is_string($key) || in_array($key, ['couleur', 'tailles'], true)) {
                    continue;
                }

                $values = is_array($value) ? $value : (is_scalar($value) ? [(string) $value] : []);
                $values = array_values(array_filter($values, 'is_scalar'));
                if ($values !== []) {
                    $filterSchema[$key] = array_values(array_unique([
                        ...($filterSchema[$key] ?? []),
                        ...array_map('strval', $values),
                    ]));
                }
            }
        }

        foreach (array_keys($filterSchema) as $key) {
            if (in_array($key, ['couleur', 'tailles'], true)) {
                continue;
            }

            if (! is_array($this->selectedAttributes[$key] ?? null)) {
                $this->selectedAttributes[$key] = [];
            }
        }

        $query = Product::query()
            ->with(['category.activePromotions', 'media'])
            ->where('is_active', true)
            ->when($activeCategory, fn ($q) => $q->where('category_id', $activeCategory->id))
            ->when(filled($this->search), function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term);
                });
            })
            ->when(! is_null($this->minPrice), function ($q) {
                $q->where(function ($sub) {
                    $sub->where('price_sale', '>=', $this->minPrice)
                        ->orWhere('price_rent', '>=', $this->minPrice);
                });
            })
            ->when(! is_null($this->maxPrice), function ($q) {
                $q->where(function ($sub) {
                    $sub->where('price_sale', '<=', $this->maxPrice)
                        ->orWhere('price_rent', '<=', $this->maxPrice);
                });
            })
            ->when(! empty($this->modes), function ($q) {
                $q->where(function ($sub) {
                    if (in_array('sale', $this->modes, true)) {
                        $sub->orWhere('is_available_sale', true);
                    }
                    if (in_array('rent', $this->modes, true)) {
                        $sub->orWhere('is_available_rent', true);
                    }
                });
            });

        // Filtrage tailles / couleurs (compatible MySQL & SQLite sans dépendre d'une fonction JSON stricte)
        $productsCollection = $query->get();

        if (! empty($this->selectedSizes)) {
            $productsCollection = $productsCollection->filter(function (Product $p) {
                $sizes = $p->attributes['tailles'] ?? [];

                return is_array($sizes) && count(array_intersect($sizes, $this->selectedSizes)) > 0;
            });
        }

        if (! empty($this->selectedColors)) {
            $productsCollection = $productsCollection->filter(function (Product $p) {
                $color = $p->attributes['couleur'] ?? null;

                return is_string($color) && in_array($color, $this->selectedColors, true);
            });
        }

        foreach ($this->selectedAttributes as $key => $selectedValues) {
            if (! is_string($key) || ! is_array($selectedValues)) {
                continue;
            }

            $selectedValues = array_values(array_unique(array_filter(
                $selectedValues,
                static fn (mixed $value): bool => is_string($value) && $value !== ''
            )));

            if ($selectedValues === []) {
                continue;
            }

            $productsCollection = $productsCollection->filter(function (Product $product) use ($key, $selectedValues): bool {
                $attributes = is_array($product->attributes) ? $product->attributes : [];
                $value = $attributes[$key] ?? null;
                $productValues = is_array($value) ? $value : (is_scalar($value) ? [(string) $value] : []);
                $productValues = array_values(array_filter($productValues, 'is_scalar'));

                return array_intersect(array_map('strval', $productValues), $selectedValues) !== [];
            });
        }

        $sortCriteria = array_filter(
            $categoryCriteria,
            static fn (array $options): bool => $options !== []
        );
        $criterionKey = str_starts_with($this->sort, 'criteria:')
            ? substr($this->sort, strlen('criteria:'))
            : null;

        if ($criterionKey !== null && array_key_exists($criterionKey, $sortCriteria)) {
            $productsCollection = $this->sortProductsByCriterion(
                $productsCollection,
                $criterionKey,
                $sortCriteria[$criterionKey]
            );
        } else {
            $productsCollection = match ($this->sort) {
                'price_asc' => $productsCollection->sortBy(fn (Product $p) => $p->price_sale ?? $p->price_rent ?? PHP_INT_MAX),
                'price_desc' => $productsCollection->sortByDesc(fn (Product $p) => $p->price_sale ?? $p->price_rent ?? 0),
                'newest' => $productsCollection->sortByDesc('created_at'),
                default => $productsCollection->sortByDesc('is_featured')->sortByDesc('created_at'),
            };
        }

        $productsCollection = $productsCollection->values();

        $homeCollections = collect();
        $activePromotions = collect();
        /** @var Collection<int, array{product: Product, media: ProductMedia}> $homeHeroSlides */
        $homeHeroSlides = collect();
        if ($activeCategory === null && blank($this->search)) {
            $activePromotions = Promotion::query()
                ->active()
                ->whereIn('distribution_channel', [Promotion::CHANNEL_SITE, Promotion::CHANNEL_BOTH])
                ->with('categories')
                ->orderBy('ends_at')
                ->get();
            $activeCategoryIds = $categories->modelKeys();
            $activeHomeProducts = $productsCollection
                ->sortByDesc('created_at')
                ->filter(fn (Product $product): bool => in_array($product->category_id, $activeCategoryIds, true))
                ->values();
            $homeCollections = $activeHomeProducts
                ->groupBy('category_id')
                ->map(fn ($categoryProducts) => $categoryProducts->take(6)->values());
            $homeHeroSlides = $activeHomeProducts
                ->map(function (Product $product): ?array {
                    $media = $product->media->first(
                        fn (ProductMedia $media): bool => $media->is_primary
                            && $media->type === 'image'
                            && filled($media->file_path)
                    ) ?? $product->media->first(
                        fn (ProductMedia $media): bool => $media->type === 'image'
                            && filled($media->file_path)
                    );

                    return $media ? ['product' => $product, 'media' => $media] : null;
                })
                ->filter()
                ->take(4)
                ->values();
        }

        // Pagination manuelle propre sur la collection filtrée
        $perPage = 16;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $paginated = new LengthAwarePaginator(
            $productsCollection->forPage($currentPage, $perPage)->values(),
            $productsCollection->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.catalog-browser', [
            'activeCategory' => $activeCategory,
            'categories' => $categories,
            'products' => $paginated,
            'attributeFilters' => array_filter(
                $filterSchema,
                static fn (array $options, string $key): bool => ! in_array($key, ['couleur', 'tailles'], true),
                ARRAY_FILTER_USE_BOTH
            ),
            'homeCollections' => $homeCollections,
            'homeHeroSlides' => $homeHeroSlides,
            'activePromotions' => $activePromotions,
            'sortCriteria' => $sortCriteria,
            'availableSizes' => $categorySlug === 'invitees-mariage'
                ? $availableSizes->filter()->unique()->values()
                : $availableSizes->filter()->unique()->sort()->values(),
            'availableColors' => $categorySlug === 'invitees-mariage'
                ? $availableColors->filter()->unique()->values()
                : $availableColors->filter()->unique()->sort()->values(),
            'colorSwatches' => config('catalog_filters.color_swatches', []),
            'quickFilters' => config('catalog_filters.quick_filters.'.$categorySlug, []),
            'catalogHeading' => config(
                'catalog_filters.category_headings.'.$categorySlug,
                $activeCategory?->name ?? 'Nouveautés'
            ),
            'isHomePage' => is_null($activeCategory),
            'isWeddingGuestCategory' => $categorySlug === 'invitees-mariage',
            'currency' => Setting::get('currency', 'FCFA'),
        ]);
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  array<int, string>  $options
     * @return Collection<int, Product>
     */
    private function sortProductsByCriterion(Collection $products, string $key, array $options): Collection
    {
        $optionOrder = array_flip($options);

        return $products->sortBy(function (Product $product) use ($key, $optionOrder): string {
            $attributes = is_array($product->attributes) ? $product->attributes : [];
            $value = $attributes[$key] ?? null;
            $values = is_array($value) ? $value : (is_scalar($value) ? [$value] : []);
            $rank = PHP_INT_MAX;
            $normalizedValues = [];

            foreach ($values as $attributeValue) {
                if (! is_scalar($attributeValue)) {
                    continue;
                }

                $attributeValue = (string) $attributeValue;
                $rank = min($rank, $optionOrder[$attributeValue] ?? PHP_INT_MAX);
                $normalizedValues[] = mb_strtolower($attributeValue);
            }

            return sprintf(
                '%020d|%s|%010d',
                $rank,
                implode('|', $normalizedValues),
                $product->id
            );
        });
    }
}
