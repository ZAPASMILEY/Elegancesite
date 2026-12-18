<div class="{{ $isWeddingGuestCategory ? 'max-w-[1680px] px-3 sm:px-4 lg:px-5' : 'max-w-[1440px] px-4 sm:px-6 lg:px-8' }} mx-auto py-6 space-y-5">

    @if($isHomePage && $homeCollections->isNotEmpty())
        @php
            $heroFallbackProduct = $homeCollections->first()?->first();
        @endphp

        <section class="-mx-4 -mt-6 overflow-hidden bg-stone-900 sm:-mx-6 sm:mt-0 lg:-mx-8">
            <div
                x-data="{
                    activeSlide: 0,
                    slideCount: {{ $homeHeroSlides->count() }},
                    timer: null,
                    lastPointerType: null,
                    autoplayEnabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                    start() {
                        if (this.autoplayEnabled && this.slideCount > 1 && this.timer === null) {
                            this.timer = window.setInterval(() => this.next(), 5000);
                        }
                    },
                    pause() {
                        if (this.timer !== null) {
                            window.clearInterval(this.timer);
                            this.timer = null;
                        }
                    },
                    resume() {
                        this.start();
                    },
                    next() {
                        this.activeSlide = (this.activeSlide + 1) % this.slideCount;
                    },
                    previous() {
                        this.activeSlide = (this.activeSlide - 1 + this.slideCount) % this.slideCount;
                    },
                    select(index) {
                        this.activeSlide = index;
                    },
                    destroy() {
                        this.pause();
                    }
                }"
                x-init="start()"
                @pointerenter="if ($event.pointerType === 'mouse') pause()"
                @pointerleave="if ($event.pointerType === 'mouse') resume()"
                @pointerdown="lastPointerType = $event.pointerType"
                @pointerup="lastPointerType = null"
                @pointercancel="lastPointerType = null"
                @focusin="if (lastPointerType === null || lastPointerType === 'mouse') pause()"
                @focusout="$nextTick(() => { if (!$el.contains(document.activeElement)) resume() })"
                role="region"
                aria-label="Diaporama des nouveautés"
                aria-roledescription="carrousel"
                class="relative aspect-[4/5] w-full sm:aspect-[16/7] lg:aspect-[2.7/1]"
            >
                @forelse($homeHeroSlides as $slide)
                    @php
                        $heroProduct = $slide['product'];
                        $heroImagePath = ltrim($slide['media']->file_path, '/');
                        $heroImageUrl = \Illuminate\Support\Str::startsWith($heroImagePath, ['http://', 'https://'])
                            ? $heroImagePath
                            : asset('storage/'.preg_replace('#^(public/|storage/)#', '', $heroImagePath));
                    @endphp
                    <div
                        x-show="activeSlide === {{ $loop->index }}"
                        x-transition.opacity.duration.700ms
                        :aria-hidden="activeSlide !== {{ $loop->index }}"
                        role="group"
                        aria-roledescription="diapositive"
                        aria-label="Diapositive {{ $loop->iteration }} sur {{ $homeHeroSlides->count() }} : {{ $heroProduct->name }}"
                        @if(! $loop->first) style="display: none;" @endif
                        class="absolute inset-0"
                    >
                        <img src="{{ $heroImageUrl }}" alt="{{ $heroProduct->name }}"
                             @if($loop->first) fetchpriority="high" @else loading="lazy" @endif
                             class="h-full w-full object-cover object-center lg:object-contain">
                    </div>
                @empty
                    <div class="absolute inset-0 flex items-center justify-center bg-[#FCF2E6] px-6 text-center font-serif text-2xl text-stone-800">
                        {{ $heroFallbackProduct?->name ?? 'Élégance Noce' }}
                    </div>
                @endforelse
                <div class="absolute inset-0 bg-gradient-to-t from-stone-950/85 via-stone-950/20 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 z-10 flex flex-col items-start gap-3 px-6 pb-7 pr-16 text-white sm:px-10 sm:pb-10 sm:pr-20 lg:px-16 lg:pb-14">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-white/85">Élégance Noce · Nouvelle collection</p>
                    <h1 class="font-serif text-4xl leading-tight sm:text-5xl lg:text-6xl">Nouveautés</h1>
                    <p class="max-w-xl text-sm text-white/90 sm:text-base">Une robe pour les grands moments. Découvrez nos nouvelles créations de mariage, cérémonie et soirée.</p>
                    <a href="#collections"
                       class="inline-flex items-center gap-2 border border-white/80 px-4 py-2.5 text-[11px] font-medium uppercase tracking-[0.12em] transition hover:bg-white hover:text-stone-900">
                        Explorer les collections
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
                @if($homeHeroSlides->count() > 1)
                    <button type="button" @click="previous()" aria-label="Diapositive précédente"
                            class="absolute left-3 top-1/2 z-20 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-stone-900 shadow transition hover:bg-white sm:left-5 sm:h-11 sm:w-11">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
                        </svg>
                    </button>
                    <button type="button" @click="next()" aria-label="Diapositive suivante"
                            class="absolute right-3 top-1/2 z-20 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-stone-900 shadow transition hover:bg-white sm:right-5 sm:h-11 sm:w-11">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                        </svg>
                    </button>
                    <div class="absolute bottom-4 right-4 z-20 flex items-center gap-2 sm:bottom-6 sm:right-6">
                        @foreach($homeHeroSlides as $slide)
                            <button type="button"
                                    @click="select({{ $loop->index }})"
                                    :aria-pressed="activeSlide === {{ $loop->index }}"
                                    aria-label="Afficher la photo {{ $loop->iteration }}"
                                    class="h-2.5 w-2.5 rounded-full border border-white transition"
                                    :class="activeSlide === {{ $loop->index }} ? 'bg-white' : 'bg-white/35'">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section id="collections" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 class="font-serif text-xl text-stone-950 sm:text-2xl">Explorer nos collections</h2>
                <p class="text-xs text-stone-500">Les dernières créations, classées par occasion.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5">
                @foreach($categories as $category)
                    @php
                        $collectionProducts = $homeCollections->get($category->id);
                        $collectionProduct = $collectionProducts?->first();
                        $collectionMedia = $collectionProduct?->media->firstWhere('is_primary', true)
                            ?? $collectionProduct?->media->first();
                        $collectionImageUrl = null;

                        if ($collectionMedia && filled($collectionMedia->file_path)) {
                            $collectionImagePath = ltrim($collectionMedia->file_path, '/');
                            $collectionImageUrl = \Illuminate\Support\Str::startsWith($collectionImagePath, ['http://', 'https://'])
                                ? $collectionImagePath
                                : asset('storage/'.preg_replace('#^(public/|storage/)#', '', $collectionImagePath));
                        }
                    @endphp

                    @if($collectionProduct)
                        <a href="{{ route('category.show', $category->slug) }}"
                           class="group block overflow-hidden border border-stone-200/80 bg-white">
                            <div class="aspect-[4/5] overflow-hidden bg-[#FCF2E6]">
                                @if($collectionImageUrl)
                                    <img src="{{ $collectionImageUrl }}" alt="{{ $category->name }}"
                                         loading="lazy"
                                         class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                                @else
                                    <div class="flex h-full items-center justify-center px-3 text-center font-serif text-lg text-stone-700">
                                        {{ $category->name }}
                                    </div>
                                @endif
                            </div>
                            <span class="block px-2 py-2 text-center text-[10px] font-medium uppercase tracking-[0.1em] text-stone-700 sm:text-xs">
                                {{ $category->name }}
                            </span>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- Bandeau pills de catégories --}}
    @if(! $isHomePage && ! $isWeddingGuestCategory)
        <div class="flex items-center gap-2 overflow-x-auto border-b border-stone-200 pb-2 text-xs">
            <a href="{{ route('home') }}"
               class="whitespace-nowrap rounded-full border px-3.5 py-1.5 transition {{ is_null($activeCategory) ? 'border-[#1A1A1A] bg-[#1A1A1A] text-white' : 'border-stone-300 bg-white text-stone-700 hover:border-[#C5A059]' }}">
                Tout voir
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('category.show', $cat->slug) }}"
                   class="whitespace-nowrap rounded-full border px-3.5 py-1.5 transition {{ $activeCategory?->id === $cat->id ? 'border-[#C5A059] bg-[#C5A059] font-medium text-white' : 'border-stone-300 bg-white text-stone-700 hover:border-[#C5A059]' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>
    @endif

    @if(! $isHomePage)
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-stone-100 pb-3">
            <div>
                @unless($isWeddingGuestCategory)
                    <p class="text-[11px] uppercase tracking-[0.16em] text-stone-400">
                        Accueil {{ $activeCategory ? ' / ' . $activeCategory->name : '' }}
                    </p>
                @endunless
                <h1 class="mt-0.5 text-stone-950 {{ $isWeddingGuestCategory ? 'font-sans text-sm font-semibold uppercase tracking-[0.08em]' : 'font-serif text-2xl sm:text-3xl' }}">
                    {{ $catalogHeading }}
                    <span class="ml-2 font-sans text-sm font-normal text-stone-400">({{ $products->total() }} Articles)</span>
                </h1>
                @if($activeCategory?->description)
                    <p class="mt-1 max-w-2xl text-xs text-stone-500">{{ $activeCategory->description }}</p>
                @endif
            </div>

            <div class="flex items-center gap-3 text-xs">
                <label class="text-stone-500">Trier par :</label>
                <select wire:model.live="sort"
                        class="border border-stone-300 bg-white px-3 py-1.5 text-xs text-stone-800 focus:border-[#C5A059] focus:outline-none">
                    <option value="featured">Mise en avant</option>
                    <option value="newest">Nouveautés</option>
                    <option value="price_asc">Prix croissant</option>
                    <option value="price_desc">Prix décroissant</option>
                </select>
            </div>
        </div>
    @endif

    @if(! $isHomePage && $availableColors->isNotEmpty())
        <div class="flex items-start justify-start gap-4 overflow-x-auto border-y border-stone-100 py-3 sm:justify-center sm:gap-6">
            @foreach($availableColors as $color)
                <label wire:key="catalog-color-{{ $loop->index }}"
                       class="relative flex shrink-0 cursor-pointer flex-col items-center gap-1 text-[9px] uppercase tracking-wide text-stone-500">
                    <input type="checkbox"
                           value="{{ $color }}"
                           wire:model.live="selectedColors"
                           @checked(in_array($color, $selectedColors, true))
                           aria-label="Filtrer par couleur : {{ $color }}"
                           class="peer sr-only">
                    <span class="h-7 w-7 rounded-full border border-stone-300 peer-checked:ring-2 peer-checked:ring-[#C5A059] peer-checked:ring-offset-2 sm:h-8 sm:w-8"
                          style="background: {{ $colorSwatches[$color] ?? '#e7e5e4' }}"></span>
                    <span class="max-w-14 truncate">{{ $color }}</span>
                </label>
            @endforeach
        </div>
    @endif

    @unless($isHomePage)
        <details class="group w-full border border-stone-200 bg-white text-xs">
            <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 font-semibold uppercase tracking-[0.12em] text-stone-900">
                Filtres
                <svg aria-hidden="true" class="h-4 w-4 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                </svg>
            </summary>
            <div class="border-t border-stone-100 p-3 sm:p-4">
                <div class="mb-4 flex justify-end border-b border-stone-100 pb-2.5">
                    <button type="button" wire:click="resetFilters"
                            class="text-[11px] text-[#C5A059] hover:underline uppercase">
                        Réinitialiser
                    </button>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {{-- Prix min / max --}}
                    <div class="space-y-2">
                        <p class="font-semibold uppercase tracking-wider text-stone-700">
                            {{ $isWeddingGuestCategory ? 'Prix' : 'Budget (' . $currency . ')' }}
                        </p>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" wire:model.live.debounce.400ms="minPrice" placeholder="Min"
                                   class="border border-stone-200 px-2.5 py-1.5 text-xs w-full">
                            <input type="number" wire:model.live.debounce.400ms="maxPrice" placeholder="Max"
                                   class="border border-stone-200 px-2.5 py-1.5 text-xs w-full">
                        </div>
                    </div>

                    @unless($isWeddingGuestCategory)
                        {{-- Formule --}}
                        <div class="space-y-1.5 border-t border-stone-100 pt-4 sm:border-t-0 sm:pt-0">
                            <p class="font-semibold uppercase tracking-wider text-stone-700">Formule</p>
                            <label class="flex items-center gap-2 cursor-pointer text-stone-700">
                                <input type="checkbox" value="sale" wire:model.live="modes" class="accent-[#C5A059]">
                                <span>Achat</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer text-stone-700">
                                <input type="checkbox" value="rent" wire:model.live="modes" class="accent-[#C5A059]">
                                <span>Location</span>
                            </label>
                        </div>

                        {{-- Tailles dynamiques --}}
                        @if($availableSizes->isNotEmpty())
                            <div class="space-y-2 border-t border-stone-100 pt-4 sm:border-t-0 sm:pt-0">
                                <p class="font-semibold uppercase tracking-wider text-stone-700">Tailles</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($availableSizes as $size)
                                        @php $activeSize = in_array($size, $selectedSizes, true); @endphp
                                        <button type="button"
                                                wire:click="toggleSize('{{ $size }}')"
                                                class="border px-2.5 py-1 text-[11px] transition {{ $activeSize ? 'border-[#1A1A1A] bg-[#1A1A1A] text-white' : 'border-stone-200 text-stone-700 hover:border-[#C5A059]' }}">
                                            {{ $size }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endunless

                    @foreach($attributeFilters as $filterKey => $options)
                        @if($options !== [] && ! ($isWeddingGuestCategory && in_array($filterKey, ['public', 'expedition'], true)))
                            <div class="space-y-2 border-t border-stone-100 pt-4 sm:border-t-0 sm:pt-0">
                                <p class="font-semibold uppercase tracking-wider text-stone-700">
                                    {{ \App\Models\Category::filterLabel($filterKey) }}
                                </p>
                                <div class="max-h-40 space-y-1 overflow-y-auto">
                                    @foreach($options as $option)
                                        <label wire:key="filter-value-{{ $filterKey }}-{{ $loop->index }}"
                                               class="flex cursor-pointer items-center gap-2 text-stone-700">
                                            <input type="checkbox"
                                                   value="{{ $option }}"
                                                   wire:model.live="selectedAttributes.{{ $filterKey }}"
                                                   @checked(in_array($option, $selectedAttributes[$filterKey] ?? [], true))
                                                   class="accent-[#C5A059]">
                                            <span>{{ $option }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </details>
    @endunless

    {{-- Collections de nouveautés et catalogue filtrable --}}
    <div class="grid grid-cols-1 items-start gap-6">

        @if($isHomePage && $homeCollections->isNotEmpty())
            <div class="w-full space-y-12">
                @foreach($categories as $category)
                    @php $categoryProducts = $homeCollections->get($category->id, collect()); @endphp

                    @if($categoryProducts->isNotEmpty())
                        <section wire:key="home-collection-{{ $category->id }}" class="space-y-4">
                            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-stone-200 pb-2">
                                <h2 id="home-collection-heading-{{ $category->id }}"
                                    class="font-serif text-xl uppercase tracking-[0.08em] text-stone-900 sm:text-2xl">
                                    {{ $category->name }}
                                </h2>
                                <a href="{{ route('category.show', $category->slug) }}"
                                   class="text-[10px] font-medium uppercase tracking-[0.12em] text-stone-600 transition hover:text-[#C5A059] sm:text-xs">
                                    Voir toute la collection
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>

                            <div role="region"
                                 aria-labelledby="home-collection-heading-{{ $category->id }}"
                                 tabindex="0"
                                 class="scrollbar-hidden flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2 sm:grid sm:grid-cols-3 sm:overflow-visible sm:pb-0 sm:snap-none lg:grid-cols-6 lg:gap-4">
                                @foreach($categoryProducts as $product)
                                    <x-catalog.product-card
                                        :product="$product"
                                        :currency="$currency"
                                        :color-swatches="$colorSwatches"
                                        wire:key="catalog-product-{{ $product->id }}"
                                        class="w-[40%] shrink-0 snap-start sm:w-auto sm:shrink"
                                    />
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>
        @else
        <section class="w-full min-w-0 space-y-5">
            @if($quickFilters !== [])
                <div class="flex flex-wrap gap-2 border-b border-stone-100 pb-3">
                    @foreach($quickFilters as $quickFilter)
                        @php
                            $quickFilterIsActive = in_array(
                                $quickFilter['value'],
                                $selectedAttributes[$quickFilter['key']] ?? [],
                                true
                            );
                        @endphp
                        <label wire:key="quick-filter-{{ $loop->index }}"
                               class="cursor-pointer rounded-sm border px-2.5 py-1 text-[10px] transition {{ $quickFilterIsActive ? 'border-[#C5A059] bg-amber-50 text-stone-900' : 'border-stone-200 bg-white text-stone-600 hover:border-[#C5A059]' }}">
                            <input type="checkbox"
                                   value="{{ $quickFilter['value'] }}"
                                   wire:model.live="selectedAttributes.{{ $quickFilter['key'] }}"
                                   @checked($quickFilterIsActive)
                                   class="sr-only">
                            {{ $quickFilter['label'] ?? $quickFilter['value'] }}
                        </label>
                    @endforeach
                </div>
            @endif

            @if($products->isEmpty())
                <div class="border border-stone-200 bg-white px-6 py-14 text-center space-y-3">
                    <p class="font-serif text-xl text-stone-900">
                        Aucune création trouvée {{ $activeCategory ? 'dans ' . $activeCategory->name : '' }}.
                    </p>
                    <p class="text-xs text-stone-500 max-w-md mx-auto">
                        Cette catégorie est peut-être vide pour le moment ou vos filtres sont trop restrictifs.
                    </p>
                    <div class="flex flex-wrap justify-center gap-3 pt-2">
                        <button type="button" wire:click="resetFilters"
                                class="border border-stone-300 px-4 py-2 text-xs uppercase tracking-wider hover:border-stone-900">
                            Réinitialiser les filtres
                        </button>
                        <a href="{{ route('home') }}"
                           class="bg-[#1A1A1A] hover:bg-[#C5A059] text-white px-5 py-2 text-xs uppercase tracking-wider font-semibold">
                            Voir tout le catalogue
                        </a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4 xl:gap-4">
                    @foreach($products as $product)
                        <x-catalog.product-card
                            :product="$product"
                            :currency="$currency"
                            :color-swatches="$colorSwatches"
                            wire:key="catalog-product-{{ $product->id }}"
                        />
                    @endforeach
                </div>

                <div class="pt-2">
                    {{ $products->links() }}
                </div>
            @endif
        </section>
        @endif
    </div>
</div>
