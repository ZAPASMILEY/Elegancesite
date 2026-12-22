<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    @php
        $isAdmin = auth()->check() && (bool) auth()->user()->is_admin;
    @endphp

    <div class="flex items-center justify-between border-b border-stone-200 pb-4">
        <h1 class="font-serif text-2xl sm:text-3xl text-stone-950">Mon panier</h1>
        @if(! empty($items))
            <button type="button"
                    wire:click="clearCart"
                    class="text-xs uppercase tracking-wider text-stone-500 hover:text-red-600 transition">
                Vider le panier
            </button>
        @endif
    </div>

    @error('auth')
        <div class="border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
            {{ $message }}
        </div>
    @enderror

    @if($isAdmin)
        <div class="border border-amber-300 bg-amber-50/80 px-4 py-3 text-xs text-stone-800 flex flex-wrap items-center justify-between gap-3">
            <span>
                Compte administrateur : les boutons de commande et d’envoi WhatsApp client sont grisés.
            </span>
            <a href="{{ route('admin.dashboard') }}"
               class="font-semibold text-[#C5A059] hover:underline uppercase tracking-wider whitespace-nowrap">
                Retour au back-office
            </a>
        </div>
    @endif

    @if($createdOrderNumber)
        <div class="border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
            Commande enregistrée sous la référence <strong>{{ $createdOrderNumber }}</strong>.
        </div>
    @endif

    @if(empty($items))
        <div class="border border-stone-200 bg-white p-10 text-center space-y-4">
            <p class="text-sm text-stone-600">Votre panier est vide pour le moment.</p>
            <a href="{{ route('home') }}"
               class="inline-block bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-wider font-semibold px-6 py-3 transition">
                Découvrir la collection
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Liste des articles --}}
            <div class="lg:col-span-2 space-y-4">
                @foreach($items as $item)
                    <div class="border border-stone-200 bg-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="font-serif text-lg text-stone-950">{{ $item['name'] }}</div>
                            <div class="text-xs text-stone-500 flex flex-wrap gap-3">
                                <span>{{ $item['transaction_type'] === 'rent' ? 'Location' : 'Achat' }}</span>
                                @if(! empty($item['selected_size']))
                                    <span>Taille : {{ $item['selected_size'] }}</span>
                                @endif
                                @if(! empty($item['selected_color']))
                                    <span>Couleur : {{ $item['selected_color'] }}</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-baseline gap-2 text-xs font-semibold text-stone-800">
                                @if(isset($item['regular_unit_price']) && (float) $item['regular_unit_price'] > (float) $item['unit_price'])
                                    <span class="text-[11px] font-normal text-stone-400 line-through">
                                        {{ number_format((float) $item['regular_unit_price'], 0, ',', ' ') }} {{ $currency }}
                                    </span>
                                @endif
                                <span>{{ number_format((float) $item['unit_price'], 0, ',', ' ') }} {{ $currency }}</span>
                                @if(! empty($item['promotion_percentage']))
                                    <span class="text-[10px] font-medium text-red-700">
                                        -{{ rtrim(rtrim(number_format((float) $item['promotion_percentage'], 2, '.', ''), '0'), '.') }} %
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <button type="button" wire:click="decrementQty('{{ $item['key'] }}')" class="w-7 h-7 border border-stone-300 text-xs">-</button>
                            <span class="text-xs font-semibold w-6 text-center">{{ $item['quantity'] }}</span>
                            <button type="button" wire:click="incrementQty('{{ $item['key'] }}')" class="w-7 h-7 border border-stone-300 text-xs">+</button>
                            <button type="button" wire:click="removeItem('{{ $item['key'] }}')" class="text-xs text-red-600 hover:underline ml-2">
                                Retirer
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Récapitulatif + Formulaire commande --}}
            <div class="border border-stone-200 bg-white p-6 space-y-5 h-fit">
                <div class="space-y-2 text-xs border-b border-stone-100 pb-4">
                    <div class="flex justify-between">
                        <span class="text-stone-500">Sous-total</span>
                        <span class="font-medium">{{ number_format($this->subtotal, 0, ',', ' ') }} {{$currency }}</span>
                    </div>
                    @if($this->depositTotal > 0)
                        <div class="flex justify-between">
                            <span class="text-stone-500">Caution</span>
                            <span class="font-medium">{{ number_format($this->depositTotal, 0, ',', ' ') }} {{$currency }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-sm font-semibold text-stone-950 pt-2 border-t border-stone-100">
                        <span>Total estimé</span>
                        <span>{{ number_format($this->totalAmount, 0, ',', ' ') }} {{$currency }}</span>
                    </div>
                </div>

                <form wire:submit="checkout" class="space-y-3">
                    <div>
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Nom complet *</label>
                        <input type="text" wire:model="customerName" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        @error('customerName') <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Téléphone *</label>
                        <input type="text" wire:model="customerPhone" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        @error('customerPhone') <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">E-mail</label>
                        <input type="email" wire:model="customerEmail" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        @error('customerEmail') <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Adresse de livraison</label>
                        <input type="text" wire:model="shippingAddress" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                    </div>

                    <div>
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600 mb-1">Notes</label>
                        <textarea wire:model="notes" rows="2" @disabled($isAdmin)
                                  class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400"></textarea>
                    </div>

                    @guest
                        <a href="{{ route('login') }}"
                           class="block w-full text-center bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-wider font-semibold py-3 transition">
                            Se connecter pour commander
                        </a>
                    @else
                        <button type="submit"
                                @disabled($isAdmin)
                                wire:loading.attr="disabled"
                                @class([
                                    'w-full text-xs uppercase tracking-wider font-semibold py-3 transition',
                                    'bg-stone-300 text-stone-500 cursor-not-allowed opacity-70' => $isAdmin,
                                    'bg-[#1A1A1A] hover:bg-[#C5A059] text-white' => ! $isAdmin,
                                ])>
                            {{ $isAdmin ? 'Commande réservée aux clients' : 'Confirmer la commande' }}
                        </button>
                    @endguest

                    @if($this->whatsappUrl)
                        @if($isAdmin)
                            <span aria-disabled="true"
                                  class="block w-full text-center border border-stone-300 bg-stone-100 text-stone-400 text-xs uppercase tracking-wider font-semibold py-2.5 cursor-not-allowed opacity-70">
                                WhatsApp désactivé (admin)
                            </span>
                        @else
                            <a href="{{ $this->whatsappUrl }}" target="_blank"
                               class="block w-full text-center border border-[#C5A059] text-[#C5A059] hover:bg-[#C5A059] hover:text-white text-xs uppercase tracking-wider font-semibold py-2.5 transition">
                                Envoyer sur WhatsApp
                            </a>
                        @endif
                    @endif
                </form>
            </div>
        </div>
    @endif
</div>
