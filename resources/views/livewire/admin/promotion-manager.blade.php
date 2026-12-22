<div class="w-full space-y-6">
    @if(session('status'))
        <div class="border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    <section class="border border-stone-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-stone-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-stone-800">Promotions</h2>
                <p class="mt-1 text-xs text-stone-500">Affiches, réductions et catégories concernées.</p>
            </div>
            <button type="button" wire:click="create"
                    class="bg-[#1A1A1A] px-4 py-2 text-xs font-semibold uppercase tracking-[0.12em] text-white transition hover:bg-[#C5A059]">
                + Nouvelle promotion
            </button>
        </div>

        @if($promotions->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-500">Aucune promotion pour le moment.</p>
        @else
            <div class="divide-y divide-stone-100">
                @foreach($promotions as $promotion)
                    @php
                        $promotionUrl = $promotion->isPublishedOnSite()
                            ? route('home').'#promotion-'.$promotion->id
                            : ($promotion->categories->first()
                                ? route('category.show', $promotion->categories->first()->slug)
                                : route('home'));
                        $shareText = $promotion->title.' — '.$promotion->discount_percentage.' % de réduction.'
                            ."\nValable jusqu’au ".$promotion->ends_at->format('d/m/Y à H\hi').'.'
                            ."\nCatégories : ".$promotion->categories->pluck('name')->join(', ').'.'
                            ."\n".$promotionUrl;
                        $whatsappUrl = 'https://wa.me/?text='.rawurlencode($shareText);
                    @endphp
                    <article wire:key="promotion-{{ $promotion->id }}"
                             class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                        <img src="{{ asset('storage/'.ltrim($promotion->poster_path, '/')) }}"
                             alt="Affiche {{ $promotion->title }}"
                             class="h-28 w-20 shrink-0 border border-stone-200 bg-stone-100 object-cover">
                        <div class="min-w-0 flex-1 space-y-1">
                            @php
                                $distributionLabel = match ($promotion->distribution_channel) {
                                    \App\Models\Promotion::CHANNEL_WHATSAPP => 'WhatsApp',
                                    \App\Models\Promotion::CHANNEL_SITE => 'Site',
                                    default => 'WhatsApp et site',
                                };
                            @endphp
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-serif text-lg text-stone-900">{{ $promotion->title }}</h3>
                                <span class="bg-amber-50 px-2 py-1 text-[10px] font-semibold text-[#9A6B18]">
                                    -{{ rtrim(rtrim(number_format((float) $promotion->discount_percentage, 2, '.', ''), '0'), '.') }} %
                                </span>
                                <span @class([
                                    'px-2 py-1 text-[10px] font-medium',
                                    'bg-emerald-50 text-emerald-700' => $promotion->is_active,
                                    'bg-stone-100 text-stone-500' => ! $promotion->is_active,
                                ])>
                                    {{ $promotion->is_active ? 'Activée' : 'Désactivée' }}
                                </span>
                            </div>
                            <p class="text-xs text-stone-500">
                                Du {{ $promotion->starts_at->format('d/m/Y à H\hi') }}
                                au {{ $promotion->ends_at->format('d/m/Y à H\hi') }}
                            </p>
                            <p class="text-xs text-stone-600">
                                Catégories : {{ $promotion->categories->pluck('name')->join(', ') }}
                            </p>
                            <p class="text-xs text-stone-600">Diffusion : {{ $distributionLabel }}</p>
                        </div>
                        <div class="flex flex-wrap gap-3 text-xs font-medium">
                            @if($promotion->canShareOnWhatsApp())
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                                   class="text-emerald-700 hover:underline">
                                    Partager sur WhatsApp
                                </a>
                            @endif
                            <button type="button" wire:click="edit({{ $promotion->id }})"
                                    class="text-[#9A6B18] hover:underline">
                                Modifier
                            </button>
                            <button type="button" wire:click="deletePromotion({{ $promotion->id }})"
                                    wire:confirm="Supprimer cette promotion et son affiche ?"
                                    class="text-red-600 hover:underline">
                                Supprimer
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="border-t border-stone-100 px-5 py-3">
                {{ $promotions->links() }}
            </div>
        @endif
    </section>

    @if($showForm)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4"
             wire:keydown.escape="cancelForm">
            <form wire:submit="save"
                  class="my-8 w-full max-w-2xl space-y-5 border border-stone-200 bg-white p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-stone-900">
                        {{ $editingId ? 'Modifier la promotion' : 'Nouvelle promotion' }}
                    </h2>
                    <button type="button" wire:click="cancelForm" aria-label="Fermer"
                            class="px-1 text-lg leading-none text-stone-400 hover:text-stone-900">&times;</button>
                </div>

                <div class="space-y-1">
                    <label for="promotion-title" class="block text-[11px] uppercase tracking-wider text-stone-600">Nom de la promotion</label>
                    <input id="promotion-title" type="text" wire:model="title" maxlength="160"
                           class="w-full border border-stone-200 px-3 py-2 text-xs focus:border-[#C5A059] focus:outline-none">
                    @error('title') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="space-y-1">
                        <label for="promotion-discount" class="block text-[11px] uppercase tracking-wider text-stone-600">Réduction (%)</label>
                        <input id="promotion-discount" type="number" wire:model="discountPercentage"
                               min="0.01" max="100" step="0.01"
                               class="w-full border border-stone-200 px-3 py-2 text-xs focus:border-[#C5A059] focus:outline-none">
                        @error('discountPercentage') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label for="promotion-starts-at" class="block text-[11px] uppercase tracking-wider text-stone-600">Début</label>
                        <input id="promotion-starts-at" type="datetime-local" wire:model="startsAt"
                               class="w-full border border-stone-200 px-3 py-2 text-xs focus:border-[#C5A059] focus:outline-none">
                        @error('startsAt') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-1">
                        <label for="promotion-ends-at" class="block text-[11px] uppercase tracking-wider text-stone-600">Échéance</label>
                        <input id="promotion-ends-at" type="datetime-local" wire:model="endsAt"
                               class="w-full border border-stone-200 px-3 py-2 text-xs focus:border-[#C5A059] focus:outline-none">
                        @error('endsAt') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <fieldset class="space-y-2">
                    <legend class="text-[11px] uppercase tracking-wider text-stone-600">Canal de diffusion</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach([
                            \App\Models\Promotion::CHANNEL_WHATSAPP => 'WhatsApp uniquement',
                            \App\Models\Promotion::CHANNEL_SITE => 'Sur le site',
                            \App\Models\Promotion::CHANNEL_BOTH => 'WhatsApp et site',
                        ] as $channel => $label)
                            <label wire:key="promotion-channel-{{ $channel }}"
                                   class="flex items-center gap-2 border border-stone-200 px-3 py-2 text-xs text-stone-700">
                                <input type="radio" wire:model="distributionChannel" value="{{ $channel }}"
                                       class="accent-[#C5A059]">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('distributionChannel') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                </fieldset>

                <fieldset class="space-y-2">
                    <legend class="text-[11px] uppercase tracking-wider text-stone-600">Catégories concernées</legend>
                    @if($categories->isEmpty())
                        <p class="text-xs text-stone-500">Créez d’abord une catégorie.</p>
                    @else
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($categories as $category)
                                <label wire:key="promotion-category-{{ $category->id }}"
                                       class="flex items-center gap-2 border border-stone-200 px-3 py-2 text-xs text-stone-700">
                                    <input type="checkbox" wire:model="categoryIds" value="{{ $category->id }}"
                                           @checked(in_array($category->id, $categoryIds))
                                           class="accent-[#C5A059]">
                                    {{ $category->name }}
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @error('categoryIds') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    @error('categoryIds.*') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                </fieldset>

                <div class="space-y-2">
                    <label for="promotion-poster" class="block text-[11px] uppercase tracking-wider text-stone-600">Affiche (JPG, PNG ou WEBP, 5 Mo max.)</label>
                    <input id="promotion-poster" type="file" wire:model="poster" accept="image/jpeg,image/png,image/webp"
                           class="w-full border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-xs">
                    @error('poster') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="poster" class="text-[11px] text-stone-500">Téléversement de l’affiche…</div>
                    @if($poster)
                        <img src="{{ $poster->temporaryUrl() }}" alt="Aperçu de la nouvelle affiche"
                             class="max-h-48 border border-stone-200 object-contain">
                    @elseif($existingPosterUrl)
                        <img src="{{ $existingPosterUrl }}" alt="Affiche actuelle"
                             class="max-h-48 border border-stone-200 object-contain">
                    @endif
                </div>

                <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-stone-700">
                    <input type="checkbox" wire:model="isActive" class="accent-[#C5A059]">
                    Promotion activée
                </label>

                <div class="flex justify-end gap-3 border-t border-stone-100 pt-4">
                    <button type="button" wire:click="cancelForm"
                            class="border border-stone-300 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-stone-700 hover:bg-stone-50">
                        Annuler
                    </button>
                    <button type="submit" wire:loading.attr="disabled"
                            class="bg-[#1A1A1A] px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-[#C5A059] disabled:opacity-50">
                        {{ $editingId ? 'Enregistrer' : 'Créer la promotion' }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
