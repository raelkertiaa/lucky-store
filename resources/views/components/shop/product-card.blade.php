@props(['product', 'startingPrice' => null])

@php
    $ready = $product->readyStockCount();
    // Link ke detail produk (aktif di Langkah 3.2)
    $url = Route::has('catalog.show') ? route('catalog.show', $product) : '#';
@endphp

<a href="{{ $url }}"
   class="group flex flex-col overflow-hidden rounded-xl border border-charcoal-line bg-charcoal transition hover:-translate-y-0.5 hover:border-gold/60">
    <div class="relative aspect-square overflow-hidden bg-charcoal-light">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
             class="h-full w-full object-cover transition duration-300 group-hover:scale-105">

        @if ($product->is_best_seller)
            <span class="absolute left-2 top-2 rounded-md bg-gold px-2 py-0.5 text-[11px] font-semibold text-gold-ink">Best Seller</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-3">
        <p class="font-serif text-base leading-snug text-ivory">{{ $product->name }}</p>
        <p class="mt-0.5 text-xs text-silver">{{ $product->category->name }}</p>

        <div class="mt-auto pt-3">
            @if ($startingPrice)
                <p class="text-sm font-semibold text-gold-light">mulai {{ rupiah($startingPrice) }}</p>
            @endif
            {{-- Ready jika minimal satu ukuran aktif ada stok; selain itu hanya bisa Pre-Order --}}
            @if ($ready > 0)
                <p class="mt-1 text-[11px] text-emerald-400">● Ready stock</p>
            @else
                <p class="mt-1 text-[11px] text-silver">○ Pre-Order</p>
            @endif
        </div>
    </div>
</a>