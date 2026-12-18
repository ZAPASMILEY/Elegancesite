<div class="{{ $isWeddingGuestCategory ? 'max-w-[1680px] px-3 sm:px-4 lg:px-5' : 'max-w-[1440px] px-4 sm:px-6 lg:px-8' }} mx-auto py-6 space-y-5">

    {{-- Bandeau pills de catégories --}}
    @unless($isWeddingGuestCategory)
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
    @endunless

    @if($availableColors->isNotEmpty())
        <div class="flex items-start justify-start gap-4 overflow-x-auto border-y border-stone-100 py-3 sm:justify-center sm:gap-6">
            @foreach($availableColors as $color)
                <label wire:key="catalog-color-{{ $loop->index }}"
                       class="flex shrink-0 cursor-pointer flex-col items-center gap-1 text-[9px] uppercase tracking-wide text-stone-500">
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

    {{-- Layout 2 colonnes : Sidebar filtres gauche + Grille produits --}}
    <div class="{{ $isWeddingGuestCategory ? 'lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-5' : 'lg:grid-cols-12' }} grid grid-cols-1 items-start gap-6">

        {{-- Sidebar filtres --}}
        <aside class="{{ $isWeddingGuestCategory ? 'lg:col-span-1' : 'lg:col-span-3 xl:col-span-2' }} space-y-5 border border-stone-200 bg-white p-3 text-xs sm:p-4">
            <div class="flex items-center justify-between border-b border-stone-100 pb-2.5">
                <span class="font-semibold uppercase tracking-[0.12em] text-stone-900">Filtres</span>
                <button type="button" wire:click="resetFilters"
                        class="text-[11px] text-[#C5A059] hover:underline uppercase">
                    Réinitialiser
                </button>
            </div>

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
                <div class="space-y-1.5 border-t border-stone-100 pt-4">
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
                    <div class="space-y-2 border-t border-stone-100 pt-4">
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
                    <div class="space-y-2 border-t border-stone-100 pt-4">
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
        </aside>

        {{-- Grille produits (4 colonnes sur grand écran) --}}
        <section class="{{ $isWeddingGuestCategory ? 'lg:col-span-1' : 'lg:col-span-9 xl:col-span-10' }} min-w-0 space-y-5">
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
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4 xl:gap-4">
                    @foreach($products as $product)
                        @php
                            $media = $product->media->firstWhere('is_primary', true) ?? $product->media->first();
                            $rawPath = $media?->path ?? $media?->file_path ?? $media?->image_path ?? $media?->url ?? null;
                            $imgUrl = null;

                            if (filled($rawPath)) {
                                $clean = ltrim($rawPath, '/');
                                if (\Illuminate\Support\Str::startsWith($clean, ['http://', 'https://'])) {
                                    $imgUrl = $clean;
                                } elseif (\Illuminate\Support\Str::startsWith($clean, 'storage/')) {
                                    $imgUrl = asset($clean);
                                } else {
                                    $imgUrl = asset('storage/' . $clean);
                                }
                            }

                            $displayPrice = $product->price_sale ?? $product->price_rent;
                            $productColor = is_array($product->attributes) ? ($product->attributes['couleur'] ?? null) : null;
                        @endphp

                        <article wire:key="catalog-product-{{ $product->id }}"
                                 class="group flex flex-col border border-stone-200/80 bg-white">
                            <a href="{{ route('product.show', $product->slug) }}" class="relative block aspect-[3/4] overflow-hidden bg-stone-100">
                                @if($imgUrl)
                                    <img src="{{ $imgUrl }}"
                                         alt="{{ $product->name }}"
                                         onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                                         class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-300">
                                    <div class="hidden w-full h-full flex flex-col items-center justify-center bg-[#FCF2E6] text-stone-500 p-4 text-center">
                                        <span class="font-serif text-sm text-stone-800">{{ $product->name }}</span>
                                        <span class="text-[10px] uppercase tracking-wider mt-1">Image indisponible</span>
                                    </div>
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center bg-[#FCF2E6] text-stone-500 p-4 text-center">
                                        <span class="font-serif text-sm text-stone-800">{{ $product->name }}</span>
                                        <span class="text-[10px] uppercase tracking-wider mt-1">Aucune photo</span>
                                    </div>
                                @endif

                                @if($product->is_available_rent && ! $product->is_available_sale)
                                    <span class="absolute top-2 left-2 bg-[#1A1A1A]/90 text-white text-[10px] uppercase tracking-wider px-2 py-0.5">
                                        Location
                                    </span>
                                @elseif($product->is_featured)
                                    <span class="absolute top-2 left-2 bg-[#C5A059] text-white text-[10px] uppercase tracking-wider px-2 py-0.5">
                                        Coup de cœur
                                    </span>
                                @endif
                            </a>

                            <div class="p-3 flex-1 flex flex-col justify-between space-y-2">
                                <div>
                                    @if(is_string($productColor) && $productColor !== '')
                                        <span class="mb-1 inline-flex items-center gap-1.5 text-[9px] text-stone-500">
                                            <span class="h-2.5 w-2.5 rounded-full border border-stone-300"
                                                  style="background: {{ $colorSwatches[$productColor] ?? '#e7e5e4' }}"></span>
                                            {{ $productColor }}
                                        </span>
                                    @endif
                                    @if($product->sku)
                                        <p class="text-[10px] uppercase tracking-wider text-stone-400">{{ $product->sku }}</p>
                                    @endif
                                    <a href="{{ route('product.show', $product->slug) }}"
                                       class="font-serif text-sm text-stone-950 hover:text-[#C5A059] line-clamp-1">
                                        {{ $product->name }}
                                    </a>
                                </div>

                                <div class="flex items-center justify-between pt-1 border-t border-stone-100">
                                    <span class="text-xs font-semibold text-stone-900">
                                        {{ ! is_null($displayPrice) ? number_format($displayPrice, 0, ',', ' ') . ' ' . $currency : 'Sur devis' }}
                                    </span>
                                    <span class="text-[10px] text-stone-400">
                                        {{ $product->category?->name }}
                                    </span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="pt-2">
                    {{ $products->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
