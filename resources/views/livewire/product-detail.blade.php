<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-12">
    @php
        $isAdmin = auth()->check() && (bool) auth()->user()->is_admin;
    @endphp

    @error('auth')
        <div class="border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
            {{ $message }}
        </div>
    @enderror

    @if($isAdmin)
        <div class="border border-amber-300 bg-amber-50/80 px-4 py-3 text-xs text-stone-800 flex flex-wrap items-center justify-between gap-3">
            <span>
                Compte administrateur : les boutons d’ajout au panier, commande, rendez-vous, demande sur-mesure et avis sont grisés.
            </span>
            <a href="{{ route('admin.dashboard') }}"
               class="font-semibold text-[#C5A059] hover:underline uppercase tracking-wider whitespace-nowrap">
                Retour au back-office
            </a>
        </div>
    @endif

    {{-- Fiche produit --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
        <div class="grid grid-cols-1 sm:grid-cols-[5rem_minmax(0,1fr)] gap-3">
            @if($galleryImages->count() > 1)
                <div class="order-2 sm:order-1 flex gap-2 overflow-x-auto sm:max-h-[52rem] sm:flex-col sm:overflow-x-hidden sm:overflow-y-auto">
                    @foreach($galleryImages as $image)
                        <button type="button"
                                wire:key="product-image-thumbnail-{{ $image['id'] }}"
                                wire:click="selectMedia({{ $image['id'] }})"
                                aria-label="Afficher la photo {{ $loop->iteration }} de {{ $product->name }}"
                                aria-pressed="{{ $selectedImage && $selectedImage['id'] === $image['id'] ? 'true' : 'false' }}"
                                @class([
                                    'w-16 shrink-0 aspect-[3/4] overflow-hidden border bg-white',
                                    'border-[#C5A059] ring-1 ring-[#C5A059]' => $selectedImage && $selectedImage['id'] === $image['id'],
                                    'border-stone-200' => ! $selectedImage || $selectedImage['id'] !== $image['id'],
                                ])>
                            <img src="{{ $image['url'] }}" alt="" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="order-1 aspect-[3/4] overflow-hidden border border-stone-200 bg-stone-100 {{ $galleryImages->count() > 1 ? 'sm:col-start-2' : 'sm:col-span-2' }}">
                @if($selectedImage)
                    <img wire:key="product-main-image-{{ $selectedImage['id'] }}"
                         src="{{ $selectedImage['url'] }}"
                         alt="{{ $product->name }}"
                         class="w-full h-full object-cover">
                @else
                    <div class="flex w-full h-full items-center justify-center text-sm text-stone-500">
                        Aucune photo disponible
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <div>
                <p class="text-[11px] uppercase tracking-[0.14em] text-stone-500">
                    {{ $product->category?->name ?? 'Collection' }}
                </p>
                <h1 class="font-serif text-3xl text-stone-950 mt-1">{{ $product->name }}</h1>
                @php
                    $displayType = $transactionType === 'rent' && ! is_null($product->price_rent) ? 'rent' : 'sale';
                    $regularPrice = $product->basePriceFor($displayType);
                    $promotion = $product->currentPromotion();
                @endphp
                <div class="mt-2 flex flex-wrap items-baseline gap-2">
                    @if($promotion && $regularPrice !== null && $this->unitPrice < $regularPrice)
                        <span class="text-sm text-stone-400 line-through">
                            {{ number_format($regularPrice, 0, ',', ' ') }} {{ $currency }}
                        </span>
                    @endif
                    <p class="text-lg font-semibold text-stone-900">
                        {{ number_format($this->unitPrice, 0, ',', ' ') }} {{ $currency }}
                    </p>
                    @if($promotion && $regularPrice !== null && $this->unitPrice < $regularPrice)
                        <span class="bg-red-700 px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-white">
                            -{{ rtrim(rtrim(number_format((float) $promotion->discount_percentage, 2, '.', ''), '0'), '.') }} %
                        </span>
                    @endif
                </div>
                @if($enableSale && $enableRental
                    && $product->is_available_sale && ! is_null($product->price_sale)
                    && $product->is_available_rent && ! is_null($product->price_rent))
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" wire:click="$set('transactionType', 'sale')"
                                aria-pressed="{{ $transactionType === 'sale' ? 'true' : 'false' }}"
                                @class([
                                    'border px-3 py-2 text-xs font-medium uppercase tracking-wider transition',
                                    'border-stone-950 bg-stone-950 text-white' => $transactionType === 'sale',
                                    'border-stone-300 text-stone-700 hover:border-stone-500' => $transactionType !== 'sale',
                                ])>
                            Vente
                        </button>
                        <button type="button" wire:click="$set('transactionType', 'rent')"
                                aria-pressed="{{ $transactionType === 'rent' ? 'true' : 'false' }}"
                                @class([
                                    'border px-3 py-2 text-xs font-medium uppercase tracking-wider transition',
                                    'border-stone-950 bg-stone-950 text-white' => $transactionType === 'rent',
                                    'border-stone-300 text-stone-700 hover:border-stone-500' => $transactionType !== 'rent',
                                ])>
                            Location
                        </button>
                    </div>
                @endif
            </div>

            @if($specifications !== [])
                <section class="border-t border-stone-200 pt-5">
                    <h2 class="text-sm font-semibold uppercase tracking-[0.12em] text-stone-900">
                        Caractéristiques
                    </h2>
                    <dl class="mt-3 divide-y divide-stone-200 border-y border-stone-200">
                        @foreach($specifications as $label => $value)
                            <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-4 py-2.5 text-sm">
                                <dt class="text-stone-500">{{ $label }}</dt>
                                <dd class="text-stone-900">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if(filled($product->description))
                <section>
                    <h2 class="text-sm font-semibold uppercase tracking-[0.12em] text-stone-900">
                        Description
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-stone-600">{{ $product->description }}</p>
                </section>
            @endif

            @if(session('cart_added'))
                <div class="border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs text-emerald-800">
                    {{ session('cart_added') }}
                </div>
            @endif

            {{-- Ajout au panier & WhatsApp (grisés pour l'admin) --}}
            <div class="flex flex-wrap items-center gap-3">
                <button type="button"
                        wire:click="addToCart"
                        @disabled($isAdmin)
                        @class([
                            'text-xs uppercase tracking-wider font-semibold px-6 py-3 transition',
                            'bg-stone-300 text-stone-500 cursor-not-allowed opacity-70' => $isAdmin,
                            'bg-[#1A1A1A] hover:bg-[#C5A059] text-white' => ! $isAdmin,
                        ])>
                    {{ $isAdmin ? 'Panier réservé aux clients' : 'Ajouter au panier' }}
                </button>

                @if($this->whatsappUrl)
                    @if($isAdmin)
                        <span aria-disabled="true"
                              class="border border-stone-300 bg-stone-100 text-stone-400 text-xs uppercase tracking-wider font-semibold px-5 py-3 cursor-not-allowed opacity-70">
                            WhatsApp désactivé (admin)
                        </span>
                    @else
                        <a href="{{ $this->whatsappUrl }}" target="_blank"
                           class="border border-[#C5A059] text-[#C5A059] hover:bg-[#C5A059] hover:text-white text-xs uppercase tracking-wider font-semibold px-5 py-3 transition">
                            WhatsApp
                        </a>
                    @endif
                @endif
            </div>

            {{-- Onglets d'actions client --}}
            <div class="border-t border-stone-200 pt-6 space-y-5">
                <div class="flex flex-wrap gap-2 text-xs uppercase tracking-wider">
                    <button type="button" wire:click="$set('activeTab', 'order')"
                            class="px-3.5 py-2 border {{ $activeTab === 'order' ? 'bg-stone-900 text-white border-stone-900' : 'border-stone-300 text-stone-700' }}">
                        Commande rapide
                    </button>
                    @if($enableAppointments)
                        <button type="button" wire:click="$set('activeTab', 'appointment')"
                                class="px-3.5 py-2 border {{ $activeTab === 'appointment' ? 'bg-stone-900 text-white border-stone-900' : 'border-stone-300 text-stone-700' }}">
                            RDV essayage
                        </button>
                    @endif
                    @if($enableCustomRequests)
                        <button type="button" wire:click="$set('activeTab', 'custom')"
                                class="px-3.5 py-2 border {{ $activeTab === 'custom' ? 'bg-stone-900 text-white border-stone-900' : 'border-stone-300 text-stone-700' }}">
                            Sur-mesure
                        </button>
                    @endif
                </div>

                @if($activeTab === 'order')
                    <form wire:submit="submitOrder" class="space-y-3 border border-stone-200 bg-white p-5">
                        <input type="text" wire:model="customerName" placeholder="Nom complet *" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        <input type="text" wire:model="customerPhone" placeholder="Téléphone *" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        <input type="email" wire:model="customerEmail" placeholder="E-mail" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        <textarea wire:model="notes" rows="2" placeholder="Notes" @disabled($isAdmin)
                                  class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400"></textarea>

                        @guest
                            <a href="{{ route('login') }}" class="inline-block bg-[#1A1A1A] text-white text-xs uppercase px-5 py-2.5">
                                Se connecter pour commander
                            </a>
                        @else
                            <button type="submit" @disabled($isAdmin)
                                    @class([
                                        'text-xs uppercase tracking-wider font-semibold px-5 py-2.5 transition',
                                        'bg-stone-300 text-stone-500 cursor-not-allowed opacity-70' => $isAdmin,
                                        'bg-[#1A1A1A] hover:bg-[#C5A059] text-white' => ! $isAdmin,
                                    ])>
                                {{ $isAdmin ? 'Commande réservée aux clients' : 'Valider la commande' }}
                            </button>
                        @endguest
                    </form>
                @endif

                @if($activeTab === 'appointment' && $enableAppointments)
                    <form wire:submit="submitAppointment" class="space-y-3 border border-stone-200 bg-white p-5">
                        <input type="text" wire:model="customerName" placeholder="Nom complet *" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        <input type="text" wire:model="customerPhone" placeholder="Téléphone *" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        <div class="grid grid-cols-2 gap-3">
                            <input type="date" wire:model="appointmentDate" @disabled($isAdmin)
                                   class="border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                            <input type="time" wire:model="appointmentTime" @disabled($isAdmin)
                                   class="border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        </div>
                        <textarea wire:model="appointmentNotes" rows="2" placeholder="Précisions essayage" @disabled($isAdmin)
                                  class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400"></textarea>

                        @guest
                            <a href="{{ route('login') }}" class="inline-block bg-[#1A1A1A] text-white text-xs uppercase px-5 py-2.5">
                                Se connecter pour réserver
                            </a>
                        @else
                            <button type="submit" @disabled($isAdmin)
                                    @class([
                                        'text-xs uppercase tracking-wider font-semibold px-5 py-2.5 transition',
                                        'bg-stone-300 text-stone-500 cursor-not-allowed opacity-70' => $isAdmin,
                                        'bg-[#1A1A1A] hover:bg-[#C5A059] text-white' => ! $isAdmin,
                                    ])>
                                {{ $isAdmin ? 'RDV réservé aux clients' : 'Réserver le rendez-vous' }}
                            </button>
                        @endguest
                    </form>
                @endif

                @if($activeTab === 'custom' && $enableCustomRequests)
                    <form wire:submit="submitCustomRequest" class="space-y-3 border border-stone-200 bg-white p-5">
                        <input type="text" wire:model="customerName" placeholder="Nom complet *" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        <input type="text" wire:model="customerPhone" placeholder="Téléphone *" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        <input type="date" wire:model="eventDate" @disabled($isAdmin)
                               class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                        <textarea wire:model="customDescription" rows="3" placeholder="Description du modèle souhaité *" @disabled($isAdmin)
                                  class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400"></textarea>
                        <input type="file" wire:model="reference_model_upload" @disabled($isAdmin)
                               class="w-full text-xs disabled:opacity-50">

                        @guest
                            <a href="{{ route('login') }}" class="inline-block bg-[#1A1A1A] text-white text-xs uppercase px-5 py-2.5">
                                Se connecter pour envoyer
                            </a>
                        @else
                            <button type="submit" @disabled($isAdmin)
                                    @class([
                                        'text-xs uppercase tracking-wider font-semibold px-5 py-2.5 transition',
                                        'bg-stone-300 text-stone-500 cursor-not-allowed opacity-70' => $isAdmin,
                                        'bg-[#1A1A1A] hover:bg-[#C5A059] text-white' => ! $isAdmin,
                                    ])>
                                {{ $isAdmin ? 'Sur-mesure réservé aux clients' : 'Envoyer la demande sur-mesure' }}
                            </button>
                        @endguest
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Avis boutique --}}
    <div class="border-t border-stone-200 pt-8 space-y-5">
        <h2 class="font-serif text-2xl text-stone-950">
            Avis clients @if($storeReviewAvg) ({{ $storeReviewAvg }}/5) @endif
        </h2>

        <div class="space-y-3">
            @foreach($storeReviews as $review)
                <div class="border border-stone-200 bg-white p-4 text-xs">
                    <div class="flex justify-between font-semibold text-stone-900">
                        <span>{{ $review->author_name }}</span>
                        <span>{{ $review->rating }} / 5</span>
                    </div>
                    <p class="text-stone-600 mt-1">{{ $review->comment }}</p>
                </div>
            @endforeach
        </div>

        <form wire:submit="submitStoreReview" class="border border-stone-200 bg-white p-5 space-y-3 max-w-xl">
            <input type="text" wire:model="reviewAuthor" placeholder="Votre nom *" @disabled($isAdmin)
                   class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
            <select wire:model="reviewRating" @disabled($isAdmin)
                    class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400">
                <option value="5">5 / 5 — Excellent</option>
                <option value="4">4 / 5 — Très bien</option>
                <option value="3">3 / 5 — Bien</option>
                <option value="2">2 / 5 — Moyen</option>
                <option value="1">1 / 5 — Décevant</option>
            </select>
            <textarea wire:model="reviewComment" rows="3" placeholder="Votre avis sur la boutique *" @disabled($isAdmin)
                      class="w-full border border-stone-200 px-3 py-2 text-xs disabled:bg-stone-100 disabled:text-stone-400"></textarea>

            @guest
                <a href="{{ route('login') }}" class="inline-block bg-[#1A1A1A] text-white text-xs uppercase px-4 py-2.5">
                    Se connecter pour publier un avis
                </a>
            @else
                <button type="submit" @disabled($isAdmin)
                        @class([
                            'text-xs uppercase tracking-wider font-semibold px-5 py-2.5 transition',
                            'bg-stone-300 text-stone-500 cursor-not-allowed opacity-70' => $isAdmin,
                            'bg-[#1A1A1A] hover:bg-[#C5A059] text-white' => ! $isAdmin,
                        ])>
                    {{ $isAdmin ? 'Avis réservé aux clients' : 'Publier mon avis' }}
                </button>
            @endguest
        </form>
    </div>
</div>
