@php $stock = $item->type === 'ready' ? $item->availableStock() : null; @endphp

<li class="flex flex-wrap items-center gap-x-6 gap-y-3 py-5">
    @if ($item->product)
        <img src="{{ $item->product->image_url }}" alt="" class="h-16 w-16 object-contain mix-blend-lighten">
    @else
        {{-- Aroma bebas: tanpa foto --}}
        <span class="flex h-16 w-16 items-center justify-center border border-charcoal-line font-serif text-2xl text-muted">?</span>
    @endif

    <div class="min-w-0 flex-1">
        <p class="font-serif text-xl text-ivory">{{ $item->aroma_name }}</p>
        <p class="text-sm text-muted">
            {{ $item->size->size_label }} · {{ rb($item->size->price) }}
            @if (! $item->product_id) · aroma di luar katalog @endif
        </p>
        @if ($item->notes)
            <p class="mt-1 text-sm text-silver">Catatan: {{ $item->notes }}</p>
        @endif
        @if ($stock !== null && $item->quantity > $stock)
            <p class="mt-1 text-sm text-red-300">Stok tinggal {{ $stock }}. Kurangi jumlahnya sebelum checkout.</p>
        @endif
    </div>

    {{-- Ubah jumlah: setiap tombol mengirim form PATCH dengan angka baru --}}
    <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center border border-charcoal-line">
        @csrf @method('PATCH')
        <button name="quantity" value="{{ max(1, $item->quantity - 1) }}" class="px-3 py-1.5 text-silver hover:text-ivory" aria-label="Kurangi">−</button>
        <span class="w-8 text-center text-ivory">{{ $item->quantity }}</span>
        <button name="quantity" value="{{ $item->quantity + 1 }}" class="px-3 py-1.5 text-silver hover:text-ivory" aria-label="Tambah">+</button>
    </form>

    <p class="w-24 text-right text-ivory">{{ rb($item->subtotal()) }}</p>

    <form method="POST" action="{{ route('cart.destroy', $item) }}">
        @csrf @method('DELETE')
        <button class="text-sm text-muted hover:text-red-300">Hapus</button>
    </form>
</li>