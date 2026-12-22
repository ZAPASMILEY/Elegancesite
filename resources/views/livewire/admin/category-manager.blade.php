<div class="space-y-6">

    @if($feedbackMessage !== '')
        <div class="px-4 py-3 rounded border text-xs {{ $feedbackType === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' }}">
            {{ $feedbackMessage }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Formulaire création / édition --}}
        <form wire:submit="save" class="lg:col-span-4 bg-white border border-stone-200 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-stone-900">
                    {{ $editingId ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}
                </h2>
                @if($editingId)
                    <button type="button" wire:click="resetForm" class="text-[11px] text-stone-500 hover:text-stone-900 underline">
                        Annuler
                    </button>
                @endif
            </div>

            <div class="space-y-1">
                <label class="block text-[11px] uppercase tracking-wider text-stone-600">Nom</label>
                <input type="text" wire:model.live="name" placeholder="Ex: Robes de soirée"
                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                @error('name') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1">
                <label class="block text-[11px] uppercase tracking-wider text-stone-600">Slug</label>
                <input type="text" wire:model="slug" placeholder="robes-de-soiree"
                       class="w-full border border-stone-200 px-3 py-2 text-xs font-mono focus:outline-none focus:border-[#C5A059]">
                @error('slug') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="block text-[11px] uppercase tracking-wider text-stone-600">Ordre</label>
                    <input type="number" wire:model="sort_order" min="0"
                           class="w-full border border-stone-200 px-3 py-2 text-xs focus:outline-none focus:border-[#C5A059]">
                    @error('sort_order') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-xs text-stone-700 cursor-pointer">
                        <input type="checkbox" wire:model="is_active" class="rounded border-stone-300">
                        <span>Active</span>
                    </label>
                </div>
            </div>

            <section class="space-y-3 border-t border-stone-100 pt-4">
                <div>
                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-stone-700">Critères des articles</h3>
                    <p class="mt-1 text-[10px] leading-4 text-stone-500">
                        Ajoutez les critères et leurs valeurs séparées par des virgules. L’ordre des valeurs définit aussi leur ordre de tri.
                    </p>
                </div>

                @foreach($criteria as $index => $criterion)
                    <div wire:key="category-criterion-{{ $index }}" class="space-y-2 border border-stone-200 p-3">
                        <div class="flex items-start gap-2">
                            <div class="min-w-0 flex-1 space-y-2">
                                <input type="hidden" wire:model="criteria.{{ $index }}.key">
                                <input type="text" wire:model="criteria.{{ $index }}.label"
                                       placeholder="Nom du critère, ex. Silhouette"
                                       class="w-full border border-stone-200 px-3 py-2 text-xs focus:border-[#C5A059] focus:outline-none">
                                @error('criteria.'.$index.'.label') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                                <textarea wire:model="criteria.{{ $index }}.options" rows="2"
                                          placeholder="Valeurs, ex. Trapèze, Sirène, Princesse"
                                          class="w-full border border-stone-200 px-3 py-2 text-xs focus:border-[#C5A059] focus:outline-none"></textarea>
                                @error('criteria.'.$index.'.options') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <button type="button" wire:click="removeCriterion({{ $index }})"
                                    aria-label="Supprimer le critère {{ $criterion['label'] ?: $index + 1 }}"
                                    class="px-2 py-1 text-xs text-red-600 hover:underline">
                                Supprimer
                            </button>
                        </div>
                    </div>
                @endforeach

                @error('criteria') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                <button type="button" wire:click="addCriterion"
                        class="w-full border border-dashed border-stone-300 px-3 py-2 text-xs text-stone-700 transition hover:border-[#C5A059] hover:text-stone-950">
                    + Ajouter un critère
                </button>
            </div>

            <button type="submit"
                    class="w-full bg-[#1A1A1A] hover:bg-[#C5A059] text-white text-xs uppercase tracking-[0.14em] font-semibold py-2.5 transition">
                {{ $editingId ? 'Enregistrer les modifications' : 'Ajouter la catégorie' }}
            </button>
        </form>

        {{-- Liste des catégories --}}
        <div class="lg:col-span-8 bg-white border border-stone-200">
            <div class="px-5 py-4 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h2 class="text-xs font-semibold uppercase tracking-[0.12em] text-stone-800">Catégories existantes</h2>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Rechercher..."
                       class="border border-stone-200 px-3 py-1.5 text-xs w-full sm:w-56 focus:outline-none focus:border-[#C5A059]">
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-stone-50 text-stone-500 uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="px-4 py-3">Ordre</th>
                            <th class="px-4 py-3">Nom / Slug</th>
                            <th class="px-4 py-3">Produits</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($categories as $category)
                            <tr>
                                <td class="px-4 py-3 text-stone-500 font-mono">{{ $category->sort_order }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-stone-900">{{ $category->name }}</div>
                                    <div class="text-[11px] text-stone-400 font-mono">{{ $category->slug }}</div>
                                </td>
                                <td class="px-4 py-3 text-stone-600">{{ $category->products_count }}</td>
                                <td class="px-4 py-3">
                                    <button type="button" wire:click="toggleActive({{ $category->id }})"
                                            class="px-2 py-0.5 rounded text-[10px] font-medium {{ $category->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <button type="button" wire:click="edit({{ $category->id }})"
                                            class="text-[#C5A059] hover:underline font-medium">
                                        Modifier
                                    </button>
                                    <button type="button" wire:click="delete({{ $category->id }})"
                                            wire:confirm="Supprimer cette catégorie ?"
                                            class="text-red-600 hover:underline">
                                        Supprimer
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-stone-400">
                                    Aucune catégorie trouvée.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3 border-t border-stone-100">
                {{ $categories->links() }}
            </div>
        </div>

    </div>
</div>
