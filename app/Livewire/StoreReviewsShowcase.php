<?php

namespace App\Livewire;

use App\Models\StoreReview;
use Livewire\Attributes\On;
use Livewire\Component;

class StoreReviewsShowcase extends Component
{
    public int $activeIndex = 0;

    public bool $showExitModal = false;

    public string $authorName = '';

    public int $rating = 5;

    public string $comment = '';

    public string $feedbackMessage = '';

    public function mount(): void
    {
        if (auth()->check()) {
            $this->authorName = (string) auth()->user()->name;
        }
    }

    #[On('open-store-review-modal')]
    public function openModal(): void
    {
        if (! auth()->check()) {
            return;
        }

        $this->feedbackMessage = '';
        $this->showExitModal = true;
    }

    public function dismissModal(): void
    {
        $this->showExitModal = false;
        session()->put('store_review_dismissed_'.auth()->id(), true);
    }

    public function prevSlide(int $total): void
    {
        if ($total <= 0) {
            return;
        }
        $this->activeIndex = ($this->activeIndex - 1 + $total) % $total;
    }

    public function nextSlide(int $total): void
    {
        if ($total <= 0) {
            return;
        }
        $this->activeIndex = ($this->activeIndex + 1) % $total;
    }

    public function submitReview(): void
    {
        if (! auth()->check()) {
            $this->feedbackMessage = 'Connectez-vous pour publier un avis.';

            return;
        }

        $this->validate([
            'authorName' => ['required', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:8', 'max:1000'],
        ], [
            'authorName.required' => 'Veuillez indiquer votre nom.',
            'comment.min' => 'Votre avis doit contenir au moins 8 caractères.',
        ]);

        StoreReview::create([
            'user_id' => auth()->id(),
            'author_name' => trim($this->authorName),
            'rating' => $this->rating,
            'comment' => trim($this->comment),
            'is_approved' => false,
            'is_featured' => false,
        ]);

        $this->comment = '';
        $this->rating = 5;
        $this->showExitModal = false;
        session()->put('store_review_submitted_'.auth()->id(), true);
        $this->feedbackMessage = 'Merci ! Votre avis a été envoyé et sera affiché après validation de l’administrateur.';
    }

    public function render()
    {
        $reviews = StoreReview::query()
            ->where('is_approved', true)
            ->orderByDesc('is_featured')
            ->latest()
            ->take(12)
            ->get();

        $userId = auth()->id();
        $alreadyPrompted = $userId
            ? (session()->get("store_review_dismissed_{$userId}", false)
                || session()->get("store_review_submitted_{$userId}", false)
                || StoreReview::where('user_id', $userId)->exists())
            : true;

        return view('livewire.store-reviews-showcase', [
            'reviews' => $reviews,
            'shouldTriggerExitPrompt' => auth()->check() && ! $alreadyPrompted,
        ]);
    }
}
