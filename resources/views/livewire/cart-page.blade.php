<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    {{-- En-tête éditorial --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 border-b border-stone-200 pb-5">
        <div>
            <span class="text-[10px] uppercase tracking-[0.22em] text-[#C5A059] font-semibold">Sélection</span>
            <h1 class="font-serif italic text-3xl text-stone-950 mt-0.5">Votre panier</h1>
        </div>

        <div class="flex items-center gap-4 text-xs">
            <a href="{{ route('home') }}" class="text-stone-600 hover:text-stone-950 underline underline-offset-4">
                Continuer mes achats
            </a>
            @if(!empty($cart))
                <button type="button"
                        wire:click="clearCart"
                        wire:confirm="Vider tout le panier ?"
                        class="text-red-600 hover:underline">
                    Vider le panier
                </button>
            @endif
        </div>
    </div>

    @if($feedbackMessage !== '')
        <div class="px-4 py-3 border border-[#C5A059]/40 bg-[#FAF8F5] text-xs text-stone-900 flex flex-wrap items-center justify-between gap-3">
            <span>{{ $feedbackMessage }}</span>
            @if($whatsappCheckoutUrl !== '')
                <a href="{{ $whatsappCheckoutUrl }}" target="_blank" rel="noopener"
                   class="bg-[#1A1A1A] hover:bg-[#C5A059] text-white px-4 py-2 text-[11px] uppercase tracking-[0.14em] font-semibold transition">
                    Ouvrir WhatsApp &rarr;
                </a>
            @endif
        </div>
    @endif

    @if(empty($cart))
        <div class="bg-[#FAF8F5] border border-stone-200 p-12 text-center space-y-4">
            <p class="font-serif text-xl text-stone-800">Votre panier est actuellement vide.</p>
            <p class="text-xs text-stone-500 max-w-md mx-auto">
                Explorez nos robes de mariée, robes de soirée, chapeaux et tenues d'invitées pour préparer votre sélection.
            </p>
            <a href="{{ route('home') }}"
               class="inline-block bg-[#1A1A1A] hover:bg-[#C5A059] text-white px-6 py-3 text-xs uppercase tracking-[0.16em] font-semibold transition">
                Découvrir le catalogue
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- Articles du panier --}}
            <div class="lg:col-span-7 divide-y divide-stone-200 border border-stone-200 bg-white">
                @foreach($cart as $key => $item)
                    @php
                        $qty = max(1, (int) ($item['quantity'] ?? 1));
                        $unitPrice = (float) ($item['price'] ?? 0);
                        $lineTotal = $unitPrice * $qty;
                        $img = $item['image'] ?? '';
                    @endphp

                    <div class="p-4 sm:p-5 flex gap-4">
                        <a href="{{ route('product.show', $item['slug']) }}"
                           class="w-20 sm:w-24 aspect-[3/4] bg-stone-100 overflow-hidden shrink-0 border border-stone-200/70">
                            @if(filled($img))
                                <img src="{{ asset('storage/' . ltrim($img, '/')) }}"
                                     alt="{{ $item['name'] }}"
                                     class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center p-2 text-center text-[10px] font-serif text-stone-500">
                                    {{ $item['name'] }}
                                </div>
                            @endif
                        </a>

                        <div class="flex-1 min-w-0 flex flex-col justify-between gap-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('product.show', $item['slug']) }}"
                                       class="font-serif text-lg text-stone-950 hover:text-[#C5A059] transition block truncate">
                                        {{ $item['name'] }}
                                    </a>
                                    <div class="flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-stone-500 mt-1">
                                        <span>{{ (($item['mode'] ?? 'sale') === 'rent') ? 'Location' : 'Achat' }}</span>
                                        @if(!empty($item['size']))
                                            <span>Taille {{ $item['size'] }}</span>
                                        @endif
                                        @if(!empty($item['color']))
                                            <span>{{ $item['color'] }}</span>
                                        @endif
                                        @if(!empty($item['custom_measure']))
                                            <span class="text-[#C5A059] font-medium">Sur-mesure</span>
                                        @endif
                                    </div>
                                </div>

                                <button type="button"
                                        wire:click="removeItem('{{ $key }}')"
                                        class="text-[11px] text-stone-400 hover:text-red-600 transition">
                                    Retirer
                                </button>
                            </div>

                            <div class="flex items-center justify-between gap-3 pt-1">
                                <div class="inline-flex items-center border border-stone-300 h-8">
                                    <button type="button" wire:click="decrementQty('{{ $key }}')"
                                            class="px-2.5 text-xs text-stone-700 hover:bg-stone-100 h-full">&minus;</button>
                                    <span class="px-3 text-xs font-semibold text-stone-900">{{ $qty }}</span>
                                    <button type="button" wire:click="incrementQty('{{ $key }}')"
                                            class="px-2.5 text-xs text-stone-700 hover:bg-stone-100 h-full">+</button>
                                </div>

                                <div class="text-right">
                                    <div class="text-sm font-bold text-stone-950">
                                        {{ number_format($lineTotal, 0, ',', ' ') }} {{ $currency }}
                                    </div>
                                    @if($qty > 1)
                                        <div class="text-[10px] text-stone-400">
                                            {{ number_format($unitPrice, 0, ',', ' ') }} {{ $currency }} / unité
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Récapitulatif & Validation WhatsApp --}}
            <form wire:submit="prepareWhatsappOrder"
                  class="lg:col-span-5 bg-[#FAF8F5] border border-stone-200 p-6 space-y-5 lg:sticky lg:top-28">
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-stone-900 border-b border-stone-200 pb-3">
                    Validation de commande
                </h2>

                <div class="space-y-2 text-xs">
                    <div class="flex justify-between text-stone-600">
                        <span>Articles</span>
                        <span>{{ $totalItems }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-bold text-stone-950 pt-2 border-t border-stone-200">
                        <span>Sous-total estimé</span>
                        <span>{{ number_format($subtotal, 0, ',', ' ') }} {{ $currency }}</span>
                    </div>
                </div>

                <div class="space-y-3 pt-1">
                    <div>
                        <label class="block text-[11px] font-medium text-stone-700 mb-1">Nom complet *</label>
                        <input type="text" wire:model="customerName" placeholder="Ex: Aminata Ouédraogo"
                               class="w-full bg-white border border-stone-300 px-3 py-2 text-xs focus:outline-none focus:border-[#1A1A1A]">
                        @error('customerName') <p class="text-[11px] text-red-600 mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-stone-700 mb-1">Téléphone / WhatsApp *</label>
                        <input type="text" wire:model="customerPhone" placeholder="+226 70 00 00 00"
                               class="w-full bg-white border border-stone-300 px-3 py-2 text-xs focus:outline-none focus:border-[#1A1A1A]">
                        @error('customerPhone') <p class="text-[11px] text-red-600 mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" wire:click="$set('deliveryMode', 'showroom')"
                                class="py-2 px-3 text-[11px] uppercase tracking-[0.1em] border transition {{ $deliveryMode === 'showroom' ? 'bg-[#1A1A1A] text-white border-[#1A1A1A] font-semibold' : 'bg-white text-stone-700 border-stone-300' }}">
                            Showroom
                        </button>
                        <button type="button" wire:click="$set('deliveryMode', 'delivery')"
                                class="py-2 px-3 text-[11px] uppercase tracking-[0.1em] border transition {{ $deliveryMode === 'delivery' ? 'bg-[#1A1A1A] text-white border-[#1A1A1A] font-semibold' : 'bg-white text-stone-700 border-stone-300' }}">
                            Livraison
                        </button>
                    </div>

                    @if($deliveryMode === 'delivery')
                        <div>
                            <label class="block text-[11px] font-medium text-stone-700 mb-1">Quartier / Adresse de livraison *</label>
                            <input type="text" wire:model="shippingAddress" placeholder="Ex: Ouaga 2000, secteur..."
                                   class="w-full bg-white border border-stone-300 px-3 py-2 text-xs focus:outline-none focus:border-[#1A1A1A]">
                            @error('shippingAddress') <p class="text-[11px] text-red-600 mt-0.5">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="block text-[11px] font-medium text-stone-700 mb-1">Notes / Date souhaitée</label>
                        <textarea wire:model="notes" rows="2" placeholder="Essayage, retouches, heure de retrait..."
                                  class="w-full bg-white border border-stone-300 px-3 py-2 text-xs focus:outline-none focus:border-[#1A1A1A]"></textarea>
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.16em] font-semibold transition">
                    Générer la commande WhatsApp
                </button>

                @if($whatsappCheckoutUrl !== '')
                    <a href="{{ $whatsappCheckoutUrl }}" target="_blank" rel="noopener"
                       class="block w-full text-center py-3 border border-[#C5A059] text-[#1A1A1A] hover:bg-[#C5A059] hover:text-white text-xs uppercase tracking-[0.14em] font-semibold transition">
                        Envoyer sur WhatsApp ({{ $orderReference }})
                    </a>
                @endif
            </form>

        </div>
    @endif
</div>
