<?php

namespace App\Livewire;

use App\Models\Appointment;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\Setting;
use App\Models\StoreReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class ProductDetail extends Component
{
    use WithFileUploads;

    public Product $product;

    public ?int $selectedMediaId = null;

    // Configuration de l'achat ou de la location
    public string $transactionType = 'sale'; // sale | rent

    public ?string $selectedSize = null;

    public ?string $selectedColor = null;

    public int $quantity = 1;

    public ?string $rentalStartDate = null;

    public ?string $rentalEndDate = null;

    // Formulaire commande / réservation rapide
    public string $customerName = '';

    public string $customerPhone = '';

    public string $customerEmail = '';

    public string $shippingAddress = '';

    public string $notes = '';

    public ?string $createdOrderNumber = null;

    // Onglet actif sous la fiche : order | appointment | custom
    public string $activeTab = 'order';

    // Formulaire rendez-vous d'essayage
    public ?string $appointmentDate = null;

    public ?string $appointmentTime = '10:00';

    public string $appointmentNotes = '';

    public bool $appointmentSaved = false;

    // Formulaire demande sur-mesure + import de modèle
    public ?string $eventDate = null;

    public string $customDescription = '';

    public ?string $bustMeasurement = null;

    public ?string $waistMeasurement = null;

    public ?string $hipsMeasurement = null;

    /** @var TemporaryUploadedFile|null */
    public $reference_model_upload = null;

    public bool $customSaved = false;

    // Avis sur la boutique en général
    public string $reviewAuthor = '';

    public int $reviewRating = 5;

    public string $reviewComment = '';

    public bool $reviewSaved = false;

    public function mount(string $slug): void
    {
        $this->product = Product::query()
            ->with(['category', 'media'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $images = $this->product->media
            ->filter(fn (ProductMedia $media): bool => $media->type === 'image' && filled($media->file_path));
        $selectedImage = $images->firstWhere('is_primary', true) ?? $images->first();
        $this->selectedMediaId = $selectedImage ? (int) $selectedImage->id : null;

        $enableSale = Setting::get('enable_sale', '1') === '1';
        $enableRental = Setting::get('enable_rental', '1') === '1';

        if ($enableSale && $this->product->is_available_sale && ! is_null($this->product->price_sale)) {
            $this->transactionType = 'sale';
        } elseif ($enableRental && $this->product->is_available_rent && ! is_null($this->product->price_rent)) {
            $this->transactionType = 'rent';
        }

        $sizes = $this->product->attributes['tailles'] ?? [];
        if (is_array($sizes) && count($sizes) > 0) {
            $this->selectedSize = $sizes[0];
        }

        $color = $this->product->attributes['couleur'] ?? null;
        if (is_string($color) && $color !== '') {
            $this->selectedColor = $color;
        }

        if (auth()->check() && ! auth()->user()->is_admin) {
            $user = auth()->user();
            $this->reviewAuthor = (string) $user->name;
            $this->customerName = (string) $user->name;
            $this->customerEmail = (string) ($user->email ?? '');
            $this->customerPhone = (string) ($user->phone ?? '');
        }
    }

    public function getUnitPriceProperty(): float
    {
        $transactionType = $this->transactionType === 'rent' && ! is_null($this->product->price_rent)
            ? 'rent'
            : 'sale';

        return $this->product->priceFor($transactionType) ?? 0;
    }

    public function getDepositTotalProperty(): float
    {
        if ($this->transactionType === 'rent' && ! is_null($this->product->deposit_amount)) {
            return (float) $this->product->deposit_amount * max(1, $this->quantity);
        }

        return 0.0;
    }

    public function getSubtotalProperty(): float
    {
        return $this->unitPrice * max(1, $this->quantity);
    }

    public function getTotalAmountProperty(): float
    {
        return $this->subtotal + $this->depositTotal;
    }

    public function selectMedia(int $mediaId): void
    {
        $isProductImage = $this->product->media()
            ->whereKey($mediaId)
            ->where('type', 'image')
            ->exists();

        if (! $isProductImage) {
            abort(404);
        }

        $this->selectedMediaId = $mediaId;
    }

    public function getWhatsappUrlProperty(): ?string
    {
        if (Setting::get('enable_whatsapp_checkout', '1') !== '1') {
            return null;
        }

        $phone = preg_replace('/[^0-9]/', '', (string) Setting::get('whatsapp_number', ''));
        if ($phone === '') {
            return null;
        }

        $currency = Setting::get('currency', 'FCFA');
        $modeLabel = $this->transactionType === 'rent' ? 'Location' : 'Achat';

        $lines = [
            'Bonjour '.Setting::get('site_name', 'Élégance Noce').',',
            'Je souhaite des informations / commander :',
            "• Modèle : {$this->product->name}".($this->product->sku ? " ({$this->product->sku})" : ''),
            "• Formule : {$modeLabel}",
            $this->selectedSize ? "• Taille : {$this->selectedSize}" : null,
            $this->selectedColor ? "• Couleur : {$this->selectedColor}" : null,
            $this->transactionType === 'rent' && $this->rentalStartDate
                ? "• Dates location : du {$this->rentalStartDate} au ".($this->rentalEndDate ?: 'à définir')
                : null,
            '• Total estimé : '.number_format($this->totalAmount, 0, ',', ' ')." {$currency}",
            $this->customerName ? '• Client(e) : '.$this->customerName.($this->customerPhone ? " ({$this->customerPhone})" : '') : null,
        ];

        $message = implode("\n", array_filter($lines));

        return "https://wa.me/{$phone}?text=".rawurlencode($message);
    }

    public function submitOrder()
    {
        if (! $this->ensureClientCanAct('passer de commande')) {
            return null;
        }

        $rules = [
            'customerName' => ['required', 'string', 'max:150'],
            'customerPhone' => ['required', 'string', 'max:40'],
            'customerEmail' => ['nullable', 'email', 'max:150'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'transactionType' => ['required', 'in:sale,rent'],
        ];

        if ($this->transactionType === 'rent') {
            $rules['rentalStartDate'] = ['required', 'date'];
            $rules['rentalEndDate'] = ['nullable', 'date', 'after_or_equal:rentalStartDate'];
        }

        $this->validate($rules);
        $this->refreshPromotionPricing();

        DB::transaction(function () {
            $order = Order::create([
                'order_number' => 'CMD-'.strtoupper(Str::random(6)),
                'customer_name' => $this->customerName,
                'customer_phone' => $this->customerPhone,
                'customer_email' => $this->customerEmail ?: null,
                'shipping_address' => $this->shippingAddress ?: null,
                'status' => 'pending',
                'subtotal' => $this->subtotal,
                'deposit_total' => $this->depositTotal,
                'total_amount' => $this->totalAmount,
                'payment_method' => 'whatsapp',
                'payment_status' => 'unpaid',
                'notes' => $this->notes ?: null,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $this->product->id,
                'product_name' => $this->product->name,
                'transaction_type' => $this->transactionType,
                'selected_size' => $this->selectedSize,
                'selected_color' => $this->selectedColor,
                'rental_start_date' => $this->transactionType === 'rent' ? $this->rentalStartDate : null,
                'rental_end_date' => $this->transactionType === 'rent' ? $this->rentalEndDate : null,
                'quantity' => $this->quantity,
                'unit_price' => $this->unitPrice,
                'deposit_amount' => $this->depositTotal,
            ]);

            $this->createdOrderNumber = $order->order_number;
        });
    }

    public function submitAppointment()
    {
        if (! $this->ensureClientCanAct('réserver de rendez-vous')) {
            return null;
        }

        $this->validate([
            'customerName' => ['required', 'string', 'max:150'],
            'customerPhone' => ['required', 'string', 'max:40'],
            'appointmentDate' => ['required', 'date'],
            'appointmentTime' => ['required', 'string', 'max:20'],
        ]);

        Appointment::create([
            'product_id' => $this->product->id,
            'customer_name' => $this->customerName,
            'customer_phone' => $this->customerPhone,
            'customer_email' => $this->customerEmail ?: null,
            'appointment_date' => $this->appointmentDate,
            'appointment_time' => $this->appointmentTime,
            'status' => 'pending',
            'notes' => $this->appointmentNotes ?: null,
        ]);

        $this->appointmentSaved = true;
    }

    public function submitCustomRequest()
    {
        if (! $this->ensureClientCanAct('soumettre de demande sur-mesure')) {
            return null;
        }

        $this->validate([
            'customerName' => ['required', 'string', 'max:150'],
            'customerPhone' => ['required', 'string', 'max:40'],
            'customDescription' => ['required', 'string', 'min:10'],
            'reference_model_upload' => ['nullable', 'image', 'max:5120'],
        ], [
            'reference_model_upload.image' => 'Le modèle importé doit être une image (JPG, PNG, WebP).',
            'reference_model_upload.max' => 'L’image de référence ne doit pas dépasser 5 Mo.',
        ]);

        $measurements = array_filter([
            'tour_poitrine' => $this->bustMeasurement,
            'taille' => $this->waistMeasurement,
            'hanches' => $this->hipsMeasurement,
        ], fn ($v) => filled($v));

        $referencePath = null;
        if ($this->reference_model_upload) {
            $referencePath = $this->reference_model_upload->store('custom-models', 'public');
        }

        CustomRequest::create([
            'customer_name' => $this->customerName,
            'customer_phone' => $this->customerPhone,
            'customer_email' => $this->customerEmail ?: null,
            'event_date' => $this->eventDate ?: null,
            'description' => $this->customDescription,
            'reference_image' => $referencePath,
            'measurements' => ! empty($measurements) ? $measurements : null,
            'status' => 'new',
        ]);

        $this->reference_model_upload = null;
        $this->customSaved = true;
    }

    public function submitStoreReview()
    {
        if (! $this->ensureClientCanAct('publier d’avis client')) {
            return null;
        }

        $this->validate([
            'reviewAuthor' => ['required', 'string', 'max:120'],
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewComment' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'reviewAuthor.required' => 'Indique ton prénom ou nom.',
            'reviewComment.min' => 'Écris un avis d’au moins 5 caractères.',
        ]);

        StoreReview::create([
            'user_id' => auth()->id(),
            'author_name' => trim($this->reviewAuthor),
            'rating' => $this->reviewRating,
            'comment' => trim($this->reviewComment),
            'is_approved' => true,
        ]);

        $this->reviewComment = '';
        $this->reviewRating = 5;
        $this->reviewSaved = true;
    }

    public function addToCart(): void
    {
        if (auth()->check() && auth()->user()->is_admin) {
            $this->addError('auth', 'Les comptes administrateurs ne peuvent pas ajouter d’articles au panier.');

            return;
        }

        if ($this->transactionType === 'rent') {
            $this->validate([
                'rentalStartDate' => ['required', 'date'],
                'rentalEndDate' => ['nullable', 'date', 'after_or_equal:rentalStartDate'],
            ]);
        }

        $this->refreshPromotionPricing();
        $cart = session()->get('cart', []);
        $key = md5(implode('|', [
            $this->product->id,
            $this->transactionType,
            $this->selectedSize,
            $this->selectedColor,
            $this->rentalStartDate,
            $this->rentalEndDate,
        ]));

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = min(20, (int) $cart[$key]['quantity'] + max(1, $this->quantity));
        } else {
            $cart[$key] = [
                'key' => $key,
                'product_id' => $this->product->id,
                'name' => $this->product->name,
                'sku' => $this->product->sku,
                'transaction_type' => $this->transactionType,
                'selected_size' => $this->selectedSize,
                'selected_color' => $this->selectedColor,
                'rental_start_date' => $this->transactionType === 'rent' ? $this->rentalStartDate : null,
                'rental_end_date' => $this->transactionType === 'rent' ? $this->rentalEndDate : null,
                'quantity' => max(1, $this->quantity),
                'unit_price' => $this->unitPrice,
                'regular_unit_price' => $this->product->basePriceFor($this->transactionType) ?? $this->unitPrice,
                'promotion_percentage' => $this->product->currentPromotion()?->discount_percentage,
                'deposit_amount' => $this->transactionType === 'rent' ? (float) ($this->product->deposit_amount ?? 0) : 0,
            ];
        }

        session()->put('cart', $cart);
        $this->dispatch('cart-updated');
        session()->flash('cart_added', 'Article ajouté au panier.');
    }

    public function render()
    {
        $this->refreshPromotionPricing();

        $storeReviews = StoreReview::query()
            ->where('is_approved', true)
            ->latest()
            ->take(10)
            ->get();
        $galleryImages = $this->product->media
            ->filter(fn (ProductMedia $media): bool => $media->type === 'image' && filled($media->file_path))
            ->map(fn (ProductMedia $media): array => [
                'id' => (int) $media->id,
                'url' => $this->mediaUrl((string) $media->file_path),
                'is_primary' => (bool) $media->is_primary,
            ])
            ->values();
        $selectedImage = $galleryImages->firstWhere('id', $this->selectedMediaId)
            ?? $galleryImages->firstWhere('is_primary', true)
            ?? $galleryImages->first();

        return view('livewire.product-detail', [
            'currency' => Setting::get('currency', 'FCFA'),
            'enableSale' => Setting::get('enable_sale', '1') === '1',
            'enableRental' => Setting::get('enable_rental', '1') === '1',
            'enableAppointments' => Setting::get('enable_appointments', '1') === '1',
            'enableCustomRequests' => Setting::get('enable_custom_requests', '1') === '1',
            'storeReviews' => $storeReviews,
            'storeReviewAvg' => $storeReviews->isNotEmpty() ? round((float) $storeReviews->avg('rating'), 1) : null,
            'galleryImages' => $galleryImages,
            'selectedImage' => $selectedImage,
            'specifications' => $this->productSpecifications(),
        ]);
    }

    private function refreshPromotionPricing(): void
    {
        $this->product = Product::query()
            ->with(['category.activePromotions', 'media'])
            ->findOrFail($this->product->id);
    }

    private function mediaUrl(string $path): string
    {
        $cleanPath = ltrim($path, '/');

        if (Str::startsWith($cleanPath, ['http://', 'https://'])) {
            return $cleanPath;
        }

        $cleanPath = preg_replace('#^(public/|storage/)#', '', $cleanPath);

        return asset('storage/'.ltrim((string) $cleanPath, '/'));
    }

    /**
     * @return array<string, string>
     */
    private function productSpecifications(): array
    {
        $specifications = [];

        if (filled($this->product->sku)) {
            $specifications['Référence'] = (string) $this->product->sku;
        }

        $availability = [];
        if ($this->product->is_available_sale) {
            $availability[] = 'Vente';
        }
        if ($this->product->is_available_rent) {
            $availability[] = 'Location';
        }
        if ($availability !== []) {
            $specifications['Disponibilité'] = implode(' / ', $availability);
        }

        $labels = [
            'couleur' => 'Couleur',
            'tailles' => 'Tailles',
            'silhouette' => 'Silhouette',
            'tissu' => 'Tissu',
            'matiere' => 'Matière',
            'matériau' => 'Matière',
            'coupe' => 'Coupe',
            'style' => 'Style',
            'composition' => 'Composition',
        ];

        $attributes = is_array($this->product->attributes) ? $this->product->attributes : [];

        foreach ($attributes as $key => $value) {
            if (is_array($value)) {
                $values = array_map(
                    static fn (mixed $item): ?string => is_scalar($item) ? trim((string) $item) : null,
                    $value
                );
                $value = implode(', ', array_filter($values, static fn (?string $item): bool => $item !== null && $item !== ''));
            } elseif (is_bool($value)) {
                $value = $value ? 'Oui' : 'Non';
            } elseif (! is_scalar($value)) {
                continue;
            }

            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }

            $label = $labels[(string) $key] ?? Str::headline((string) $key);
            $specifications[$label] = $value;
        }

        return $specifications;
    }

    private function ensureClientCanAct(string $actionLabel): bool
    {
        if (! auth()->check()) {
            session()->put('url.intended', url()->previous());
            $this->redirectRoute('login', navigate: false);

            return false;
        }

        if (auth()->user()->is_admin) {
            $this->addError('auth', "Les comptes administrateurs ne peuvent pas {$actionLabel}.");
            abort(403, 'Espace réservé aux comptes clients.');
        }

        return true;
    }
}
