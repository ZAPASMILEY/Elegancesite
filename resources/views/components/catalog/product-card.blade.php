@props(['product', 'currency', 'colorSwatches'])

@php
    $media = $product->media->firstWhere('is_primary', true) ?? $product->media->first();
    $rawPath = $media?->path ?? $media?->file_path ?? $media?->image_path ?? $media?->url ?? null;
    $imageUrl = null;

    if (filled($rawPath)) {
        $cleanPath = ltrim($rawPath, '/');
        if (\Illuminate\Support\Str::startsWith($cleanPath, ['http://', 'https://'])) {
            $imageUrl = $cleanPath;
        } elseif (\Illuminate\Support\Str::startsWith($cleanPath, 'storage/')) {
            $imageUrl = asset($cleanPath);
        } else {
            $imageUrl = asset('storage/'.$cleanPath);
        }
    }

    $displayPrice = $product->price_sale ?? $product->price_rent;
    $productColor = is_array($product->attributes) ? ($product->attributes['couleur'] ?? null) : null;
@endphp

<article {{ $attributes->merge(['class' => 'group flex flex-col border border-stone-200/80 bg-white']) }}>
    <a href="{{ route('product.show', $product->slug) }}" class="relative block aspect-[3/4] overflow-hidden bg-stone-100">
        @if($imageUrl)
            <img src="{{ $imageUrl }}"
                 alt="{{ $product->name }}"
                 onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
                 class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
            <div class="hidden h-full w-full flex flex-col items-center justify-center bg-[#FCF2E6] p-4 text-center text-stone-500">
                <span class="font-serif text-sm text-stone-800">{{ $product->name }}</span>
                <span class="mt-1 text-[10px] uppercase tracking-wider">Image indisponible</span>
            </div>
        @else
            <div class="flex h-full w-full flex-col items-center justify-center bg-[#FCF2E6] p-4 text-center text-stone-500">
                <span class="font-serif text-sm text-stone-800">{{ $product->name }}</span>
                <span class="mt-1 text-[10px] uppercase tracking-wider">Aucune photo</span>
            </div>
        @endif

        @if($product->is_available_rent && ! $product->is_available_sale)
            <span class="absolute left-2 top-2 bg-[#1A1A1A]/90 px-2 py-0.5 text-[10px] uppercase tracking-wider text-white">
                Location
            </span>
        @elseif($product->is_featured)
            <span class="absolute left-2 top-2 bg-[#C5A059] px-2 py-0.5 text-[10px] uppercase tracking-wider text-white">
                Coup de cœur
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col justify-between space-y-2 p-3">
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
               class="line-clamp-1 font-serif text-sm text-stone-950 hover:text-[#C5A059]">
                {{ $product->name }}
            </a>
        </div>

        <div class="flex items-center justify-between border-t border-stone-100 pt-1">
            <span class="text-xs font-semibold text-stone-900">
                {{ ! is_null($displayPrice) ? number_format($displayPrice, 0, ',', ' ').' '.$currency : 'Sur devis' }}
            </span>
            <span class="text-[10px] text-stone-400">{{ $product->category?->name }}</span>
        </div>
    </div>
</article>
