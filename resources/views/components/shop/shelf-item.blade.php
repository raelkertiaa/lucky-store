@props(['product'])

@php
    // Ukuran aktif yang ada stoknya
    $readyStocks = $product->stocks->filter(fn ($s) => $s->size?->is_active && $s->quantity > 0);
    $activeStocks = $product->stocks->filter(fn ($s) => $s->size?->is_active);

    $isReady = $readyStocks->isNotEmpty();
    // Harga terendah: dari ukuran ready jika ada, kalau tidak dari semua ukuran aktif
    $fromPrice = ($isReady ? $readyStocks : $activeStocks)->min(fn ($s) => $s->size->price);

    $url = Route::has('catalog.show') ? route('catalog.show', $product) : null;
@endphp

{{-- Garis bawah emas di setiap item menyambung jadi satu "rak" per baris (grid tanpa jarak horizontal) --}}
<a @if ($url) href="{{ $url }}" @endif class="group block focus:outline-none">
    <div class="flex aspect-[4/5] items-end justify-center border-b-2 border-gold px-3">
        {{-- mix-blend-lighten: latar gelap foto menyatu dengan hitam halaman --}}
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
             class="max-h-full w-full object-contain mix-blend-lighten">
    </div>

    <div class="px-3 pt-4">
        <p class="font-serif text-xl leading-tight text-ivory group-hover:text-gold-light group-focus-visible:underline">
            {{ $product->name }}
        </p>
        <p class="mt-1 text-sm text-muted">{{ $product->category->name }}</p>
        <p class="mt-2 text-sm {{ $isReady ? 'text-gold-light' : 'text-silver' }}">
            {{ $isReady ? 'Ready' : 'Pre-order' }}@if ($fromPrice), dari {{ rb($fromPrice) }}@endif
        </p>
        @if ($product->is_best_seller)
            <p class="mt-1 text-xs text-muted">Best seller</p>
        @endif
    </div>
</a>