<div class="space-y-6">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-stone-200 p-4">
            <p class="text-[10px] uppercase tracking-wider text-stone-400">Catégories actives</p>
            <p class="text-2xl font-serif text-stone-900 mt-1">{{ $activeCategoriesCount }} / {{ $categoriesCount }}</p>
        </div>
        <div class="bg-white border border-stone-200 p-4">
            <p class="text-[10px] uppercase tracking-wider text-stone-400">Produits</p>
            <p class="text-2xl font-serif text-stone-900 mt-1">{{ $productsCount }}</p>
            <p class="text-[11px] text-[#C5A059] mt-0.5">{{ $featuredProductsCount }} mis en avant</p>
        </div>
        <div class="bg-white border border-stone-200 p-4">
            <p class="text-[10px] uppercase tracking-wider text-stone-400">Commandes</p>
            <p class="text-2xl font-serif text-stone-900 mt-1">{{ $ordersCount }}</p>
            <p class="text-[11px] text-amber-700 mt-0.5">{{ $pendingOrdersCount }} en attente</p>
        </div>
        <div class="bg-white border border-stone-200 p-4">
            <p class="text-[10px] uppercase tracking-wider text-stone-400">RDV &amp; Avis à valider</p>
            <p class="text-2xl font-serif text-stone-900 mt-1">{{ $appointmentsCount }}</p>
            <p class="text-[11px] text-stone-500 mt-0.5">{{ $pendingReviewsCount }} avis en attente</p>
        </div>
    </div>

    <div class="bg-white border border-stone-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-200 flex items-center justify-between">
            <h2 class="font-serif text-lg text-[#1A1A1A]">Dernières créations</h2>
            <a href="{{ route('admin.products') }}" class="text-xs uppercase tracking-wider text-[#C5A059] hover:underline">
                Gérer les produits &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-[#FAF8F5] border-b border-stone-200 text-[10px] uppercase tracking-wider text-stone-500">
                        <th class="py-3 px-4">Modèle</th>
                        <th class="py-3 px-4">Catégorie</th>
                        <th class="py-3 px-4">Vente</th>
                        <th class="py-3 px-4">Location</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($recentProducts as $product)
                        <tr>
                            <td class="py-3 px-4 font-medium text-stone-900">{{ $product->name }}</td>
                            <td class="py-3 px-4 text-stone-500">{{ $product->category?->name ?? '—' }}</td>
                            <td class="py-3 px-4 text-stone-800">
                                {{ ! is_null($product->price_sale) ? number_format((float) $product->price_sale, 0, ',', ' ') : '—' }}
                            </td>
                            <td class="py-3 px-4 text-stone-800">
                                {{ ! is_null($product->price_rent) ? number_format((float) $product->price_rent, 0, ',', ' ') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-stone-400">Aucun produit enregistré.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
