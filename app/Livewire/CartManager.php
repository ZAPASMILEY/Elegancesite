<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.app')]
class CartManager extends Component
{
    public array $items = [];

    public string $customerName = '';

    public string $customerPhone = '';

    public string $customerEmail = '';

    public string $shippingAddress = '';

    public string $notes = '';

    public ?string $createdOrderNumber = null;

    public function mount(): void
    {
        $this->loadCart();
        $this->hydrateAuthenticatedUser();
    }

    #[On('cart-updated')]
    public function loadCart(): void
    {
        $cart = session()->get('cart', []);
        $productIds = collect($cart)
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
        $products = Product::query()
            ->with('category.activePromotions')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        foreach ($cart as &$item) {
            $product = $products->get((int) ($item['product_id'] ?? 0));
            if (! $product) {
                continue;
            }

            $transactionType = ($item['transaction_type'] ?? 'sale') === 'rent' ? 'rent' : 'sale';
            $price = $product->priceFor($transactionType);
            if ($price !== null) {
                $item['unit_price'] = $price;
                $item['regular_unit_price'] = $product->basePriceFor($transactionType);
                $item['promotion_percentage'] = $product->currentPromotion()?->discount_percentage;
            }
        }
        unset($item);

        session()->put('cart', $cart);
        $this->items = array_values($cart);
    }

    public function incrementQty(string $key): void
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = min(20, (int) $cart[$key]['quantity'] + 1);
            session()->put('cart', $cart);
            $this->loadCart();
        }
    }

    public function decrementQty(string $key): void
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$key])) {
            $newQty = (int) $cart[$key]['quantity'] - 1;
            if ($newQty <= 0) {
                unset($cart[$key]);
            } else {
                $cart[$key]['quantity'] = $newQty;
            }
            session()->put('cart', $cart);
            $this->loadCart();
        }
    }

    public function removeItem(string $key): void
    {
        $cart = session()->get('cart', []);
        unset($cart[$key]);
        session()->put('cart', $cart);
        $this->loadCart();
    }

    public function clearCart(): void
    {
        session()->forget('cart');
        $this->items = [];
    }

    public function getSubtotalProperty(): float
    {
        return collect($this->items)->sum(function ($item) {
            return (float) $item['unit_price'] * (int) $item['quantity'];
        });
    }

    public function getDepositTotalProperty(): float
    {
        return collect($this->items)->sum(function ($item) {
            return (float) ($item['deposit_amount'] ?? 0) * (int) $item['quantity'];
        });
    }

    public function getTotalAmountProperty(): float
    {
        return $this->subtotal + $this->depositTotal;
    }

    public function getWhatsappUrlProperty(): ?string
    {
        if (empty($this->items) || Setting::get('enable_whatsapp_checkout', '1') !== '1') {
            return null;
        }

        $phone = preg_replace('/[^0-9]/', '', (string) Setting::get('whatsapp_number', ''));
        if ($phone === '') {
            return null;
        }

        $currency = Setting::get('currency', 'FCFA');
        $lines = [
            'Bonjour '.Setting::get('site_name', 'Élégance Noce').',',
            'Voici le récapitulatif de ma commande :',
        ];

        foreach ($this->items as $item) {
            $mode = $item['transaction_type'] === 'rent' ? 'Location' : 'Achat';
            $details = ["{$item['quantity']}x {$item['name']} ({$mode})"];
            if (! empty($item['selected_size'])) {
                $details[] = "Taille: {$item['selected_size']}";
            }
            if (! empty($item['selected_color'])) {
                $details[] = "Couleur: {$item['selected_color']}";
            }
            if ($item['transaction_type'] === 'rent' && ! empty($item['rental_start_date'])) {
                $details[] = "Du {$item['rental_start_date']} au ".($item['rental_end_date'] ?: 'à définir');
            }
            $lines[] = '• '.implode(' | ', $details);
        }

        $lines[] = '• Sous-total : '.number_format($this->subtotal, 0, ',', ' ')." {$currency}";
        if ($this->depositTotal > 0) {
            $lines[] = '• Caution : '.number_format($this->depositTotal, 0, ',', ' ')." {$currency}";
        }
        $lines[] = '• Total estimé : '.number_format($this->totalAmount, 0, ',', ' ')." {$currency}";

        if (filled($this->customerName)) {
            $lines[] = "• Client(e) : {$this->customerName}".(filled($this->customerPhone) ? " ({$this->customerPhone})" : '');
        }

        return "https://wa.me/{$phone}?text=".rawurlencode(implode("\n", $lines));
    }

    public function checkout()
    {
        $this->loadCart();

        if (empty($this->items)) {
            return;
        }

        if (! $this->ensureClientCanAct()) {
            return null;
        }

        $this->validate([
            'customerName' => ['required', 'string', 'max:150'],
            'customerPhone' => ['required', 'string', 'max:40'],
            'customerEmail' => ['nullable', 'email', 'max:150'],
        ]);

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

            foreach ($this->items as $item) {
                $productExists = Product::whereKey($item['product_id'])->exists();

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $productExists ? $item['product_id'] : null,
                    'product_name' => $item['name'],
                    'transaction_type' => $item['transaction_type'],
                    'selected_size' => $item['selected_size'] ?? null,
                    'selected_color' => $item['selected_color'] ?? null,
                    'rental_start_date' => $item['rental_start_date'] ?? null,
                    'rental_end_date' => $item['rental_end_date'] ?? null,
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => (float) $item['unit_price'],
                    'deposit_amount' => (float) ($item['deposit_amount'] ?? 0) * (int) $item['quantity'],
                ]);
            }

            $this->createdOrderNumber = $order->order_number;
            $this->clearCart();
        });
    }

    public function render()
    {
        return view('livewire.cart-manager', [
            'currency' => Setting::get('currency', 'FCFA'),
        ]);
    }

    private function hydrateAuthenticatedUser(): void
    {
        $user = auth()->user();
        if (! $user || $user->is_admin) {
            return;
        }

        $this->customerName = $this->customerName ?: (string) $user->name;
        $this->customerEmail = $this->customerEmail ?: (string) ($user->email ?? '');
        $this->customerPhone = $this->customerPhone ?: (string) ($user->phone ?? '');
    }

    private function ensureClientCanAct(): bool
    {
        if (! auth()->check()) {
            session()->put('url.intended', url()->previous());
            $this->redirectRoute('login', navigate: false);

            return false;
        }

        if (auth()->user()->is_admin) {
            $this->addError('auth', 'Les comptes administrateurs ne peuvent pas passer de commande.');
            abort(403, 'Espace réservé aux comptes clients.');
        }

        return true;
    }
}
