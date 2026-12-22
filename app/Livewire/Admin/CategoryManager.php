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

    /** @var array<int, array{key: string, label: string, options: string}> */
    public array $criteria = [];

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
            'criteria' => ['nullable', 'array', 'max:20'],
            'criteria.*' => ['array:key,label,options'],
            'criteria.*.key' => ['nullable', 'string', 'regex:/^[a-z][a-z0-9_]*$/'],
            'criteria.*.label' => ['required', 'string', 'max:80'],
            'criteria.*.options' => ['required', 'string', 'max:2000'],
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
        $this->criteria = collect($category->availableFilterSchema())
            ->map(fn (array $options, string $key): array => [
                'key' => $key,
                'label' => $category->filterLabelFor($key),
                'options' => implode(', ', $options),
            ])
            ->values()
            ->all();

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
        $this->criteria = [];
        $this->resetValidation();
    }

    public function addCriterion(): void
    {
        $this->criteria[] = ['key' => '', 'label' => '', 'options' => ''];
    }

    public function removeCriterion(int $index): void
    {
        unset($this->criteria[$index]);
        $this->criteria = array_values($this->criteria);
    }

    public function save(): void
    {
        $this->slug = Str::slug($this->slug ?: $this->name);
        $this->validate();

        $schema = [];
        $labels = [];
        foreach ($this->criteria as $index => $criterion) {
            $label = trim($criterion['label']);
            $key = trim((string) ($criterion['key'] ?? ''));
            if ($key === '') {
                $key = Str::slug($label, '_');
                if ($key !== '' && ! preg_match('/^[a-z]/', $key)) {
                    $key = 'critere_'.$key;
                }
            }

            if ($key === '' || ! preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
                $this->addError('criteria.'.$index.'.label', 'Saisissez un nom de critère valide.');

                return;
            }

            if (array_key_exists($key, $schema)) {
                $this->addError('criteria.'.$index.'.label', 'Ce critère est déjà présent.');

                return;
            }

            $options = collect(explode(',', $criterion['options']))
                ->map(fn (string $option): string => trim($option))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($options === []) {
                $this->addError('criteria.'.$index.'.options', 'Indiquez au moins une valeur pour ce critère.');

                return;
            }

            $schema[$key] = $options;
            $labels[$key] = $label;
        }

        $schema['__replace'] = true;
        $schema['__labels'] = $labels;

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
