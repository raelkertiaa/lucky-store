@php
    // Data ukuran untuk Alpine: id, label, harga, stok
    $sizeData = $stocks->map(fn ($s) => [
        'id' => $s->size->id,
        'label' => $s->size->size_label,
        'price' => (int) $s->size->price,
        'priceText' => rb($s->size->price),
        'qty' => $s->quantity,
    ])->values();
    // Ukuran pertama yang ready dipilih otomatis; jika tidak ada, ukuran pertama
    $defaultId = optional($stocks->firstWhere('quantity', '>', 0) ?? $stocks->first())->size->id ?? null;
@endphp

<x-layouts.shop :title="$product->name">
    <article class="mx-auto max-w-6xl px-5 pt-10"
             x-data="{
                sizes: @js($sizeData),
                selectedId: @js($defaultId),
                qty: 1,
                get selected() { return this.sizes.find(s => s.id === this.selectedId) },
                get ready() { return this.selected && this.selected.qty > 0 },
             }">

        <a href="{{ route('catalog.index') }}" class="text-[15px] text-silver hover:text-ivory">Kembali ke katalog</a>

        <div class="mt-8 grid gap-12 md:grid-cols-2">
            {{-- Foto botol di atas rak --}}
            <div class="flex aspect-square items-end justify-center border-b-2 border-gold">
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                     class="max-h-full w-full object-contain mix-blend-lighten">
            </div>

            <div>
                <p class="text-[15px] text-muted">
                    <a href="{{ route('catalog.index', ['kategori' => $product->category_id]) }}" class="hover:text-ivory">{{ $product->category->name }}</a>
                    @if ($product->is_best_seller) , best seller @endif
                </p>
                <h1 class="mt-2 font-serif text-5xl leading-[0.95] text-ivory sm:text-6xl">{{ $product->name }}</h1>

                @if ($product->description)
                    <p class="mt-6 max-w-[48ch] text-[17px] leading-relaxed text-silver">{{ $product->description }}</p>
                @endif

                {{-- Pilihan ukuran --}}
                @if ($stocks->isNotEmpty())
                    <fieldset class="mt-10">
                        <legend class="text-[15px] text-ivory">Ukuran</legend>
                        <div class="mt-3 divide-y divide-charcoal-line border-y border-charcoal-line">
                            <template x-for="size in sizes" :key="size.id">
                                <label class="flex cursor-pointer items-center gap-4 py-3 text-[15px]">
                                    <input type="radio" name="size" :value="size.id" x-model.number="selectedId"
                                           @change="qty = 1"
                                           class="border-charcoal-line bg-transparent text-gold focus:ring-gold focus:ring-offset-onyx">
                                    <span class="w-16 text-ivory" x-text="size.label"></span>
                                    <span class="text-gold-light" x-text="size.priceText"></span>
                                    <span class="ml-auto text-sm"
                                          :class="size.qty > 0 ? 'text-silver' : 'text-muted'"
                                          x-text="size.qty > 0 ? 'Ready, sisa ' + size.qty : 'Pre-order'"></span>
                                </label>
                            </template>
                        </div>
                    </fieldset>

                    {{-- Jumlah + tombol --}}
                    <div class="mt-8 flex flex-wrap items-center gap-6">
                        <div class="flex items-center border border-charcoal-line">
                            <button type="button" @click="qty = Math.max(1, qty - 1)" class="px-4 py-2.5 text-silver hover:text-ivory" aria-label="Kurangi">−</button>
                            <span class="w-10 text-center text-ivory" x-text="qty"></span>
                            {{-- Ready: maksimal = stok. Pre-order: maksimal 20 --}}
                            <button type="button" @click="qty = Math.min(ready ? selected.qty : 20, qty + 1)" class="px-4 py-2.5 text-silver hover:text-ivory" aria-label="Tambah">+</button>
                        </div>

                        @if (Route::has('cart.store'))
                            <form method="POST" action="{{ route('cart.store') }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="product_size_id" :value="selectedId">
                                <input type="hidden" name="quantity" :value="qty">
                                <input type="hidden" name="type" :value="ready ? 'ready' : 'preorder'">
                                <button class="bg-gold px-6 py-3 text-[15px] font-medium text-gold-ink hover:bg-gold-light"
                                        x-text="ready ? 'Masukkan keranjang' : 'Pre-order ukuran ini'"></button>
                            </form>
                        @else
                            <p class="text-sm text-muted">Pemesanan dibuka setelah fitur keranjang selesai.</p>
                        @endif
                    </div>

                    <p class="mt-4 text-sm text-muted" x-show="!ready" x-cloak>
                        Ukuran ini sedang kosong. Owner akan mengecek ke toko utama, lalu mengirim tagihan lewat WhatsApp.
                    </p>
                @else
                    <p class="mt-10 text-[15px] text-silver">Ukuran untuk aroma ini belum tersedia.</p>
                @endif
                
            </div>
        </div>
        
    </article>

    {{-- Aroma sejenis --}}
    @if ($related->isNotEmpty())
        <section class="mx-auto mt-24 max-w-6xl px-5">
            <h2 class="mb-8 font-serif text-3xl italic text-ivory">Aroma {{ strtolower($product->category->name) }} lainnya</h2>
            <div class="grid grid-cols-2 gap-y-14 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($related as $item)
                    <x-shop.shelf-item :product="$item" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.shop>