<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200 pb-4">
        <div>
            <h1 class="font-serif text-2xl text-stone-900">Diaporama d’accueil (Hero)</h1>
            <p class="text-xs text-stone-500">
                Images recommandées : <strong>paysage (1920 × 700 px)</strong> · Vidéos acceptées : <strong>MP4, WEBM, MOV (max 25 Mo)</strong>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($slides->isNotEmpty())
                <button type="button" wire:click="edit({{ $slides->first()->id }})"
                        class="border border-stone-900 bg-white px-4 py-2 text-xs font-medium uppercase tracking-wider text-stone-900 transition hover:bg-stone-900 hover:text-white">
                    Modifier le diaporama
                </button>
            @endif
            <button type="button" wire:click="openCreateForm"
                    class="bg-[#1A1A1A] px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-[#C5A059]">
                + Nouvelle bannière
            </button>
        </div>
    </div>

    @if(session('status'))
        <div class="border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if($showForm)
        <div class="border border-stone-200 bg-white p-5 space-y-4">
            <div class="flex items-center justify-between gap-2 border-b border-stone-100 pb-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-800">
                    @if($replacingMediaId)
                        Remplacer le média de la diapositive #{{ $replacingMediaId }}
                    @elseif($editingId)
                        Modification de la diapositive #{{ $editingId }}
                    @else
                        Nouvelle diapositive
                    @endif
                </p>
                <button type="button" wire:click="closeForm"
                        class="border border-stone-300 px-3 py-1 text-xs uppercase tracking-wider hover:border-stone-900">
                    Fermer
                </button>
            </div>

            <form wire:submit="save" class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium uppercase tracking-wider text-stone-700 mb-1">
                        Photo ou vidéo de bannière {{ $editingId ? '(laisser vide pour conserver)' : '*' }}
                    </label>
                    <input type="file"
                           wire:model="image"
                           accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                           class="block w-full text-xs text-stone-700 file:mr-3 file:border file:border-stone-300 file:bg-stone-50 file:px-3 file:py-1.5 file:text-xs">

                    <div wire:loading wire:target="image" class="mt-1.5 text-xs text-amber-700">
                        Téléversement du fichier en cours...
                    </div>
                    @error('image') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

                    @if($image)
                        @php
                            $tempMime = strtolower((string) $image->getMimeType());
                            $tempExt = strtolower((string) $image->getClientOriginalExtension());
                            $tempIsVideo = str_starts_with($tempMime, 'video/') || in_array($tempExt, ['mp4', 'webm', 'mov'], true);
                        @endphp
                        @if($tempIsVideo)
                            <video src="{{ $image->temporaryUrl() }}" muted controls playsinline
                                   class="mt-3 h-40 w-full max-w-md border border-stone-200 bg-stone-950 object-cover"></video>
                        @else
                            <img src="{{ $image->temporaryUrl() }}" alt="Aperçu du nouveau média"
                                 class="mt-3 h-40 w-full max-w-md border border-stone-200 object-cover">
                        @endif
                    @elseif($existingImagePath)
                        @php $existingUrl = asset('storage/' . preg_replace('#^(public/|storage/)#', '', ltrim($existingImagePath, '/'))); @endphp
                        @if($mediaType === 'video')
                            <video src="{{ $existingUrl }}" muted controls playsinline
                                   class="mt-3 h-40 w-full max-w-md border border-stone-200 bg-stone-950 object-cover"></video>
                        @else
                            <img src="{{ $existingUrl }}" alt="Aperçu actuel"
                                 class="mt-3 h-40 w-full max-w-md border border-stone-200 object-cover">
                        @endif
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-medium uppercase tracking-wider text-stone-700 mb-1">Titre</label>
                    <input type="text" wire:model="title" placeholder="Ex. Robes de soirée 2027"
                           class="w-full border border-stone-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium uppercase tracking-wider text-stone-700 mb-1">Sous-titre</label>
                    <input type="text" wire:model="subtitle" placeholder="Ex. Des modèles élégants pour vos grands moments"
                           class="w-full border border-stone-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium uppercase tracking-wider text-stone-700 mb-1">Texte du bouton</label>
                    <input type="text" wire:model="buttonText" placeholder="Découvrir la collection"
                           class="w-full border border-stone-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium uppercase tracking-wider text-stone-700 mb-1">Lien du bouton</label>
                    <input type="text" wire:model="buttonUrl" placeholder="#collections ou /categorie/robes-de-soiree"
                           class="w-full border border-stone-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium uppercase tracking-wider text-stone-700 mb-1">Ordre</label>
                    <input type="number" wire:model="sortOrder" min="0"
                           class="w-full border border-stone-300 px-3 py-2 text-sm">
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-sm text-stone-800 cursor-pointer">
                        <input type="checkbox" wire:model="isActive" class="accent-[#C5A059]">
                        <span>Slide active sur l’accueil</span>
                    </label>
                </div>

                <div class="sm:col-span-2 flex justify-end gap-2">
                    <button type="button" wire:click="closeForm"
                            class="border border-stone-300 px-4 py-2.5 text-xs font-medium uppercase tracking-wider text-stone-700 hover:border-stone-900">
                        Annuler
                    </button>
                    <button type="submit" wire:loading.attr="disabled"
                            class="bg-[#1A1A1A] hover:bg-[#C5A059] text-white px-5 py-2.5 text-xs font-semibold uppercase tracking-wider transition">
                        @if($replacingMediaId)
                            Enregistrer le remplacement
                        @elseif($editingId)
                            Mettre à jour
                        @else
                            Ajouter au diaporama
                        @endif
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="space-y-3">
        <h2 class="font-serif text-lg text-stone-900">Médias actuellement sur le diaporama ({{ $slides->count() }})</h2>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($slides as $slide)
                <div wire:key="admin-slide-{{ $slide->id }}" class="border border-stone-200 bg-white overflow-hidden flex flex-col">
                    <div class="relative h-44 w-full bg-stone-900 overflow-hidden">
                        @if($slide->media_type === 'video')
                            <video src="{{ $slide->image_url }}" muted controls playsinline
                                   class="h-full w-full object-cover"></video>
                            <span class="absolute top-2 left-2 bg-stone-950/80 text-white text-[10px] uppercase tracking-wider px-2 py-0.5">
                                Vidéo
                            </span>
                        @else
                            <img src="{{ $slide->image_url }}" alt="{{ $slide->title ?? 'Bannière' }}"
                                 class="h-full w-full object-cover object-[50%_20%]">
                            <span class="absolute top-2 left-2 bg-white/90 text-stone-900 text-[10px] uppercase tracking-wider px-2 py-0.5">
                                Photo
                            </span>
                        @endif
                    </div>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-stone-500">
                                <span>Ordre : {{ $slide->sort_order }}</span>
                                <span class="{{ $slide->is_active ? 'text-emerald-700 font-semibold' : 'text-stone-400' }}">
                                    {{ $slide->is_active ? 'Actif' : 'Masqué' }}
                                </span>
                            </div>
                            <p class="mt-1 font-serif text-base text-stone-900">{{ $slide->title ?: 'Sans titre' }}</p>
                            @if($slide->subtitle)
                                <p class="text-xs text-stone-500 truncate">{{ $slide->subtitle }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-stone-100 text-xs">
                            <button type="button" wire:click="edit({{ $slide->id }})"
                                    class="border border-stone-300 px-2.5 py-1 hover:border-stone-900">
                                Modifier
                            </button>
                            <button type="button" wire:click="startReplaceMedia({{ $slide->id }})"
                                    class="border border-[#C5A059] text-stone-900 px-2.5 py-1 hover:bg-amber-50">
                                Remplacer photo / vidéo
                            </button>
                            <button type="button" wire:click="toggleActive({{ $slide->id }})"
                                    class="border border-stone-300 px-2.5 py-1 hover:border-stone-900">
                                {{ $slide->is_active ? 'Masquer' : 'Activer' }}
                            </button>
                            <button type="button" wire:click="delete({{ $slide->id }})"
                                    wire:confirm="Supprimer cette bannière ?"
                                    class="ml-auto text-red-600 hover:underline">
                                Supprimer
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
