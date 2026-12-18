<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('Layouts.App')]
class ProductShow extends Component
{
    public Product $product;

    public string $activeImage = '';

    public string $selectedColor = '';

    public string $selectedSize = '38';

    public string $purchaseMode = 'sale'; // sale | rent

    public bool $isCustomMeasure = false;

    public int $quantity = 1;

    // Mesures sur-mesure (cm)
    public string $bust = '';

    public string $waist = '';

    public string $hips = '';

    public string $height = '';

    public string $eventDate = '';

    public string $notes = '';

    public string $feedbackMessage = '';

    public function mount(string $slug): void
    {
        $this->product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'media', 'primaryMedia'])
            ->firstOrFail();

        $primary = $this->product->primaryMedia ?? $this->product->media->first();
        $this->activeImage = $primary?->file_path ?? '';

        if (! is_null($this->product->price_sale)) {
            $this->purchaseMode = 'sale';
        } elseif (! is_null($this->product->price_rent)) {
            $this->purchaseMode = 'rent';
        }

        $attrs = is_array($this->product->attributes) ? $this->product->attributes : [];
        $colorAttr = $attrs['couleur'] ?? $attrs['color'] ?? null;
        if (is_array($colorAttr) && ! empty($colorAttr)) {
            $this->selectedColor = (string) $colorAttr[0];
        } elseif (is_string($colorAttr) && $colorAttr !== '') {
            $this->selectedColor = $colorAttr;
        }
    }

    public function selectImage(string $path): void
    {
        $this->activeImage = $path;
    }

    public function addToCart(): void
    {
        $this->validate([
            'quantity' => 'required|integer|min:1|max:20',
            'selectedSize' => 'required|string|max:30',
            'purchaseMode' => 'required|in:sale,rent',
            'bust' => $this->isCustomMeasure ? 'required|numeric|min:50|max:200' : 'nullable',
            'waist' => $this->isCustomMeasure ? 'required|numeric|min:40|max:180' : 'nullable',
            'hips' => $this->isCustomMeasure ? 'required|numeric|min:55|max:220' : 'nullable',
            'height' => $this->isCustomMeasure ? 'nullable|numeric|min:120|max:230' : 'nullable',
        ]);

        $unitPrice = $this->purchaseMode === 'rent' && ! is_null($this->product->price_rent)
            ? (float) $this->product->price_rent
            : (float) ($this->product->price_sale ?? $this->product->price_rent ?? 0);

        $cart = session()->get('cart', []);

        $lineKey = md5(implode('|', [
            $this->product->id,
            $this->purchaseMode,
            $this->selectedColor,
            $this->selectedSize,
            $this->isCustomMeasure ? 'custom' : 'std',
            $this->bust,
            $this->waist,
            $this->hips,
            $this->height,
        ]));

        if (isset($cart[$lineKey])) {
            $cart[$lineKey]['quantity'] += $this->quantity;
        } else {
            $cart[$lineKey] = [
                'product_id' => $this->product->id,
                'name' => $this->product->name,
                'slug' => $this->product->slug,
                'sku' => $this->product->sku,
                'image' => $this->activeImage,
                'mode' => $this->purchaseMode,
                'color' => $this->selectedColor,
                'size' => $this->selectedSize,
                'custom_measure' => $this->isCustomMeasure,
                'measurements' => $this->isCustomMeasure ? [
                    'bust' => $this->bust,
                    'waist' => $this->waist,
                    'hips' => $this->hips,
                    'height' => $this->height,
                ] : null,
                'event_date' => $this->eventDate ?: null,
                'notes' => $this->notes ?: null,
                'price' => $unitPrice,
                'quantity' => $this->quantity,
            ];
        }

        session()->put('cart', $cart);
        $this->feedbackMessage = 'Modèle ajouté au panier.';
        $this->dispatch('cart-updated');
    }

    public function getWhatsappUrlProperty(): ?string
    {
        $raw = preg_replace('/[^0-9]/', '', (string) Setting::get('whatsapp_number', ''));
        if ($raw === '') {
            return null;
        }

        $currency = Setting::get('currency', 'FCFA');
        $price = $this->purchaseMode === 'rent' && ! is_null($this->product->price_rent)
            ? number_format((float) $this->product->price_rent, 0, ',', ' ').' '.$currency.' (Location)'
            : number_format((float) ($this->product->price_sale ?? 0), 0, ',', ' ').' '.$currency.' (Vente)';

        $lines = [
            'Bonjour '.Setting::get('site_name', 'Élégance Noce').', je souhaite des infos sur ce modèle :',
            "• Modèle : {$this->product->name}".($this->product->sku ? " ({$this->product->sku})" : ''),
            "• Tarif : {$price}",
            '• Taille : '.($this->isCustomMeasure ? 'Sur-mesure' : $this->selectedSize),
        ];

        if ($this->selectedColor !== '') {
            $lines[] = "• Couleur : {$this->selectedColor}";
        }
        if ($this->isCustomMeasure) {
            $lines[] = "• Mesures (cm) : Poitrine {$this->bust} / Taille {$this->waist} / Hanches {$this->hips}".($this->height ? " / Hauteur {$this->height}" : '');
        }
        if ($this->eventDate !== '') {
            $lines[] = "• Date événement : {$this->eventDate}";
        }

        return 'https://wa.me/'.$raw.'?text='.urlencode(implode("\n", $lines));
    }

    public function render()
    {
        $related = Product::query()
            ->where('is_active', true)
            ->where('id', '!=', $this->product->id)
            ->when($this->product->category_id, fn ($q) => $q->where('category_id', $this->product->category_id))
            ->with(['primaryMedia', 'media'])
            ->take(4)
            ->get();

        if ($related->count() < 4) {
            $extra = Product::query()
                ->where('is_active', true)
                ->where('id', '!=', $this->product->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->with(['primaryMedia', 'media'])
                ->take(4 - $related->count())
                ->get();
            $related = $related->concat($extra);
        }

        $sizes = ['34', '36', '38', '40', '42', '44', '46'];
        $attrs = is_array($this->product->attributes) ? $this->product->attributes : [];
        $colorOptions = ['Ivoire', 'Blanc', 'Champagne', 'Bordeaux', 'Noir', 'Bleu nuit'];
        if (! empty($attrs['couleurs']) && is_array($attrs['couleurs'])) {
            $colorOptions = $attrs['couleurs'];
        }

        return view('livewire.product-show', [
            'currency' => Setting::get('currency', 'FCFA'),
            'relatedProducts' => $related,
            'sizes' => $sizes,
            'colorOptions' => $colorOptions,
            'attributes' => $attrs,
        ]);
    }
}
