<x-layouts.shop title="Keranjang">
    <section class="mx-auto max-w-4xl px-5 pt-12">
        <h1 class="font-serif text-5xl text-ivory">Keranjang</h1>

        @if ($ready->isEmpty() && $preorder->isEmpty())
            <div class="mt-10 border-b-2 border-gold pb-8">
                <p class="text-[17px] text-silver">Keranjangmu masih kosong.</p>
                <div class="mt-5 flex gap-6 text-[15px]">
                    <a href="{{ route('catalog.index') }}" class="border-b border-gold pb-0.5 text-ivory hover:text-gold">Lihat katalog</a>
                    <a href="{{ route('preorder.create') }}" class="text-silver hover:text-ivory">Pre-order aroma lain</a>
                </div>
            </div>
        @else
            {{-- ===== READY ===== --}}
            @if ($ready->isNotEmpty())
                <h2 class="mt-12 font-serif text-2xl italic text-ivory">Ready, langsung diantar</h2>
                <ul class="mt-4 divide-y divide-charcoal-line border-y border-charcoal-line">
                    @foreach ($ready as $item)
                        @include('shop.cart._row', ['item' => $item])
                    @endforeach
                </ul>
                <p class="mt-4 text-right text-[15px] text-silver">Subtotal ready <span class="ml-3 text-lg text-gold-light">{{ rupiah($readyTotal) }}</span></p>
            @endif

            {{-- ===== PRE-ORDER ===== --}}
            @if ($preorder->isNotEmpty())
                <h2 class="mt-14 font-serif text-2xl italic text-ivory">Pre-order, dicek owner dulu</h2>
                <ul class="mt-4 divide-y divide-charcoal-line border-y border-charcoal-line">
                    @foreach ($preorder as $item)
                        @include('shop.cart._row', ['item' => $item])
                    @endforeach
                </ul>
                <p class="mt-4 text-right text-[15px] text-silver">Perkiraan <span class="ml-3 text-lg text-ivory">{{ rupiah($preorderTotal) }}</span></p>
                <p class="mt-1 text-right text-sm text-muted">Tagihan final dikirim setelah owner memastikan stok di toko utama.</p>
            @endif

            {{-- ===== AKSI ===== --}}
            <div class="mt-14 flex flex-col-reverse items-start gap-6 border-t border-charcoal-line pt-8 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('preorder.create') }}" class="text-[15px] text-silver hover:text-ivory">Tambah pre-order aroma lain</a>

                @if (Route::has('checkout.store'))
                    <form method="POST" action="{{ route('checkout.store') }}">
                        @csrf
                        <button class="bg-gold px-8 py-3 text-[15px] font-medium text-gold-ink hover:bg-gold-light">Lanjut checkout</button>
                    </form>
                @else
                    <p class="text-sm text-muted">Checkout dibuka di tahap berikutnya.</p>
                @endif
            </div>

            @if ($ready->isNotEmpty() && $preorder->isNotEmpty())
                <p class="mt-4 text-sm text-muted">Saat checkout, item ready dan pre-order dibuat sebagai dua pesanan terpisah, supaya yang ready bisa diantar duluan.</p>
            @endif
        @endif
    </section>
</x-layouts.shop>