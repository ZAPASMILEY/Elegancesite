<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('Layouts.Admin')]
class CategoryManager extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    public string $filter_schema_json = '';

    public string $search = '';

    public string $feedbackMessage = '';

    public string $feedbackType = 'success';

    protected function rules(): array
    {
        $slugRule = 'required|string|max:120|unique:categories,slug';
        if ($this->editingId) {
            $slugRule .= ','.$this->editingId;
        }

        return [
            'name' => 'required|string|max:120',
            'slug' => $slugRule,
            'sort_order' => 'required|integer|min:0|max:9999',
            'is_active' => 'boolean',
            'filter_schema_json' => 'nullable|string',
        ];
    }

    public function updatedName(string $value): void
    {
        if (! $this->editingId && blank($this->slug)) {
            $this->slug = Str::slug($value);
        }
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->sort_order = (int) ($category->sort_order ?? 0);
        $this->is_active = (bool) $category->is_active;
        $this->filter_schema_json = ! empty($category->filter_schema)
            ? json_encode($category->filter_schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            : '';

        $this->resetValidation();
        $this->feedbackMessage = '';
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->slug = '';
        $this->sort_order = (int) (Category::max('sort_order') ?? 0) + 1;
        $this->is_active = true;
        $this->filter_schema_json = '';
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug ?: $this->name);
        $this->validate();

        $schema = null;
        if (filled($this->filter_schema_json)) {
            $decoded = json_decode($this->filter_schema_json, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                $this->addError('filter_schema_json', 'JSON invalide. Exemple : {"couleur":["Ivoire","Blanc"],"taille":["36","38"]}');

                return;
            }
            $schema = $decoded;
        }

        $payload = [
            'name' => trim($this->name),
            'slug' => $this->slug,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'filter_schema' => $schema,
        ];

        if ($this->editingId) {
            Category::whereKey($this->editingId)->update($payload);
            $this->feedbackMessage = 'Catégorie mise à jour.';
        } else {
            Category::create($payload);
            $this->feedbackMessage = 'Catégorie ajoutée.';
        }

        $this->feedbackType = 'success';
        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $category = Category::findOrFail($id);
        $category->update(['is_active' => ! $category->is_active]);

        $this->feedbackType = 'success';
        $this->feedbackMessage = 'Statut de la catégorie mis à jour.';
    }

    public function delete(int $id): void
    {
        $category = Category::withCount('products')->findOrFail($id);

        if ($category->products_count > 0) {
            $this->feedbackType = 'error';
            $this->feedbackMessage = "Impossible de supprimer cette catégorie : {$category->products_count} produit(s) y sont rattachés.";

            return;
        }

        $category->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->feedbackType = 'success';
        $this->feedbackMessage = 'Catégorie supprimée.';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $categories = Category::query()
            ->withCount('products')
            ->when(filled($this->search), function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.admin.category-manager', [
            'categories' => $categories,
        ]);
    }
}
