<div class="bg-white pb-16" x-data="{ tab: 'details', zoomOpen: false, sizeGuideOpen: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-14">

        {{-- Fil d'Ariane sobre --}}
        <nav class="text-[11px] uppercase tracking-[0.12em] text-stone-400 flex items-center gap-2 flex-wrap">
            <a href="{{ route('home') }}" class="hover:text-stone-900">Nouveautés</a>
            <span>/</span>
            @if($product->category)
                <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="hover:text-stone-900">
                    {{ $product->category->name }}
                </a>
                <span>/</span>
            @endif
            <span class="text-stone-800 font-medium truncate">{{ $product->name }}</span>
        </nav>

        {{-- Bloc principal : Galerie gauche (7 cols) + Achat/Mesures droite (5 cols) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

            {{-- Galerie style Missacc : miniatures verticales + visuel 3:4 --}}
            <div class="lg:col-span-7 flex flex-col-reverse sm:flex-row gap-3.5">
                @if($product->media->count() > 1)
                    <div class="flex sm:flex-col gap-2.5 overflow-x-auto sm:overflow-visible sm:w-20 shrink-0">
                        @foreach($product->media as $media)
                            <button type="button"
                                    wire:click="selectImage('{{ $media->file_path }}')"
                                    class="w-16 sm:w-full aspect-[3/4] border overflow-hidden shrink-0 transition {{ $activeImage === $media->file_path ? 'border-stone-950 ring-1 ring-stone-950' : 'border-stone-200 opacity-75 hover:opacity-100' }}">
                                <img src="{{ asset('storage/' . ltrim($media->file_path, '/')) }}"
                                     alt="{{ $product->name }}"
                                     class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="flex-1 relative aspect-[3/4] bg-stone-100 overflow-hidden group">
                    @if(filled($activeImage))
                        <img src="{{ asset('storage/' . ltrim($activeImage, '/')) }}"
                             alt="{{ $product->name }}"
                             @click="zoomOpen = true"
                             class="w-full h-full object-cover cursor-zoom-in group-hover:scale-[1.02] transition duration-500">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center p-8 text-center bg-gradient-to-b from-stone-100 to-stone-200/80">
                            <span class="text-[10px] uppercase tracking-[0.22em] text-stone-400 mb-2">
                                {{ $product->category->name ?? 'Collection' }}
                            </span>
                            <span class="font-serif text-2xl text-stone-800">{{ $product->name }}</span>
                        </div>
                    @endif

                    @if($product->is_featured)
                        <span class="absolute top-3 left-3 bg-[#1A1A1A] text-white text-[10px] uppercase tracking-[0.16em] px-2.5 py-1">
                            Coup de cœur
                        </span>
                    @endif

                    @if(filled($activeImage))
                        <button type="button"
                                @click="zoomOpen = true"
                                class="absolute bottom-3 right-3 bg-white/95 border border-stone-200 px-3 py-1.5 text-[10px] uppercase tracking-[0.14em] text-stone-800 hover:bg-stone-950 hover:text-white transition">
                            Agrandir
                        </button>
                    @endif
                </div>
            </div>

            {{-- Colonne droite : Infos, variantes, sur-mesure, panier & WhatsApp --}}
            <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-28">
                <div class="border-b border-stone-200 pb-4 space-y-2">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-[11px] uppercase tracking-[0.18em] text-[#C5A059] font-semibold">
                            {{ $product->category->name ?? 'Création' }}
                        </span>
                        @if($product->sku)
                            <span class="text-[11px] font-mono text-stone-400">Réf. {{ $product->sku }}</span>
                        @endif
                    </div>

                    <h1 class="font-serif text-2xl sm:text-3xl text-stone-950 leading-snug">
                        {{ $product->name }}
                    </h1>

                    {{-- Affichage tarif vente / location --}}
                    <div class="flex items-baseline gap-3 pt-1">
                        @if($purchaseMode === 'rent' && !is_null($product->price_rent))
                            <span class="text-xl font-bold text-stone-950">
                                {{ number_format((float) $product->price_rent, 0, ',', ' ') }} {{ $currency }}
                            </span>
                            <span class="text-xs text-stone-500">Location</span>
                        @elseif(!is_null($product->price_sale))
                            <span class="text-xl font-bold text-stone-950">
                                {{ number_format((float) $product->price_sale, 0, ',', ' ') }} {{ $currency }}
                            </span>
                            <span class="text-xs text-stone-500">Achat</span>
                        @elseif(!is_null($product->price_rent))
                            <span class="text-xl font-bold text-stone-950">
                                {{ number_format((float) $product->price_rent, 0, ',', ' ') }} {{ $currency }}
                            </span>
                            <span class="text-xs text-stone-500">Location</span>
                        @endif
                    </div>
                </div>

                {{-- Mode Achat / Location si les deux existent --}}
                @if(!is_null($product->price_sale) && !is_null($product->price_rent))
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button"
                                wire:click="$set('purchaseMode', 'sale')"
                                class="py-2 text-xs uppercase tracking-[0.12em] border transition {{ $purchaseMode === 'sale' ? 'bg-[#1A1A1A] text-white border-[#1A1A1A] font-semibold' : 'bg-white text-stone-700 border-stone-200 hover:border-stone-500' }}">
                            Achat · {{ number_format((float) $product->price_sale, 0, ',', ' ') }} {{ $currency }}
                        </button>
                        <button type="button"
                                wire:click="$set('purchaseMode', 'rent')"
                                class="py-2 text-xs uppercase tracking-[0.12em] border transition {{ $purchaseMode === 'rent' ? 'bg-[#1A1A1A] text-white border-[#1A1A1A] font-semibold' : 'bg-white text-stone-700 border-stone-200 hover:border-stone-500' }}">
                            Location · {{ number_format((float) $product->price_rent, 0, ',', ' ') }} {{ $currency }}
                        </button>
                    </div>
                @endif

                {{-- Couleur --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="uppercase tracking-[0.12em] font-semibold text-stone-800">Couleur</span>
                        <span class="text-stone-500">{{ $selectedColor ?: 'À préciser' }}</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($colorOptions as $color)
                            <button type="button"
                                    wire:click="$set('selectedColor', '{{ $color }}')"
                                    class="px-3 py-1.5 text-xs border transition {{ $selectedColor === $color ? 'border-stone-950 bg-stone-950 text-white font-medium' : 'border-stone-200 text-stone-700 hover:border-stone-500' }}">
                                {{ $color }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Taille + Guide des tailles --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="uppercase tracking-[0.12em] font-semibold text-stone-800">Taille</span>
                        <button type="button"
                                @click="sizeGuideOpen = !sizeGuideOpen"
                                class="text-[11px] underline text-stone-500 hover:text-stone-950">
                            Guide des tailles
                        </button>
                    </div>

                    <div class="grid grid-cols-4 sm:grid-cols-7 gap-1.5">
                        @foreach($sizes as $size)
                            <button type="button"
                                    wire:click="$set('selectedSize', '{{ $size }}')"
                                    class="py-2 text-xs border transition {{ ! $isCustomMeasure && $selectedSize === $size ? 'border-stone-950 bg-stone-950 text-white font-semibold' : 'border-stone-200 text-stone-800 hover:border-stone-500' }}">
                                {{ $size }}
                            </button>
                        @endforeach
                    </div>

                    <div x-show="sizeGuideOpen" x-cloak class="bg-[#FAF8F5] border border-stone-200 p-3 text-[11px] text-stone-600 space-y-1">
                        <p class="font-semibold text-stone-900">Repères indicatifs (cm)</p>
                        <p>36 : Poitrine 84 · Taille 66 · Hanches 92</p>
                        <p>38 : Poitrine 88 · Taille 70 · Hanches 96</p>
                        <p>40 : Poitrine 92 · Taille 74 · Hanches 100</p>
                        <p>42 : Poitrine 96 · Taille 78 · Hanches 104</p>
                    </div>
                </div>

                {{-- Option Sur-Mesure --}}
                <div class="border border-stone-200 bg-[#FAF8F5] p-4 space-y-3">
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="text-xs font-semibold uppercase tracking-[0.1em] text-stone-900">
                            Confection / Ajustement sur-mesure
                        </span>
                        <input type="checkbox" wire:model.live="isCustomMeasure" class="rounded border-stone-300">
                    </label>

                    @if($isCustomMeasure)
                        <div class="grid grid-cols-2 gap-2.5 pt-1">
                            <div>
                                <label class="block text-[10px] uppercase text-stone-500 mb-1">Poitrine (cm)</label>
                                <input type="number" step="0.5" wire:model="bust" placeholder="88"
                                       class="w-full bg-white border border-stone-200 px-2.5 py-1.5 text-xs">
                                @error('bust') <p class="text-[10px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-stone-500 mb-1">Taille (cm)</label>
                                <input type="number" step="0.5" wire:model="waist" placeholder="70"
                                       class="w-full bg-white border border-stone-200 px-2.5 py-1.5 text-xs">
                                @error('waist') <p class="text-[10px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-stone-500 mb-1">Hanches (cm)</label>
                                <input type="number" step="0.5" wire:model="hips" placeholder="96"
                                       class="w-full bg-white border border-stone-200 px-2.5 py-1.5 text-xs">
                                @error('hips') <p class="text-[10px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-stone-500 mb-1">Hauteur totale (cm)</label>
                                <input type="number" step="0.5" wire:model="height" placeholder="168"
                                       class="w-full bg-white border border-stone-200 px-2.5 py-1.5 text-xs">
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] uppercase text-stone-500 mb-1">Date de l'événement</label>
                            <input type="date" wire:model="eventDate"
                                   class="w-full bg-white border border-stone-200 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] uppercase text-stone-500 mb-1">Note / Retouche</label>
                            <input type="text" wire:model="notes" placeholder="Ex: Essayage samedi"
                                   class="w-full bg-white border border-stone-200 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>
                </div>

                {{-- Quantité + Boutons d'action --}}
                <div class="space-y-2.5">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center border border-stone-300 h-11">
                            <button type="button" wire:click="$set('quantity', max(1, $quantity - 1))" class="px-3 text-sm text-stone-700 hover:bg-stone-100 h-full">&minus;</button>
                            <span class="px-3 text-xs font-semibold text-stone-900">{{ $quantity }}</span>
                            <button type="button" wire:click="$set('quantity', min(20, $quantity + 1))" class="px-3 text-sm text-stone-700 hover:bg-stone-100 h-full">+</button>
                        </div>

                        <button type="button"
                                wire:click="addToCart"
                                class="flex-1 h-11 bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.16em] font-semibold transition">
                            Ajouter au panier
                        </button>
                    </div>

                    @if($this->whatsappUrl)
                        <a href="{{ $this->whatsappUrl }}" target="_blank"
                           class="w-full h-11 border border-[#C5A059] text-[#1A1A1A] hover:bg-[#C5A059] hover:text-white text-xs uppercase tracking-[0.14em] font-semibold flex items-center justify-center transition">
                            Commander / Réserver sur WhatsApp
                        </a>
                    @endif

                    @if($feedbackMessage !== '')
                        <div class="flex items-center justify-between bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-2.5 text-xs">
                            <span>{{ $feedbackMessage }}</span>
                            <a href="{{ route('cart.index') }}" class="font-semibold underline">Voir le panier</a>
                        </div>
                    @endif
                </div>

                {{-- Onglets éditoriaux --}}
                <div class="border-t border-stone-200 pt-4">
                    <div class="flex gap-5 border-b border-stone-100 pb-2 text-xs uppercase tracking-[0.1em]">
                        <button type="button" @click="tab = 'details'"
                                :class="tab === 'details' ? 'text-stone-950 font-semibold border-b-2 border-stone-950 pb-2 -mb-[9px]' : 'text-stone-400'">
                            Description
                        </button>
                        <button type="button" @click="tab = 'fitting'"
                                :class="tab === 'fitting' ? 'text-stone-950 font-semibold border-b-2 border-stone-950 pb-2 -mb-[9px]' : 'text-stone-400'">
                            Essayage &amp; Service
                        </button>
                    </div>

                    <div x-show="tab === 'details'" class="pt-3 text-xs text-stone-600 leading-relaxed space-y-2">
                        <p>{{ $product->description ?: 'Pièce confectionnée avec soin pour sublimer vos cérémonies et grands événements.' }}</p>
                        @if(!empty($attributes))
                            <ul class="space-y-1 pt-1 text-[11px] text-stone-500">
                                @foreach($attributes as $k => $v)
                                    <li>
                                        <span class="capitalize font-medium text-stone-700">{{ str_replace('_', ' ', $k) }} :</span>
                                        {{ is_array($v) ? implode(', ', $v) : $v }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div x-show="tab === 'fitting'" x-cloak class="pt-3 text-xs text-stone-600 leading-relaxed space-y-1.5">
                        <p>Prise de mesures et essayage possibles en showroom sur rendez-vous.</p>
                        <p>Retouches et délais confirmés directement avec notre atelier avant validation finale.</p>
                    </div>
                </div>
            </div>

        </div>

        {{-- Vous aimerez aussi (4 colonnes) --}}
        @if($relatedProducts->isNotEmpty())
            <section class="border-t border-stone-200 pt-10 space-y-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-serif text-xl sm:text-2xl text-stone-950">Vous aimerez aussi</h2>
                    <a href="{{ route('home') }}" class="text-xs uppercase tracking-[0.12em] text-stone-600 hover:text-stone-950">
                        Tout voir &rsaquo;
                    </a>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                    @foreach($relatedProducts as $rel)
                        @php $relMedia = $rel->primaryMedia ?? $rel->media->first(); @endphp
                        <a href="{{ route('product.show', $rel->slug) }}" class="group block space-y-2">
                            <div class="aspect-[3/4] bg-stone-100 overflow-hidden">
                                @if($relMedia && filled($relMedia->file_path))
                                    <img src="{{ asset('storage/' . ltrim($relMedia->file_path, '/')) }}"
                                         alt="{{ $rel->name }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                @else
                                    <div class="w-full h-full flex items-center justify-center p-4 text-center font-serif text-stone-700">
                                        {{ $rel->name }}
                                    </div>
                                @endif
                            </div>
                            <div class="text-xs font-medium text-stone-900 truncate">{{ $rel->name }}</div>
                            @if(!is_null($rel->price_sale))
                                <div class="text-xs font-semibold text-stone-700">
                                    {{ number_format((float) $rel->price_sale, 0, ',', ' ') }} {{ $currency }}
                                </div>
                            @elseif(!is_null($rel->price_rent))
                                <div class="text-xs font-semibold text-stone-700">
                                    {{ number_format((float) $rel->price_rent, 0, ',', ' ') }} {{ $currency }}
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

    </div>

    {{-- Lightbox plein écran --}}
    <div x-show="zoomOpen"
         x-cloak
         @click.self="zoomOpen = false"
         class="fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-4">
        <button type="button"
                @click="zoomOpen = false"
                class="absolute top-5 right-5 text-white text-2xl leading-none px-2">
            &times;
        </button>
        @if(filled($activeImage))
            <img src="{{ asset('storage/' . ltrim($activeImage, '/')) }}"
                 alt="{{ $product->name }}"
                 class="max-h-[90vh] max-w-full object-contain">
        @endif
    </div>
</div>
