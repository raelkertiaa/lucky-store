<x-layouts.shop title="Semua aroma">
    <section class="mx-auto max-w-6xl px-5 pt-12">
        <h1 class="font-serif text-5xl text-ivory sm:text-6xl">
            {{ $activeCategory ? $activeCategory->name : 'Semua aroma' }}
        </h1>
        <p class="mt-3 text-[15px] text-silver">
            {{ $products->total() }} aroma. Yang belum ready tetap bisa kamu pre-order.
        </p>

        {{-- Filter kategori: teks biasa, yang aktif bergaris bawah emas --}}
        <nav class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-[15px]" aria-label="Kategori aroma">
            <a href="{{ route('catalog.index', request()->except(['kategori', 'page'])) }}"
               class="pb-1 {{ ! $activeCategory ? 'border-b border-gold text-ivory' : 'text-silver hover:text-ivory' }}">Semua</a>
            @foreach ($categories as $category)
                <a href="{{ route('catalog.index', array_merge(request()->except('page'), ['kategori' => $category->id])) }}"
                   class="pb-1 {{ $activeCategory?->id === $category->id ? 'border-b border-gold text-ivory' : 'text-silver hover:text-ivory' }}">{{ $category->name }}</a>
            @endforeach
        </nav>

        {{-- Cari + hanya ready --}}
        <form method="GET" class="mt-6 flex flex-wrap items-center gap-4">
            @if ($activeCategory) <input type="hidden" name="kategori" value="{{ $activeCategory->id }}"> @endif
            <label class="sr-only" for="q">Cari aroma</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama aroma"
                   class="w-64 border-0 border-b border-charcoal-line bg-transparent px-0 text-[15px] text-ivory placeholder:text-muted focus:border-gold focus:ring-0">
            <label class="flex items-center gap-2 text-[15px] text-silver">
                <input type="checkbox" name="ready" value="1" @checked(request()->boolean('ready')) onchange="this.form.submit()"
                       class="rounded-none border-charcoal-line bg-transparent text-gold focus:ring-gold focus:ring-offset-onyx">
                Hanya yang ready
            </label>
            <button class="text-[15px] text-gold hover:text-gold-light">Cari</button>
        </form>
    </section>

    <section class="mx-auto mt-14 max-w-6xl px-5">
        @if ($products->isNotEmpty())
            <div class="grid grid-cols-2 gap-y-14 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-shop.shelf-item :product="$product" />
                @endforeach
            </div>

            {{ $products->links('shop.pagination') }}
        @else
            <div class="border-b-2 border-gold pb-8">
                <p class="font-serif text-2xl text-ivory">Aroma yang kamu cari belum ada di rak.</p>
                <p class="mt-2 text-[15px] text-silver">Coba kata lain, atau ajukan pre-order dengan menuliskan nama aromanya.</p>
                @if (Route::has('preorder.create'))
                    <a href="{{ route('preorder.create', ['aroma' => request('q')]) }}"
                       class="mt-5 inline-block border-b border-gold pb-0.5 text-[15px] text-ivory hover:text-gold">Ajukan pre-order</a>
                @endif
            </div>
        @endif
    </section>
</x-layouts.shop>