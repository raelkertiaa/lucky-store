<x-layouts.admin title="Stok">
    {{-- Seluruh halaman satu komponen Alpine: menyimpan data sel yang sedang diklik --}}
    <div x-data="{
            open: false,
            tab: 'restock',
            cell: { label: '', qty: 0, restockUrl: '', adjustUrl: '' },
            show(data) { this.cell = data; this.tab = 'restock'; this.open = true; }
         }">

        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" class="flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari aroma…"
                       class="w-48 rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
                <select name="filter" class="rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
                    <option value="">Semua produk</option>
                    <option value="menipis" @selected(request('filter') === 'menipis')>Menipis / habis</option>
                </select>
                <button class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm hover:bg-gray-50">Terapkan</button>
            </form>

            <a href="{{ route('admin.stocks.history') }}" class="text-sm font-medium text-gold-dark hover:underline">
                Lihat riwayat stok →
            </a>
        </div>

        {{-- Keterangan warna --}}
        <div class="mb-3 flex flex-wrap gap-4 text-xs text-gray-500">
            <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-green-100 ring-1 ring-green-300"></span> Aman</span>
            <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-amber-100 ring-1 ring-amber-300"></span> Menipis</span>
            <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-red-100 ring-1 ring-red-300"></span> Habis</span>
            <span>Klik angka untuk restock / koreksi.</span>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Produk</th>
                        @foreach ($sizes as $size)
                            <th class="px-4 py-3 text-center">
                                {{ $size->size_label }}
                                @unless ($size->is_active) <span class="block text-[10px] font-normal normal-case text-gray-400">nonaktif</span> @endunless
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($products as $product)
                        {{-- keyBy: ubah koleksi stok jadi "kamus" berdasarkan id ukuran, supaya mudah dicari per kolom --}}
                        @php $stocks = $product->stocks->keyBy('product_size_id'); @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->image_url }}" alt="" class="h-9 w-9 rounded-md bg-charcoal object-cover">
                                    <span class="font-medium {{ $product->is_active ? 'text-gray-900' : 'text-gray-400' }}">{{ $product->name }}</span>
                                </div>
                            </td>

                            @foreach ($sizes as $size)
                                @php
                                    $stock = $stocks->get($size->id);
                                    $color = match ($stock?->status()) {
                                        'out' => 'bg-red-50 text-red-700 ring-red-200 hover:bg-red-100',
                                        'low' => 'bg-amber-50 text-amber-700 ring-amber-200 hover:bg-amber-100',
                                        default => 'bg-green-50 text-green-700 ring-green-200 hover:bg-green-100',
                                    };
                                @endphp
                                <td class="px-4 py-3 text-center">
                                    @if ($stock)
                                        <button type="button"
                                                class="min-w-12 rounded-lg px-3 py-1.5 font-semibold ring-1 transition {{ $color }}"
                                                @click="show(@js([
                                                    'label' => $product->name . ' ' . $size->size_label,
                                                    'qty' => $stock->quantity,
                                                    'restockUrl' => route('admin.stocks.restock', $stock),
                                                    'adjustUrl' => route('admin.stocks.adjust', $stock),
                                                ]))">
                                            {{ $stock->quantity }}
                                        </button>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ $sizes->count() + 1 }}" class="px-4 py-10 text-center text-gray-500">Belum ada produk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $products->links() }}</div>

        {{-- ===== MODAL ===== --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             @keydown.escape.window="open = false">
            <div @click.outside="open = false" class="w-full max-w-md rounded-xl bg-white shadow-xl">
                <div class="border-b border-gray-100 px-6 py-4">
                    <p class="font-semibold text-gray-900" x-text="cell.label"></p>
                    <p class="text-sm text-gray-500">Stok sekarang: <span class="font-semibold" x-text="cell.qty"></span> botol</p>
                </div>

                {{-- Tab --}}
                <div class="flex border-b border-gray-100 text-sm">
                    <button type="button" @click="tab = 'restock'" class="flex-1 py-3 font-medium"
                            :class="tab === 'restock' ? 'border-b-2 border-gold text-gray-900' : 'text-gray-500'">Restock (barang masuk)</button>
                    <button type="button" @click="tab = 'adjust'" class="flex-1 py-3 font-medium"
                            :class="tab === 'adjust' ? 'border-b-2 border-gold text-gray-900' : 'text-gray-500'">Koreksi</button>
                </div>

                {{-- Form restock: action diisi dinamis lewat :action --}}
                <form x-show="tab === 'restock'" method="POST" :action="cell.restockUrl" class="space-y-4 p-6">
                    @csrf
                    <x-admin.input label="Jumlah masuk" name="quantity" type="number" min="1" required hint="Ditambahkan ke stok sekarang." />
                    <x-admin.input label="Catatan (opsional)" name="notes" placeholder="Ambil dari toko utama" />
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="open = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm">Batal</button>
                        <button class="rounded-lg bg-gold px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Tambah stok</button>
                    </div>
                </form>

                <form x-show="tab === 'adjust'" method="POST" :action="cell.adjustUrl" class="space-y-4 p-6">
                    @csrf
                    <x-admin.input label="Stok sebenarnya" name="actual_quantity" type="number" min="0" required
                                   hint="Isi hasil hitung fisik. Selisihnya dicatat otomatis." />
                    <x-admin.input label="Alasan" name="notes" required placeholder="Botol pecah / salah hitung" />
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="open = false" class="rounded-lg border border-gray-300 px-4 py-2 text-sm">Batal</button>
                        <button class="rounded-lg bg-gold px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">Simpan koreksi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>