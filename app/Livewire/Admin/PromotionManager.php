<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Promotion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.admin')]
class PromotionManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    public ?int $editingId = null;

    public string $title = '';

    public string $discountPercentage = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public string $distributionChannel = Promotion::CHANNEL_BOTH;

    public bool $isActive = true;

    public string $existingPosterUrl = '';

    /** @var array<int, int|string> */
    public array $categoryIds = [];

    /** @var TemporaryUploadedFile|null */
    public $poster = null;

    public bool $showForm = false;

    public function boot(): void
    {
        abort_unless(auth()->check() && auth()->user()->is_admin, 403);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $promotionId): void
    {
        $promotion = Promotion::query()->with('categories')->findOrFail($promotionId);

        $this->editingId = $promotion->id;
        $this->title = $promotion->title;
        $this->discountPercentage = (string) $promotion->discount_percentage;
        $this->startsAt = $promotion->starts_at->format('Y-m-d\TH:i');
        $this->endsAt = $promotion->ends_at->format('Y-m-d\TH:i');
        $this->distributionChannel = $promotion->distribution_channel;
        $this->isActive = $promotion->is_active;
        $this->existingPosterUrl = asset('storage/'.ltrim($promotion->poster_path, '/'));
        $this->categoryIds = $promotion->categories->modelKeys();
        $this->poster = null;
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
        $isCreating = $this->editingId === null;

        $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'discountPercentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['required', 'date', 'after:startsAt'],
            'distributionChannel' => ['required', 'in:whatsapp,site,both'],
            'isActive' => ['boolean'],
            'categoryIds' => ['required', 'array', 'min:1'],
            'categoryIds.*' => ['required', 'integer', 'distinct', 'exists:categories,id'],
            'poster' => [$this->editingId === null ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'title.required' => 'Le nom de la promotion est obligatoire.',
            'discountPercentage.required' => 'Indiquez le pourcentage de réduction.',
            'discountPercentage.gt' => 'La réduction doit être supérieure à 0 %.',
            'discountPercentage.lte' => 'La réduction ne peut pas dépasser 100 %.',
            'startsAt.required' => 'Indiquez la date de début.',
            'endsAt.required' => 'Indiquez la date de fin.',
            'endsAt.after' => 'La date de fin doit être postérieure à la date de début.',
            'categoryIds.required' => 'Sélectionnez au moins une catégorie.',
            'categoryIds.min' => 'Sélectionnez au moins une catégorie.',
            'categoryIds.*.exists' => 'Une catégorie sélectionnée n’existe plus.',
            'poster.required' => 'Ajoutez l’affiche de la promotion.',
            'poster.image' => 'L’affiche doit être une image valide.',
            'poster.mimes' => 'Formats acceptés : JPG, JPEG, PNG ou WEBP.',
            'poster.max' => 'L’affiche ne doit pas dépasser 5 Mo.',
        ]);

        $categoryIds = array_map('intval', $this->categoryIds);
        $result = DB::transaction(function () use ($categoryIds): ?array {
            Category::query()
                ->whereIn('id', $categoryIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($this->isActive && $this->hasOverlappingPromotion($categoryIds)) {
                return null;
            }

            $promotion = $this->editingId === null
                ? new Promotion
                : Promotion::query()->lockForUpdate()->findOrFail($this->editingId);
            $oldPosterPath = $promotion->poster_path;
            $posterPath = $oldPosterPath;

            if ($this->poster !== null) {
                $storedPath = $this->poster->store('promotions', 'public');
                if (! is_string($storedPath)) {
                    throw new RuntimeException('Impossible d’enregistrer l’affiche de la promotion.');
                }
                $posterPath = $storedPath;
            }

            $promotion->fill([
                'title' => trim($this->title),
                'discount_percentage' => (float) $this->discountPercentage,
                'poster_path' => $posterPath,
                'starts_at' => Carbon::parse($this->startsAt),
                'ends_at' => Carbon::parse($this->endsAt),
                'distribution_channel' => $this->distributionChannel,
                'is_active' => $this->isActive,
            ]);
            $promotion->save();
            $promotion->categories()->sync($categoryIds);

            return [
                'id' => $promotion->id,
                'oldPosterPath' => $oldPosterPath,
                'posterPath' => $posterPath,
            ];
        });

        if ($result === null) {
            $this->addError('categoryIds', 'Une promotion active existe déjà sur cette période pour au moins une de ces catégories.');

            return;
        }

        if ($result['oldPosterPath'] && $result['oldPosterPath'] !== $result['posterPath']) {
            Storage::disk('public')->delete($result['oldPosterPath']);
        }

        $this->resetForm();
        $this->showForm = false;
        session()->flash('status', $isCreating
            ? 'La promotion a été créée.'
            : 'La promotion a été mise à jour.');
    }

    public function deletePromotion(int $promotionId): void
    {
        $promotion = Promotion::findOrFail($promotionId);
        $posterPath = $promotion->poster_path;
        $promotion->delete();

        if ($posterPath !== '') {
            Storage::disk('public')->delete($posterPath);
        }

        if ($this->editingId === $promotionId) {
            $this->resetForm();
            $this->showForm = false;
        }

        session()->flash('status', 'La promotion a été supprimée.');
    }

    public function render()
    {
        return view('livewire.admin.promotion-manager', [
            'categories' => Category::query()->orderBy('name')->get(),
            'promotions' => Promotion::query()
                ->with('categories')
                ->orderByDesc('starts_at')
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    private function hasOverlappingPromotion(array $categoryIds): bool
    {
        return Promotion::query()
            ->where('is_active', true)
            ->when($this->editingId !== null, function ($query): void {
                $query->where('id', '!=', $this->editingId);
            })
            ->where('starts_at', '<=', Carbon::parse($this->endsAt))
            ->where('ends_at', '>=', Carbon::parse($this->startsAt))
            ->whereHas('categories', function ($query) use ($categoryIds): void {
                $query->whereIn('categories.id', $categoryIds);
            })
            ->exists();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->discountPercentage = '';
        $this->startsAt = now()->format('Y-m-d\TH:i');
        $this->endsAt = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->distributionChannel = Promotion::CHANNEL_BOTH;
        $this->isActive = true;
        $this->existingPosterUrl = '';
        $this->categoryIds = [];
        $this->poster = null;
        $this->resetErrorBag();
    }
}
