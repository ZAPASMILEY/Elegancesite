<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.admin')]
class ProductManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $sku = '';

    public ?int $category_id = null;

    public string $description = '';

    public string $price_sale = '';

    public string $price_rent = '';

    public string $deposit_amount = '100000';

    public bool $is_available_sale = true;

    public bool $is_available_rent = true;

    public bool $is_featured = false;

    public bool $is_active = true;

    public string $color = '';

    public string $sizesInput = '36, 38, 40, 42';

    /** @var array<string, array<int, string>> */
    public array $filterAttributes = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $photoUploads = [];

    /** @var array<int, array<string, mixed>> */
    public array $existingMedia = [];

    public string $search = '';

    public ?int $filterCategoryId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->category_id = Category::query()->orderBy('sort_order')->value('id');
    }

    public function updated(string $property, mixed $value = null): void
    {
        if ($property === 'category_id') {
            $this->filterAttributes = [];
            $this->initializeFilterAttributesForCategory();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterCategoryId(): void
    {
        $this->resetPage();
    }

    public function updatedName(string $value): void
    {
        if (is_null($this->editingId) && blank($this->slug)) {
            $this->slug = Str::slug($value);
        }
    }

    public function createProduct(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function editProduct(int $productId): void
    {
        $product = Product::with('media')->findOrFail($productId);
        $attrs = is_array($product->attributes) ? $product->attributes : [];

        $this->editingId = $product->id;
        $this->name = (string) $product->name;
        $this->slug = (string) $product->slug;
        $this->sku = (string) ($product->sku ?? '');
        $this->category_id = $product->category_id ? (int) $product->category_id : null;
        $this->description = (string) ($product->description ?? '');
        $this->price_sale = ! is_null($product->price_sale) ? (string) $product->price_sale : '';
        $this->price_rent = ! is_null($product->price_rent) ? (string) $product->price_rent : '';
        $this->deposit_amount = ! is_null($product->deposit_amount) ? (string) $product->deposit_amount : '0';
        $this->is_available_sale = (bool) $product->is_available_sale;
        $this->is_available_rent = (bool) $product->is_available_rent;
        $this->is_featured = (bool) $product->is_featured;
        $this->is_active = (bool) $product->is_active;
        $this->color = (string) ($attrs['couleur'] ?? '');
        $this->sizesInput = isset($attrs['tailles']) && is_array($attrs['tailles'])
            ? implode(', ', $attrs['tailles'])
            : '';
        $this->filterAttributes = [];
        foreach ($attrs as $key => $value) {
            if (in_array($key, ['couleur', 'tailles'], true)) {
                continue;
            }

            $values = is_array($value) ? $value : (is_scalar($value) ? [(string) $value] : []);
            $this->filterAttributes[$key] = array_values(array_filter($values, 'is_string'));
        }
        $this->initializeFilterAttributesForCategory();

        $this->photoUploads = [];
        $this->loadExistingMedia($product->id);
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    public function save(): void
    {
        $isCreating = is_null($this->editingId);
        $existingCount = $isCreating ? 0 : ProductMedia::where('product_id', $this->editingId)->count();

        $rules = [
            'name' => ['required', 'string', 'max:180'],
            'slug' => [
                'nullable',
                'string',
                'max:200',
                'unique:products,slug,'.($this->editingId ?? 'NULL').',id',
            ],
            'sku' => [
                'nullable',
                'string',
                'max:80',
                'unique:products,sku,'.($this->editingId ?? 'NULL').',id',
            ],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'price_sale' => ['nullable', 'numeric', 'min:0'],
            'price_rent' => ['nullable', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'is_available_sale' => ['boolean'],
            'is_available_rent' => ['boolean'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'color' => ['nullable', 'string', 'max:80'],
            'sizesInput' => ['nullable', 'string', 'max:255'],
            'filterAttributes' => ['nullable', 'array'],
            'filterAttributes.*' => ['array'],
            'filterAttributes.*.*' => ['string'],
            'photoUploads' => $isCreating
                ? ['required', 'array', 'min:1']
                : ['nullable', 'array'],
            'photoUploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        $messages = [
            'name.required' => 'Le nom de l’article est obligatoire.',
            'category_id.required' => 'Sélectionnez une catégorie.',
            'photoUploads.required' => 'Ajoutez au moins une photo avant d’enregistrer l’article.',
            'photoUploads.min' => 'Ajoutez au moins une photo avant d’enregistrer l’article.',
            'photoUploads.*.image' => 'Chaque fichier doit être une image valide.',
            'photoUploads.*.mimes' => 'Formats acceptés : JPG, JPEG, PNG ou WEBP.',
            'photoUploads.*.max' => 'Chaque photo ne doit pas dépasser 5 Mo.',
        ];

        $this->validate($rules, $messages);

        if (! $isCreating && $existingCount === 0 && count($this->photoUploads) === 0) {
            $this->addError('photoUploads', 'Un article doit conserver au moins une photo.');

            return;
        }

        $sizes = collect(explode(',', $this->sizesInput))
            ->map(fn (string $s) => trim($s))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $attributes = [];
        if ($this->editingId !== null) {
            $existingAttributes = Product::findOrFail($this->editingId)->attributes;
            $attributes = is_array($existingAttributes) ? $existingAttributes : [];
        }

        unset($attributes['tailles'], $attributes['couleur']);

        if ($sizes !== []) {
            $attributes['tailles'] = $sizes;
        }
        if (filled($this->color)) {
            $attributes['couleur'] = trim($this->color);
        }

        $category = Category::findOrFail($this->category_id);
        $filterSchema = $category->availableFilterSchema();
        foreach ($filterSchema as $key => $options) {
            if (in_array($key, ['couleur', 'tailles'], true)) {
                continue;
            }

            $selectedValues = $this->filterAttributes[$key] ?? [];
            $invalidValues = array_diff($selectedValues, $options);
            if ($invalidValues !== []) {
                $this->addError('filterAttributes.'.$key, 'Une ou plusieurs valeurs de filtre sont invalides.');

                return;
            }

            $selectedValues = array_values(array_unique($selectedValues));
            if ($selectedValues !== []) {
                $attributes[$key] = $selectedValues;
            } else {
                unset($attributes[$key]);
            }
        }

        $finalSlug = filled($this->slug) ? Str::slug($this->slug) : Str::slug($this->name);
        $mediaColumn = $this->resolveMediaPathColumn();

        DB::transaction(function () use ($finalSlug, $attributes, $mediaColumn): void {
            $product = Product::updateOrCreate(
                ['id' => $this->editingId],
                [
                    'category_id' => $this->category_id,
                    'name' => trim($this->name),
                    'slug' => $finalSlug,
                    'sku' => filled($this->sku) ? trim($this->sku) : null,
                    'description' => filled($this->description) ? trim($this->description) : null,
                    'price_sale' => $this->price_sale !== '' ? (float) $this->price_sale : null,
                    'price_rent' => $this->price_rent !== '' ? (float) $this->price_rent : null,
                    'deposit_amount' => $this->deposit_amount !== '' ? (float) $this->deposit_amount : 0,
                    'is_available_sale' => $this->is_available_sale,
                    'is_available_rent' => $this->is_available_rent,
                    'is_featured' => $this->is_featured,
                    'is_active' => $this->is_active,
                    'attributes' => $attributes !== [] ? $attributes : null,
                ]
            );

            if (! empty($this->photoUploads)) {
                $hasPrimary = ProductMedia::where('product_id', $product->id)
                    ->where('is_primary', true)
                    ->exists();

                $nextSort = (int) ProductMedia::where('product_id', $product->id)->max('sort_order');

                foreach ($this->photoUploads as $index => $file) {
                    $storedPath = $file->store('products', 'public');
                    $nextSort++;

                    $values = [
                        'is_primary' => ! $hasPrimary && $index === 0,
                        'sort_order' => $nextSort,
                    ];

                    if (Schema::hasColumn('product_media', 'type')) {
                        $values['type'] = 'image';
                    }

                    ProductMedia::create([
                        'product_id' => $product->id,
                        $mediaColumn => $storedPath,
                        ...$values,
                    ]);
                }
            }

            $this->editingId = $product->id;
            $this->loadExistingMedia($product->id);
        });

        $this->photoUploads = [];
        session()->flash(
            'status',
            $isCreating ? 'Article créé avec sa photo.' : 'Article mis à jour.'
        );
    }

    public function setPrimaryMedia(int $mediaId): void
    {
        $media = ProductMedia::findOrFail($mediaId);

        DB::transaction(function () use ($media): void {
            ProductMedia::where('product_id', $media->product_id)->update(['is_primary' => false]);
            $media->update(['is_primary' => true]);
        });

        $this->loadExistingMedia((int) $media->product_id);
        session()->flash('status', 'Photo principale mise à jour.');
    }

    public function deleteMedia(int $mediaId): void
    {
        $media = ProductMedia::findOrFail($mediaId);
        $totalForProduct = ProductMedia::where('product_id', $media->product_id)->count();

        if ($totalForProduct <= 1) {
            $this->addError(
                'photoUploads',
                'Impossible de supprimer la dernière photo : ajoutez-en une nouvelle avant de retirer celle-ci.'
            );

            return;
        }

        $mediaColumn = $this->resolveMediaPathColumn();
        $filePath = $media->{$mediaColumn} ?? null;
        $wasPrimary = (bool) $media->is_primary;
        $productId = (int) $media->product_id;

        DB::transaction(function () use ($media, $filePath, $wasPrimary, $productId): void {
            $media->delete();

            if (filled($filePath) && ! str_starts_with((string) $filePath, 'http')) {
                Storage::disk('public')->delete(ltrim((string) $filePath, '/'));
            }

            if ($wasPrimary) {
                $next = ProductMedia::where('product_id', $productId)
                    ->orderBy('sort_order')
                    ->first();
                $next?->update(['is_primary' => true]);
            }
        });

        $this->loadExistingMedia($productId);
        session()->flash('status', 'Photo supprimée.');
    }

    public function deleteProduct(int $productId): void
    {
        $product = Product::with('media')->findOrFail($productId);
        $mediaColumn = $this->resolveMediaPathColumn();

        DB::transaction(function () use ($product, $mediaColumn): void {
            foreach ($product->media as $media) {
                $filePath = $media->{$mediaColumn} ?? null;
                if (filled($filePath) && ! str_starts_with((string) $filePath, 'http')) {
                    Storage::disk('public')->delete(ltrim((string) $filePath, '/'));
                }
            }

            $product->media()->delete();
            $product->delete();
        });

        if ($this->editingId === $productId) {
            $this->resetForm();
            $this->showForm = false;
        }

        session()->flash('status', 'Article supprimé.');
    }

    public function toggleActive(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $product->update(['is_active' => ! $product->is_active]);

        session()->flash('status', 'Statut du produit mis à jour.');
    }

    public function toggleFeatured(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $product->update(['is_featured' => ! $product->is_featured]);

        session()->flash('status', 'Mise en avant du produit mise à jour.');
    }

    private function loadExistingMedia(int $productId): void
    {
        $mediaColumn = $this->resolveMediaPathColumn();

        $this->existingMedia = ProductMedia::where('product_id', $productId)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->get()
            ->map(function (ProductMedia $item) use ($mediaColumn): array {
                $rawPath = (string) ($item->{$mediaColumn} ?? '');
                $clean = ltrim($rawPath, '/');
                $url = Str::startsWith($clean, ['http://', 'https://'])
                    ? $clean
                    : (str_starts_with($clean, 'storage/') ? asset($clean) : asset('storage/'.$clean));

                return [
                    'id' => $item->id,
                    'url' => $url,
                    'is_primary' => (bool) $item->is_primary,
                ];
            })
            ->all();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->slug = '';
        $this->sku = '';
        $this->category_id = Category::query()->orderBy('sort_order')->value('id');
        $this->description = '';
        $this->price_sale = '';
        $this->price_rent = '';
        $this->deposit_amount = '100000';
        $this->is_available_sale = true;
        $this->is_available_rent = true;
        $this->is_featured = false;
        $this->is_active = true;
        $this->color = '';
        $this->sizesInput = '36, 38, 40, 42';
        $this->filterAttributes = [];
        $this->initializeFilterAttributesForCategory();
        $this->photoUploads = [];
        $this->existingMedia = [];
        $this->resetErrorBag();
    }

    private function initializeFilterAttributesForCategory(): void
    {
        if ($this->category_id === null) {
            return;
        }

        $filterSchema = Category::find($this->category_id)?->availableFilterSchema() ?? [];
        foreach (array_keys($filterSchema) as $key) {
            if (in_array($key, ['couleur', 'tailles'], true)) {
                continue;
            }

            if (! is_array($this->filterAttributes[$key] ?? null)) {
                $this->filterAttributes[$key] = [];
            }
        }
    }

    private function resolveMediaPathColumn(): string
    {
        foreach (['path', 'file_path', 'image_path', 'url', 'filename', 'src'] as $column) {
            if (Schema::hasColumn('product_media', $column)) {
                return $column;
            }
        }

        throw new RuntimeException('Aucune colonne média reconnue dans product_media.');
    }

    public function render()
    {
        $mediaColumn = $this->resolveMediaPathColumn();
        $formCategory = $this->category_id !== null
            ? Category::find($this->category_id)
            : null;

        $products = Product::query()
            ->with(['category', 'media'])
            ->when(filled($this->search), function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term);
                });
            })
            ->when(! is_null($this->filterCategoryId), function ($query): void {
                $query->where('category_id', $this->filterCategoryId);
            })
            ->orderByDesc('created_at')
            ->paginate(12);

        return view('livewire.admin.product-manager', [
            'products' => $products,
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'formCategory' => $formCategory,
            'formFilterSchema' => $formCategory?->availableFilterSchema() ?? [],
            'mediaColumn' => $mediaColumn,
            'currency' => (string) Setting::get('currency', 'FCFA'),
        ]);
    }
}
