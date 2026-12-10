<x-layouts.shop title="Pre-order">
    <section class="mx-auto max-w-2xl px-5 pt-12">
        <h1 class="font-serif text-5xl text-ivory">Pre-order</h1>
        <p class="mt-4 max-w-[52ch] text-[17px] leading-relaxed text-silver">
            Tulis aroma yang kamu cari, meski belum ada di katalog. Owner akan mengecek ke toko utama,
            lalu mengirim tagihan lewat WhatsApp kalau aromanya tersedia.
        </p>

        <form method="POST" action="{{ route('preorder.store') }}" class="mt-10 space-y-8">
            @csrf

            <div>
                <label for="aroma_name" class="block text-[15px] text-ivory">Nama aroma</label>
                <input id="aroma_name" name="aroma_name" value="{{ old('aroma_name', $aroma) }}" required maxlength="150"
                       placeholder="Misalnya Sauvage, Baccarat Rouge, Vanilla Oud"
                       class="mt-2 w-full border-0 border-b border-charcoal-line bg-transparent px-0 text-xl text-ivory placeholder:text-muted focus:border-gold focus:ring-0">
                @error('aroma_name') <p class="mt-2 text-sm text-red-300">{{ $message }}</p> @enderror
            </div>

            <fieldset>
                <legend class="text-[15px] text-ivory">Ukuran</legend>
                <div class="mt-3 flex flex-wrap gap-6">
                    @foreach ($sizes as $size)
                        <label class="flex items-center gap-2 text-[15px] text-silver">
                            <input type="radio" name="product_size_id" value="{{ $size->id }}" required
                                   @checked(old('product_size_id', $sizes->first()->id) == $size->id)
                                   class="border-charcoal-line bg-transparent text-gold focus:ring-gold focus:ring-offset-onyx">
                            {{ $size->size_label }} <span class="text-gold-light">{{ rb($size->price) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('product_size_id') <p class="mt-2 text-sm text-red-300">{{ $message }}</p> @enderror
            </fieldset>

            <div class="grid gap-8 sm:grid-cols-[120px_1fr]">
                <div>
                    <label for="quantity" class="block text-[15px] text-ivory">Jumlah</label>
                    <input id="quantity" type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="20" required
                           class="mt-2 w-full border-0 border-b border-charcoal-line bg-transparent px-0 text-ivory focus:border-gold focus:ring-0">
                    @error('quantity') <p class="mt-2 text-sm text-red-300">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="notes" class="block text-[15px] text-ivory">Catatan <span class="text-muted">(opsional)</span></label>
                    <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255"
                           placeholder="Versi pria, yang lebih manis, dan sebagainya"
                           class="mt-2 w-full border-0 border-b border-charcoal-line bg-transparent px-0 text-ivory placeholder:text-muted focus:border-gold focus:ring-0">
                </div>
            </div>

            <button class="bg-gold px-8 py-3 text-[15px] font-medium text-gold-ink hover:bg-gold-light">Masukkan keranjang</button>
        </form>
    </section>
</x-layouts.shop>