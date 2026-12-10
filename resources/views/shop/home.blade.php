<x-layouts.shop>

    {{-- ===== HERO ===== --}}
    <section class="mx-auto max-w-6xl px-5 pt-12 sm:pt-16">
        @if ($banners->isNotEmpty())
            <div class="grid" x-data="{ i: 0, n: {{ $banners->count() }} }"
                 x-init="if (n > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(() => i = (i + 1) % n, 6000)">

                @foreach ($banners as $index => $banner)
                    <div x-show="i === {{ $index }}"
     x-transition:enter="transition-opacity duration-500 delay-300"
     x-transition:enter-start="opacity-0"
     x-transition:leave="transition-opacity duration-300"
     x-transition:leave-end="opacity-0"
     class="grid items-end gap-10 [grid-area:1/1] md:grid-cols-[1.3fr_1fr]">
                        <div>
                            {{-- Nama aroma = elemen utama halaman --}}
                            <h1 class="font-serif text-6xl leading-[0.92] tracking-tight text-ivory sm:text-7xl lg:text-8xl">
                                {{ $banner->name }}
                            </h1>
                            @if ($banner->description)
                                <p class="mt-6 max-w-[36ch] text-[17px] leading-relaxed text-silver">{{ $banner->description }}</p>
                            @endif

                            <dl class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-[15px]">
                                @foreach ($sizes as $size)
                                    <div class="flex gap-2">
                                        <dt class="text-muted">{{ $size->size_label }}</dt>
                                        <dd class="text-ivory">{{ rb($size->price) }}</dd>
                                    </div>
                                @endforeach
                            </dl>

                            @if (Route::has('catalog.show'))
                                <a href="{{ route('catalog.show', $banner) }}"
                                   class="mt-8 inline-block bg-gold px-6 py-3 text-[15px] font-medium text-gold-ink hover:bg-gold-light">
                                    Pilih ukuran
                                </a>
                            @endif
                        </div>

                       <img src="{{ $banner->promo_image_url }}" alt="Poster {{ $banner->name }}"
     class="h-auto max-h-[440px] w-auto max-w-full rounded-xl md:justify-self-end">
                    </div>
                @endforeach
            </div>

            @if ($banners->count() > 1)
                <div class="mt-8 flex gap-3" role="tablist" aria-label="Pilih promo">
                    @foreach ($banners as $index => $banner)
                        <button @click="$root.querySelector('[x-data]') ; i = {{ $index }}" x-data
                                class="hidden"></button>
                    @endforeach
                </div>
            @endif
        @else
            <h1 class="max-w-3xl font-serif text-5xl leading-[0.95] text-ivory sm:text-7xl">
                Parfum berkualitas, harga bersahabat.
            </h1>
            <p class="mt-6 max-w-[42ch] text-[17px] leading-relaxed text-silver">
                Pilih aroma yang ready untuk langsung diantar, atau pre-order aroma yang belum ada di rak.
            </p>
            @if (Route::has('catalog.index'))
                <a href="{{ route('catalog.index') }}"
                   class="mt-8 inline-block bg-gold px-6 py-3 text-[15px] font-medium text-gold-ink hover:bg-gold-light">Lihat semua aroma</a>
            @endif
        @endif
    </section>

    {{-- ===== RAK BEST SELLER ===== --}}
    <section class="mx-auto mt-24 max-w-6xl px-5">
        <div class="mb-8 flex flex-wrap items-baseline justify-between gap-4">
            <h2 class="font-serif text-3xl italic text-ivory">Paling sering dipesan</h2>
            @if (Route::has('catalog.index'))
                <a href="{{ route('catalog.index') }}" class="border-b border-gold pb-0.5 text-[15px] text-ivory hover:text-gold">Lihat semua aroma</a>
            @endif
        </div>

        @if ($bestSellers->isNotEmpty())
            {{-- gap-x-0 supaya garis rak tiap item menyambung --}}
            <div class="grid grid-cols-2 gap-y-14 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($bestSellers as $product)
                    <x-shop.shelf-item :product="$product" />
                @endforeach
            </div>
        @else
            <p class="border-b-2 border-gold pb-6 text-silver">Rak ini masih kosong. Owner sedang menata aroma unggulan.</p>
        @endif

        @if ($categories->isNotEmpty())
            <p class="mt-12 text-[15px] text-muted">
                Cari berdasarkan karakter aroma:
                @foreach ($categories as $category)
                    <a href="{{ Route::has('catalog.index') ? route('catalog.index', ['kategori' => $category->id]) : '#' }}"
                       class="ml-3 text-silver underline decoration-charcoal-line underline-offset-4 hover:text-gold hover:decoration-gold">{{ $category->name }}</a>
                @endforeach
            </p>
        @endif
    </section>

    {{-- ===== CARA PESAN ===== --}}
    <section class="mx-auto mt-24 max-w-6xl border-t border-charcoal-line px-5 pt-14">
        <h2 class="font-serif text-3xl italic text-ivory">Cara pesan</h2>
        <div class="mt-10 grid gap-12 md:grid-cols-2">
            <div>
                <h3 class="font-serif text-2xl text-ivory">Kalau stoknya ada</h3>
                <ol class="mt-4 list-decimal space-y-2 pl-5 text-[15px] leading-relaxed text-silver marker:text-muted">
                    <li>Pilih aroma dan ukuran yang ready.</li>
                    <li>Bayar lewat QRIS, transfer, e-wallet, atau bayar di tempat.</li>
                    <li>Owner mengantar pesananmu.</li>
                </ol>
            </div>
            <div>
                <h3 class="font-serif text-2xl text-ivory">Kalau belum ada di rak</h3>
                <ol class="mt-4 list-decimal space-y-2 pl-5 text-[15px] leading-relaxed text-silver marker:text-muted">
                    <li>Ajukan pre-order, boleh dengan mengetik nama aroma sendiri.</li>
                    <li>Owner mengecek ke toko utama dan mengirim tagihan lewat WhatsApp.</li>
                    <li>Setelah dibayar, pesanan siap paling lambat H+{{ \App\Models\Setting::get('max_pickup_days', 3) }}.</li>
                </ol>
                @if (Route::has('preorder.create'))
                    <a href="{{ route('preorder.create') }}" class="mt-6 inline-block border-b border-gold pb-0.5 text-[15px] text-ivory hover:text-gold">Ajukan pre-order</a>
                @endif
            </div>
        </div>
    </section>
</x-layouts.shop>