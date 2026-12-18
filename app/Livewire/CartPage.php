<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('Layouts.App')]
class CartPage extends Component
{
    public string $customerName = '';

    public string $customerPhone = '';

    public string $deliveryMode = 'showroom'; // showroom | delivery

    public string $shippingAddress = '';

    public string $notes = '';

    public string $orderReference = '';

    public string $whatsappCheckoutUrl = '';

    public string $feedbackMessage = '';

    public ?int $lastOrderId = null;

    public function mount(): void
    {
        $this->customerName = (string) session('checkout_customer.name', '');
        $this->customerPhone = (string) session('checkout_customer.phone', '');
        $this->shippingAddress = (string) session('checkout_customer.address', '');
    }

    public function incrementQty(string $key): void
    {
        $cart = session()->get('cart', []);
        if (! isset($cart[$key])) {
            return;
        }

        $cart[$key]['quantity'] = min(20, (int) ($cart[$key]['quantity'] ?? 1) + 1);
        session()->put('cart', $cart);
        $this->resetCheckoutLink();
    }

    public function decrementQty(string $key): void
    {
        $cart = session()->get('cart', []);
        if (! isset($cart[$key])) {
            return;
        }

        $qty = (int) ($cart[$key]['quantity'] ?? 1) - 1;
        if ($qty <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key]['quantity'] = $qty;
        }

        session()->put('cart', $cart);
        $this->resetCheckoutLink();
    }

    public function removeItem(string $key): void
    {
        $cart = session()->get('cart', []);
        unset($cart[$key]);
        session()->put('cart', $cart);
        $this->resetCheckoutLink();
        $this->feedbackMessage = 'Article retiré du panier.';
    }

    public function clearCart(): void
    {
        session()->forget('cart');
        $this->resetCheckoutLink();
        $this->feedbackMessage = 'Le panier a été vidé.';
    }

    public function prepareWhatsappOrder(): void
    {
        $cart = session()->get('cart', []);
        if (empty($cart)) {
            $this->feedbackMessage = 'Votre panier est vide.';

            return;
        }

        $this->validate([
            'customerName' => 'required|string|max:120',
            'customerPhone' => 'required|string|max:40',
            'deliveryMode' => 'required|in:showroom,delivery',
            'shippingAddress' => $this->deliveryMode === 'delivery'
                ? 'required|string|max:200'
                : 'nullable|string|max:200',
            'notes' => 'nullable|string|max:500',
        ], [
            'customerName.required' => 'Veuillez renseigner votre nom complet.',
            'customerPhone.required' => 'Veuillez renseigner votre numéro WhatsApp.',
            'shippingAddress.required' => 'Veuillez indiquer le quartier ou l’adresse de livraison.',
        ]);

        $cleanName = trim($this->customerName);
        $cleanPhone = trim($this->customerPhone);
        $cleanAddress = trim($this->shippingAddress);
        $cleanNotes = filled($this->notes) ? trim($this->notes) : null;

        session()->put('checkout_customer', [
            'name' => $cleanName,
            'phone' => $cleanPhone,
            'address' => $cleanAddress,
        ]);

        $siteName = (string) Setting::get('site_name', 'Élégance Noce');
        $currency = (string) Setting::get('currency', 'FCFA');
        $whatsappRaw = preg_replace('/[^0-9]/', '', (string) Setting::get('whatsapp_number', ''));

        $this->orderReference = 'EN-'.now()->format('ymd').'-'.strtoupper(Str::random(4));

        $subtotal = 0.0;
        $depositTotal = 0.0;
        $lines = [
            "Bonjour {$siteName}, je souhaite valider ma commande ({$this->orderReference}) :",
            '',
        ];

        $index = 1;
        foreach ($cart as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $unitPrice = (float) ($item['price'] ?? 0);
            $lineTotal = $unitPrice * $qty;
            $subtotal += $lineTotal;

            $mode = (string) ($item['mode'] ?? 'sale');
            if ($mode === 'rent') {
                $depositTotal += (float) ($item['deposit_amount'] ?? 0) * $qty;
            }

            $modeLabel = ($mode === 'rent') ? 'Location' : 'Achat';
            $meta = [$modeLabel];

            if (! empty($item['size'])) {
                $meta[] = 'Taille '.$item['size'];
            }
            if (! empty($item['color'])) {
                $meta[] = $item['color'];
            }

            $line = "{$index}. {$item['name']} x{$qty} (".implode(' · ', $meta).')';
            if ($unitPrice > 0) {
                $line .= ' — '.number_format($lineTotal, 0, ',', ' ')." {$currency}";
            }
            $lines[] = $line;

            if (! empty($item['rental_start_date']) || ! empty($item['event_date'])) {
                $dateInfo = $item['rental_start_date'] ?? $item['event_date'];
                $lines[] = "   Date : {$dateInfo}";
            }

            if (! empty($item['custom_measure']) && ! empty($item['measurements']) && is_array($item['measurements'])) {
                $m = $item['measurements'];
                $lines[] = sprintf(
                    '   Mesures (cm) : P %s / T %s / H %s',
                    $m['bust'] ?? '—',
                    $m['waist'] ?? '—',
                    $m['hips'] ?? '—'
                );
            }

            $index++;
        }

        $order = DB::transaction(function () use ($cart, $cleanName, $cleanPhone, $cleanAddress, $cleanNotes, $subtotal, $depositTotal) {
            $order = Order::create([
                'order_number' => $this->orderReference,
                'user_id' => auth()->id(),
                'customer_name' => $cleanName,
                'customer_phone' => $cleanPhone,
                'customer_email' => auth()->user()?->email,
                'shipping_address' => $this->deliveryMode === 'delivery'
                    ? $cleanAddress
                    : 'Retrait / Essayage showroom',
                'status' => 'pending',
                'subtotal' => $subtotal,
                'deposit_total' => $depositTotal,
                'total_amount' => $subtotal + $depositTotal,
                'payment_method' => 'whatsapp',
                'payment_status' => 'pending',
                'notes' => $cleanNotes,
            ]);

            foreach ($cart as $item) {
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $unitPrice = (float) ($item['price'] ?? 0);

                $measurements = null;
                if (! empty($item['measurements']) && is_array($item['measurements'])) {
                    $measurements = $item['measurements'];
                } elseif (! empty($item['custom_measure'])) {
                    $measurements = ['custom_measure' => true];
                }

                $order->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => (string) ($item['name'] ?? 'Article'),
                    'mode' => (string) ($item['mode'] ?? 'sale'),
                    'size' => $item['size'] ?? null,
                    'color' => $item['color'] ?? null,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $unitPrice * $qty,
                    'rental_start_date' => $item['rental_start_date'] ?? null,
                    'rental_end_date' => $item['rental_end_date'] ?? null,
                    'measurements' => $measurements,
                ]);
            }

            return $order;
        });

        $this->lastOrderId = $order->id;

        $lines[] = '';
        $lines[] = 'Sous-total estimé : '.number_format($subtotal, 0, ',', ' ')." {$currency}";
        if ($depositTotal > 0) {
            $lines[] = 'Caution location : '.number_format($depositTotal, 0, ',', ' ')." {$currency}";
        }
        $lines[] = "Client : {$cleanName} ({$cleanPhone})";
        $lines[] = 'Retrait : '.($this->deliveryMode === 'delivery' ? 'Livraison — '.$cleanAddress : 'Essayage / Retrait au showroom');

        if ($cleanNotes !== null) {
            $lines[] = "Notes : {$cleanNotes}";
        }

        $message = implode("\n", $lines);

        if ($whatsappRaw !== '') {
            $this->whatsappCheckoutUrl = 'https://wa.me/'.$whatsappRaw.'?text='.urlencode($message);
            $this->feedbackMessage = "Commande enregistrée ({$this->orderReference}). Clique sur le bouton pour ouvrir WhatsApp.";
        } else {
            $this->whatsappCheckoutUrl = '';
            $this->feedbackMessage = "Commande enregistrée ({$this->orderReference}), mais aucun numéro WhatsApp n'est configuré dans /admin/parametres.";
        }
    }

    private function resetCheckoutLink(): void
    {
        $this->whatsappCheckoutUrl = '';
        $this->orderReference = '';
        $this->lastOrderId = null;
    }

    public function render()
    {
        $cart = session()->get('cart', []);
        $currency = (string) Setting::get('currency', 'FCFA');

        $subtotal = 0.0;
        $totalItems = 0;

        foreach ($cart as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $price = (float) ($item['price'] ?? 0);
            $subtotal += $price * $qty;
            $totalItems += $qty;
        }

        return view('livewire.cart-page', [
            'cart' => $cart,
            'currency' => $currency,
            'subtotal' => $subtotal,
            'totalItems' => $totalItems,
        ]);
    }
}
