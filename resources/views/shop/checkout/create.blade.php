<x-layouts.shop title="Checkout">
    <section class="mx-auto max-w-3xl px-5 pt-12">
        <h1 class="font-serif text-5xl text-ivory">Checkout</h1>

        {{-- Ringkasan --}}
        <div class="mt-10 space-y-8">
            @if ($ready->isNotEmpty())
                <div>
                    <h2 class="font-serif text-2xl italic text-ivory">Pesanan ready</h2>
                    <ul class="mt-3 space-y-1 text-[15px] text-silver">
                        @foreach ($ready as $item)
                            <li class="flex justify-between"><span>{{ $item->aroma_name }} {{ $item->size->size_label }} × {{ $item->quantity }}</span><span class="text-ivory">{{ rb($item->subtotal()) }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-sm text-muted">Bayar dalam {{ $deadlineHours }} jam setelah pesanan dibuat. Stok kami simpan untukmu selama itu.</p>
                </div>
            @endif

            @if ($preorder->isNotEmpty())
                <div>
                    <h2 class="font-serif text-2xl italic text-ivory">Pre-order</h2>
                    <ul class="mt-3 space-y-1 text-[15px] text-silver">
                        @foreach ($preorder as $item)
                            <li class="flex justify-between"><span>{{ $item->aroma_name }} {{ $item->size->size_label }} × {{ $item->quantity }}</span><span>{{ rb($item->subtotal()) }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-sm text-muted">Belum perlu bayar. Owner mengecek ke toko utama dulu, lalu mengirim tagihan lewat WhatsApp.</p>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-12 space-y-8 border-t border-charcoal-line pt-10">
            @csrf
            <div>
                <label for="delivery_address" class="block text-[15px] text-ivory">Alamat antar</label>
                @if ($deliveryArea)
                    <p class="mt-1 text-sm text-muted">Pengantaran untuk area {{ $deliveryArea }}.</p>
                @endif
                <textarea id="delivery_address" name="delivery_address" rows="3" required
                          class="mt-3 w-full border border-charcoal-line bg-transparent text-ivory placeholder:text-muted focus:border-gold focus:ring-0"
                          placeholder="Nama jalan, nomor rumah, patokan">{{ old('delivery_address', auth()->user()->address) }}</textarea>
                @error('delivery_address') <p class="mt-2 text-sm text-red-300">{{ $message }}</p> @enderror
                <label class="mt-3 flex items-center gap-2 text-sm text-silver">
                    <input type="checkbox" name="save_address" value="1" checked
                           class="rounded-none border-charcoal-line bg-transparent text-gold focus:ring-gold focus:ring-offset-onyx">
                    Simpan sebagai alamat utama
                </label>
            </div>

            <div>
                <label for="customer_notes" class="block text-[15px] text-ivory">Catatan <span class="text-muted">(opsional)</span></label>
                <input id="customer_notes" name="customer_notes" value="{{ old('customer_notes') }}" maxlength="500"
                       placeholder="Antar sore, titip di pos satpam, dan sebagainya"
                       class="mt-2 w-full border-0 border-b border-charcoal-line bg-transparent px-0 text-ivory placeholder:text-muted focus:border-gold focus:ring-0">
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('cart.index') }}" class="text-[15px] text-silver hover:text-ivory">Kembali ke keranjang</a>
                <button class="bg-gold px-8 py-3 text-[15px] font-medium text-gold-ink hover:bg-gold-light">Buat pesanan</button>
            </div>
        </form>
    </section>
</x-layouts.shop>