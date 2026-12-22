<div class="w-full max-w-none space-y-6">

    @if(session('status'))
        <div class="px-4 py-3 rounded border border-emerald-200 bg-emerald-50 text-xs text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    {{-- Catalogue produits en pleine largeur --}}
    <div class="bg-white border border-stone-200 w-full">
        <div class="px-5 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-stone-800">Catalogue produits</h2>
            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="filterCategoryId"
                        class="border border-stone-200 px-2.5 py-1.5 text-xs bg-white focus:outline-none focus:border-[#C5A059]">
                    <option value="">Toutes catégories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>

                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nom, SKU, couleur..."
                       class="border border-stone-200 px-3 py-1.5 text-xs w-44 focus:outline-none focus:border-[#C5A059]">

                <button type="button"
                        wire:click="createProduct"
                        class="bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.12em] font-semibold px-4 py-1.5 transition whitespace-nowrap">
                    + Nouveau produit
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-stone-50 text-stone-500 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="px-4 py-3">Produit</th>
                        <th class="px-4 py-3">Catégorie</th>
                        <th class="px-4 py-3">Couleur</th>
                        <th class="px-4 py-3">Prix</th>
                        <th class="px-4 py-3">États</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($products as $product)
                        @php
                            $thumb = $product->media->firstWhere('is_primary', true) ?? $product->media->first();
                            $thumbPath = $thumb ? (string) ($thumb->{$mediaColumn} ?? '') : '';
                            $thumbUrl = $thumbPath === ''
                                ? null
                                : (\Illuminate\Support\Str::startsWith($thumbPath, ['http://', 'https://'])
                                    ? $thumbPath
                                    : (str_starts_with($thumbPath, 'storage/')
                                        ? asset($thumbPath)
                                        : asset('storage/' . ltrim($thumbPath, '/'))));
                            $attributes = is_array($product->attributes) ? $product->attributes : [];
                            $colorLabel = $attributes['couleur'] ?? 'Ivoire';
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($thumbUrl)
                                        <img src="{{ $thumbUrl }}"
                                             alt="{{ $product->name }}"
                                             class="w-10 h-14 object-cover bg-stone-100 shrink-0">
                                    @else
                                        <div class="w-10 h-14 bg-stone-100 text-[9px] text-stone-400 flex items-center justify-center shrink-0">
                                            N/A
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-medium text-stone-900 truncate">{{ $product->name }}</div>
                                        @if($product->sku)
                                            <div class="text-[11px] text-stone-400 font-mono truncate">{{ $product->sku }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-stone-600">{{ $product->category->name ?? '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-[#FAF8F5] border border-stone-200 text-stone-800 text-[11px]">
                                    {{ $colorLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-stone-800">
                                @if(!is_null($product->price_sale))
                                    {{ number_format((float) $product->price_sale, 0, ',', ' ') }} {{ $currency }}
                                @elseif(!is_null($product->price_rent))
                                    <span class="text-stone-500">Loc.</span> {{ number_format((float) $product->price_rent, 0, ',', ' ') }} {{ $currency }}
                                @else
                                    <span class="text-stone-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 space-y-1 whitespace-nowrap">
                                <div>
                                    <button type="button" wire:click="toggleActive({{ $product->id }})"
                                            class="px-2 py-0.5 rounded text-[10px] font-medium {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                        {{ $product->is_active ? 'Actif' : 'Inactif' }}
                                    </button>
                                </div>
                                <div>
                                    <button type="button" wire:click="toggleFeatured({{ $product->id }})"
                                            class="px-2 py-0.5 rounded text-[10px] font-medium {{ $product->is_featured ? 'bg-amber-50 text-[#C5A059]' : 'bg-stone-100 text-stone-400' }}">
                                        {{ $product->is_featured ? 'À la une' : 'Standard' }}
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="editProduct({{ $product->id }})"
                                        class="text-[#C5A059] hover:underline font-medium">
                                    Modifier
                                </button>
                                <button type="button" wire:click="deleteProduct({{ $product->id }})"
                                        wire:confirm="Supprimer ce produit et ses photos ?"
                                        class="text-red-600 hover:underline">
                                    Supprimer
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-stone-400">
                                Aucun produit trouvé.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 border-t border-stone-100">
            {{ $products->links() }}
        </div>
    </div>

    {{-- Modale création / édition produit + photos --}}
    @if($showForm)
        <div class="fixed inset-0 z-50 flex items-start justify-center bg-black/50 p-4 overflow-y-auto"
             wire:keydown.escape="cancelForm">
            <form wire:submit="save"
                  class="bg-white border border-stone-200 w-full max-w-2xl p-6 space-y-4 my-8 relative">
                <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-stone-900">
                        {{ $editingId ? 'Modifier le produit' : 'Nouveau produit' }}
                    </h2>
                    <button type="button"
                            wire:click="cancelForm"
                            aria-label="Fermer"
                            class="text-stone-400 hover:text-stone-900 text-lg leading-none px-1">
                        &times;
                    </button>
                </div>

                <div class="space-y-1">
                    <label class="block text-[11px] uppercase tracking-wider text-stone-600">Catégorie</label>
                    <select wire:model="category_id"
                            class="w-full border border-stone-200 px-3 py-2 text-xs bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">Choisir une catégorie</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1">
                    <label class="block text-[11px] uppercase tracking-wider text-stone-600">Nom du modèle</label>
                    <input type="text" wire:model.live="name" placeholder="Ex: Robe Céleste"
                           class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                    @error('name') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600">Slug</label>
                        <input type="text" wire:model="slug" placeholder="robe-celeste"
                               class="w-full border border-stone-200 px-3 py-2 text-xs font-mono focus:outline-none focus:border-[#C5A059]">
                        @error('slug') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600">Réf / SKU</label>
                        <input type="text" wire:model="sku" placeholder="EN-2026-01"
                               class="w-full border border-stone-200 px-3 py-2 text-xs font-mono focus:outline-none focus:border-[#C5A059]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600">Caution location ({{ $currency }})</label>
                        <input type="number" step="0.01" wire:model="deposit_amount" placeholder="0"
                               class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                        @error('deposit_amount') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600">Couleur *</label>
                        <input type="text" wire:model="color" list="product-colors" required
                               placeholder="Ex: Ivoire, Blanc pur, Bordeaux..."
                               class="w-full border border-stone-200 px-3 py-2 text-xs bg-white focus:outline-none focus:border-[#C5A059]">
                        <datalist id="product-colors">
                            @foreach($formFilterSchema['couleur'] ?? [] as $colorOption)
                                <option value="{{ $colorOption }}">
                            @endforeach
                        </datalist>
                        @error('color') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600">Prix vente ({{ $currency }})</label>
                        <input type="number" step="0.01" wire:model="price_sale" placeholder="0"
                               class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                        @error('price_sale') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[11px] uppercase tracking-wider text-stone-600">Prix location ({{ $currency }})</label>
                        <input type="number" step="0.01" wire:model="price_rent" placeholder="0"
                               class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                        @error('price_rent') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="block text-[11px] uppercase tracking-wider text-stone-600">Description</label>
                    <textarea wire:model="description" rows="3" placeholder="Détails de coupe, matière, finitions..."
                              class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]"></textarea>
                </div>

                <div class="space-y-1">
                    <label class="block text-[11px] uppercase tracking-wider text-stone-600">Tailles disponibles</label>
                    <input type="text" wire:model="sizesInput" placeholder="36, 38, 40, 42"
                           class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                    @error('sizesInput') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>

                @foreach($formFilterSchema as $filterKey => $options)
                    @if(!in_array($filterKey, ['couleur', 'tailles'], true) && $options !== [])
                        <fieldset class="space-y-2 border-t border-stone-100 pt-4">
                            <legend class="text-[11px] uppercase tracking-wider text-stone-600">
                                {{ $formCategory?->filterLabelFor($filterKey) ?? \App\Models\Category::filterLabel($filterKey) }}
                            </legend>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach($options as $option)
                                    <label class="flex cursor-pointer items-center gap-2 text-xs text-stone-700">
                                        <input type="checkbox"
                                               value="{{ $option }}"
                                               wire:model="filterAttributes.{{ $filterKey }}"
                                               @checked(in_array($option, $filterAttributes[$filterKey] ?? [], true))
                                               class="rounded border-stone-300 accent-[#C5A059]">
                                        <span>{{ $option }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @if($errors->has('filterAttributes.' . $filterKey))
                                <p class="text-[11px] text-red-600">{{ $errors->first('filterAttributes.' . $filterKey) }}</p>
                            @endif
                        </fieldset>
                    @endif
                @endforeach

                <div class="space-y-1.5">
                    <label class="block text-[11px] uppercase tracking-wider text-stone-600">Photos (max 5 Mo / image)</label>
                    <input type="file" wire:model="photoUploads" multiple accept="image/*"
                           class="w-full border border-stone-200 px-2.5 py-1.5 text-xs bg-stone-50">
                    @error('photoUploads') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    @error('photoUploads.*') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror

                    @if(!empty($photoUploads))
                        <div class="flex flex-wrap gap-2 pt-2">
                            @foreach($photoUploads as $photo)
                                <img src="{{ $photo->temporaryUrl() }}" alt="Aperçu"
                                     class="w-14 h-20 object-cover border border-stone-200">
                            @endforeach
                        </div>
                    @endif
                </div>

                @if($editingId && count($existingMedia) > 0)
                    <div class="space-y-2 pt-2 border-t border-stone-100">
                        <p class="text-[11px] uppercase tracking-wider text-stone-600">Photos enregistrées</p>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach($existingMedia as $media)
                                <div class="border rounded p-1 {{ $media['is_primary'] ? 'border-[#C5A059] bg-amber-50/40' : 'border-stone-200' }}">
                                    <img src="{{ $media['url'] }}" alt=""
                                         class="w-full aspect-[3/4] object-cover mb-1">
                                    <div class="flex items-center justify-between text-[10px]">
                                        @if($media['is_primary'])
                                            <span class="font-semibold text-[#C5A059]">Principale</span>
                                        @else
                                            <button type="button" wire:click="setPrimaryMedia({{ $media['id'] }})"
                                                    class="text-stone-700 hover:underline">
                                                Définir
                                            </button>
                                        @endif
                                        <button type="button" wire:click="deleteMedia({{ $media['id'] }})"
                                                class="text-red-600 hover:underline">
                                            Suppr.
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-5 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-stone-700 cursor-pointer">
                        <input type="checkbox" wire:model="is_available_sale" class="rounded border-stone-300">
                        <span>Vente disponible</span>
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs text-stone-700 cursor-pointer">
                        <input type="checkbox" wire:model="is_available_rent" class="rounded border-stone-300">
                        <span>Location disponible</span>
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs text-stone-700 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-stone-300">
                        <span>Actif</span>
                    </label>

                    <label class="inline-flex items-center gap-2 text-xs text-stone-700 cursor-pointer">
                        <input type="checkbox" wire:model="is_featured" class="rounded border-stone-300">
                        <span>À la une</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button"
                            wire:click="cancelForm"
                            class="border border-stone-300 text-stone-700 hover:bg-stone-50 text-xs uppercase tracking-[0.12em] font-semibold px-4 py-2.5 transition">
                        Annuler
                    </button>
                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.14em] font-semibold px-5 py-2.5 transition disabled:opacity-50">
                        {{ $editingId ? 'Enregistrer les modifications' : 'Ajouter le produit' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

</div>
