<?php

namespace App\Livewire\Admin;

use App\Models\HeroSlide;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class HeroSlidesManager extends Component
{
    use WithFileUploads;

    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $replacingMediaId = null;
    public ?string $title = null;
    public ?string $subtitle = null;
    public ?string $buttonText = 'Découvrir la collection';
    public ?string $buttonUrl = '#collections';
    public int $sortOrder = 0;
    public bool $isActive = true;
    public string $mediaType = 'image';
    public $image = null;
    public ?string $existingImagePath = null;

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    public function edit(int $id): void
    {
        $slide = HeroSlide::findOrFail($id);

        $this->editingId = $slide->id;
        $this->replacingMediaId = null;
        $this->title = $slide->title;
        $this->subtitle = $slide->subtitle;
        $this->buttonText = $slide->button_text;
        $this->buttonUrl = $slide->button_url;
        $this->sortOrder = $slide->sort_order;
        $this->isActive = $slide->is_active;
        $this->mediaType = $slide->media_type ?: 'image';
        $this->existingImagePath = $slide->image_path;
        $this->image = null;
        $this->showForm = true;
        $this->resetValidation();
    }

    public function startReplaceMedia(int $id): void
    {
        $this->edit($id);
        $this->replacingMediaId = $id;
        $this->showForm = true;
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->replacingMediaId = null;
        $this->title = null;
        $this->subtitle = null;
        $this->buttonText = 'Découvrir la collection';
        $this->buttonUrl = '#collections';
        $this->sortOrder = 0;
        $this->isActive = true;
        $this->mediaType = 'image';
        $this->image = null;
        $this->existingImagePath = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            'title' => ['nullable', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'buttonText' => ['nullable', 'string', 'max:80'],
            'buttonUrl' => ['nullable', 'string', 'max:255'],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:999'],
            'isActive' => ['boolean'],
            'image' => [
                $this->editingId ? 'nullable' : 'required',
                'file',
                'mimes:jpg,jpeg,png,webp,mp4,webm,mov',
                'max:25600',
            ],
        ], [
            'image.required' => 'Veuillez sélectionner une image ou une vidéo.',
            'image.mimes' => 'Formats acceptés : JPG, PNG, WEBP, MP4, WEBM, MOV.',
            'image.max' => 'Le fichier ne doit pas dépasser 25 Mo.',
        ]);

        $path = $this->existingImagePath;
        $detectedMediaType = $this->mediaType ?: 'image';

        if ($this->image) {
            if ($this->editingId && $this->existingImagePath) {
                Storage::disk('public')->delete(
                    preg_replace('#^(public/|storage/)#', '', ltrim($this->existingImagePath, '/'))
                );
            }

            $extension = strtolower($this->image->getClientOriginalExtension() ?: '');
            $mime = strtolower((string) $this->image->getMimeType());
            $isVideo = str_starts_with($mime, 'video/') || in_array($extension, ['mp4', 'webm', 'mov'], true);

            $detectedMediaType = $isVideo ? 'video' : 'image';
            $folder = $isVideo ? 'hero-slides/videos' : 'hero-slides';
            $path = $this->image->store($folder, 'public');
        }

        HeroSlide::updateOrCreate(
            ['id' => $this->editingId],
            [
                'title' => filled($this->title) ? trim($this->title) : null,
                'subtitle' => filled($this->subtitle) ? trim($this->subtitle) : null,
                'button_text' => filled($this->buttonText) ? trim($this->buttonText) : null,
                'button_url' => filled($this->buttonUrl) ? trim($this->buttonUrl) : null,
                'image_path' => $path,
                'media_type' => $detectedMediaType,
                'sort_order' => $this->sortOrder,
                'is_active' => $this->isActive,
            ]
        );

        session()->flash(
            'status',
            $this->replacingMediaId
                ? 'Média remplacé et diapositive mise à jour.'
                : ($this->editingId ? 'Bannière mise à jour.' : 'Bannière ajoutée au diaporama.')
        );

        $this->closeForm();
    }

    public function toggleActive(int $id): void
    {
        $slide = HeroSlide::findOrFail($id);
        $slide->update(['is_active' => ! $slide->is_active]);
    }

    public function delete(int $id): void
    {
        $slide = HeroSlide::findOrFail($id);

        if ($slide->image_path) {
            Storage::disk('public')->delete(
                preg_replace('#^(public/|storage/)#', '', ltrim($slide->image_path, '/'))
            );
        }

        $slide->delete();

        if ($this->editingId === $id) {
            $this->closeForm();
        }

        session()->flash('status', 'Bannière supprimée.');
    }

    public function render()
    {
        return view('livewire.admin.hero-slides-manager', [
            'slides' => HeroSlide::query()->orderBy('sort_order')->orderByDesc('id')->get(),
        ]);
    }
}
