@php
    $adminHeroSlides = \App\Models\HeroSlide::active()->get();
    $usesAdminSlides = $adminHeroSlides->isNotEmpty();
    $heroSlideCount = $usesAdminSlides ? $adminHeroSlides->count() : $homeHeroSlides->count();
@endphp

<div class="{{ $isWeddingGuestCategory ? 'max-w-[1680px] px-3 sm:px-4 lg:px-5' : 'max-w-[1440px] px-4 sm:px-6 lg:px-8' }} mx-auto py-6 space-y-5">

    @if($isHomePage && $activePromotions->isNotEmpty())
        <aside aria-label="Promotions en cours"
               x-data="{
                   promotions: @js($activePromotions->modelKeys()),
                   dismissed: [],
                   init() {
                       this.dismissed = this.promotions.filter((id) =>
                           localStorage.getItem('promotion-banner-dismissed-' + id) === '1'
                       );
                   },
                   isDismissed(id) {
                       return this.dismissed.includes(id);
                   },
                   dismiss(id) {
                       localStorage.setItem('promotion-banner-dismissed-' + id, '1');
                       this.dismissed.push(id);
                   },
                   get hasVisible() {
                       return this.promotions.some((id) => !this.dismissed.includes(id));
                   }
               }"
               x-show="hasVisible"
               class="-mx-4 -mt-6 sticky top-14 z-30 space-y-2 border-b border-amber-200 bg-[#FCF2E6]/95 px-4 py-2 shadow-sm backdrop-blur sm:-mx-6 sm:top-16 sm:px-6 lg:-mx-8 lg:px-8">
            @foreach($activePromotions as $promotion)
                <article id="promotion-{{ $promotion->id }}"
                         wire:key="home-promotion-{{ $promotion->id }}"
                         x-show="!isDismissed({{ $promotion->id }})"
                         class="mx-auto flex max-w-[1440px] items-center gap-3">
                    <img src="{{ asset('storage/'.ltrim($promotion->poster_path, '/')) }}"
                         alt="Affiche {{ $promotion->title }}"
                         loading="lazy"
                         class="h-16 w-12 shrink-0 border border-amber-200 bg-white object-cover sm:h-20 sm:w-16">
                    <div class="min-w-0 flex-1">
                        <p class="text-[9px] font-semibold uppercase tracking-[0.16em] text-[#9A6B18] sm:text-[10px]">
                            Offre spéciale
                        </p>
                        <h2 class="truncate font-serif text-sm text-stone-950 sm:text-base">
                            {{ $promotion->title }}
                            <span class="font-sans font-semibold text-red-700">
                                -{{ rtrim(rtrim(number_format((float) $promotion->discount_percentage, 2, '.', ''), '0'), '.') }} %
                            </span>
                        </h2>
                        <p class="text-[10px] text-stone-700 sm:text-xs">
                            Jusqu’au {{ $promotion->ends_at->format('d/m/Y à H\hi') }}
                        </p>
                    </div>
                    <div class="hidden flex-wrap gap-1.5 sm:flex">
                        @foreach($promotion->categories as $category)
                            <a href="{{ route('category.show', $category->slug) }}"
                               class="border border-amber-300 px-2 py-1 text-[9px] font-medium uppercase tracking-wide text-stone-800 transition hover:border-stone-900">
                                {{ $category->name }}
                            </a>
                        @endforeach
                    </div>
                    <button type="button"
                            @click="dismiss({{ $promotion->id }})"
                            aria-label="Fermer l’annonce {{ $promotion->title }}"
                            title="Fermer cette annonce"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center text-lg text-stone-600 transition hover:bg-white hover:text-stone-950">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </article>
            @endforeach
        </aside>
    @endif

    @if($isHomePage && ($usesAdminSlides || $homeCollections->isNotEmpty() || $activePromotions->isNotEmpty()))
        @php
            $heroFallbackProduct = $homeCollections->first()?->first();
            $firstSlide = $usesAdminSlides ? $adminHeroSlides->first() : null;
        @endphp

        <section class="-mx-4 {{ $activePromotions->isNotEmpty() ? '' : '-mt-6' }} overflow-hidden bg-stone-900 sm:-mx-6 sm:mt-0 lg:-mx-8">
            <div
                x-data="{
                    activeSlide: 0,
                    slideCount: {{ $heroSlideCount }},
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
                class="relative isolate aspect-[4/5] w-full sm:aspect-[16/9] lg:aspect-auto lg:h-[560px]"
            >
                @if($usesAdminSlides)
                    @foreach($adminHeroSlides as $slide)
                        @php
                            $slideTitle = $slide->title ?: 'Nouveautés';
                            $slideSubtitle = $slide->subtitle ?: 'Une robe pour les grands moments. Découvrez nos nouvelles créations de mariage, cérémonie et soirée.';
                            $slideButtonText = $slide->button_text ?: 'Découvrir la collection';
                            $slideButtonUrl = $slide->button_url ?: '#collections';
                        @endphp
                        <div
                            wire:key="hero-slide-{{ $slide->id }}"
                            x-show="activeSlide === {{ $loop->index }}"
                            x-transition.opacity.duration.700ms
                            :aria-hidden="activeSlide !== {{ $loop->index }}"
                            role="group"
                            aria-roledescription="diapositive"
                            aria-label="Diapositive {{ $loop->iteration }} sur {{ $heroSlideCount }} : {{ $slideTitle }}"
                            @if(! $loop->first) style="display: none;" @endif
                            class="absolute inset-0 z-0 overflow-hidden"
                        >
                            <img src="{{ $slide->image_url }}"
                                 alt="{{ $slideTitle }}"
                                 @if($loop->first) fetchpriority="high" @else loading="lazy" @endif
                                 class="h-full w-full object-cover object-[50%_20%]">
                            <div class="absolute inset-0 z-10 bg-gradient-to-t from-black/75 via-black/30 to-black/15"></div>
                            <div class="absolute inset-x-0 bottom-0 z-20 flex flex-col items-center gap-3 px-6 pb-10 text-center text-white sm:px-10 sm:pb-12">
                                <p class="text-[10px] uppercase tracking-[0.22em] text-white/85">Élégance Noce · Nouvelle collection</p>
                                <h1 class="font-serif text-4xl leading-tight tracking-[0.06em] sm:text-5xl lg:text-6xl">{{ $slideTitle }}</h1>
                                <p class="max-w-xl text-sm text-white/90 sm:text-base">{{ $slideSubtitle }}</p>
                                @if(filled($slideButtonText))
                                    <a href="{{ $slideButtonUrl }}"
                                       class="inline-flex items-center gap-2 border border-white/85 bg-stone-950/75 px-5 py-2.5 text-[11px] font-medium uppercase tracking-[0.16em] text-white transition hover:bg-white hover:text-stone-950">
                                        {{ $slideButtonText }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @else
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
                            aria-label="Diapositive {{ $loop->iteration }} sur {{ $heroSlideCount }} : {{ $heroProduct->name }}"
                            @if(! $loop->first) style="display: none;" @endif
                            class="absolute inset-0 z-0 overflow-hidden"
                        >
                            <img src="{{ $heroImageUrl }}"
                                 alt="{{ $heroProduct->name }}"
                                 @if($loop->first) fetchpriority="high" @else loading="lazy" @endif
                                 class="h-full w-full object-cover object-[50%_20%]">
                        </div>
                    @empty
                        <div class="absolute inset-0 flex items-center justify-center bg-[#FCF2E6] px-6 text-center font-serif text-2xl text-stone-800">
                            {{ $heroFallbackProduct?->name ?? 'Élégance Noce' }}
                        </div>
                    @endforelse

                    <div class="absolute inset-0 z-10 bg-gradient-to-t from-black/75 via-black/30 to-black/15"></div>

                    <div class="absolute inset-x-0 bottom-0 z-20 flex flex-col items-center gap-3 px-6 pb-10 text-center text-white sm:px-10 sm:pb-12">
                        <p class="text-[10px] uppercase tracking-[0.22em] text-white/85">Élégance Noce · Nouvelle collection</p>
                        <h1 class="font-serif text-4xl leading-tight tracking-[0.06em] sm:text-5xl lg:text-6xl">Nouveautés</h1>
                        <p class="max-w-xl text-sm text-white/90 sm:text-base">Une robe pour les grands moments. Découvrez nos nouvelles créations de mariage, cérémonie et soirée.</p>
                        <a href="#collections"
                           class="inline-flex items-center gap-2 border border-white/85 bg-stone-950/75 px-5 py-2.5 text-[11px] font-medium uppercase tracking-[0.16em] text-white transition hover:bg-white hover:text-stone-950">
                            Découvrir la collection
                        </a>
                    </div>
                @endif

                @if($heroSlideCount > 1)
                    <button type="button" @click="previous()" aria-label="Diapositive précédente"
                            class="absolute left-3 top-1/2 z-30 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-stone-900 shadow transition hover:bg-white sm:left-5 sm:h-11 sm:w-11">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/>
                        </svg>
                    </button>
                    <button type="button" @click="next()" aria-label="Diapositive suivante"
                            class="absolute right-3 top-1/2 z-30 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-stone-900 shadow transition hover:bg-white sm:right-5 sm:h-11 sm:w-11">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/>
                        </svg>
                    </button>
                    <div class="absolute bottom-4 right-4 z-30 flex items-center gap-2 sm:bottom-6 sm:right-6">
                        @for($i = 0; $i < $heroSlideCount; $i++)
                            <button type="button"
                                    @click="select({{ $i }})"
                                    :aria-pressed="activeSlide === {{ $i }}"
                                    aria-label="Afficher la photo {{ $i + 1 }}"
                                    class="h-2.5 w-2.5 rounded-full border border-white transition"
                                    :class="activeSlide === {{ $i }} ? 'bg-white' : 'bg-white/35'">
                            </button>
                        @endfor
                    </div>
                @endif
            </div>
        </section>

        <section id="collections" class="border-y border-stone-100 py-5 sm:py-6">
            <header class="mx-auto max-w-4xl space-y-1.5 text-center">
                <p class="text-[10px] uppercase tracking-[0.22em] text-[#C5A059]">La sélection Élégance Noce</p>
                <h2 class="font-sans text-xl font-light uppercase tracking-[0.14em] text-stone-900 sm:text-2xl">
                    Tendances pour {{ now()->year }}
                </h2>
                <p class="mx-auto max-w-3xl text-xs leading-5 text-stone-600 sm:text-sm">
                    Des créations raffinées pour vos plus beaux moments, du mariage aux soirées de cérémonie.
                </p>
            </header>
        </section>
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
                    @foreach($sortCriteria as $criterionKey => $options)
                        <option value="criteria:{{ $criterionKey }}">
                            Ordre : {{ $activeCategory?->filterLabelFor($criterionKey) ?? \App\Models\Category::filterLabel($criterionKey) }}
                        </option>
                    @endforeach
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
                                    {{ $activeCategory?->filterLabelFor($filterKey) ?? \App\Models\Category::filterLabel($filterKey) }}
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
                        <section wire:key="home-collection-{{ $category->id }}" class="scroll-mt-24 space-y-4">
                            <div class="relative flex flex-col items-center gap-1.5 border-b border-stone-200 pb-3 text-center">
                                <h2 id="home-collection-heading-{{ $category->id }}"
                                    class="font-serif text-xl uppercase tracking-[0.1em] text-stone-900 sm:text-2xl">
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
