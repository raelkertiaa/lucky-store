<x-layouts.admin title="Produk">
    {{-- Baris atas: filter + tombol tambah --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        {{-- Form GET: filter dikirim sebagai parameter URL (?q=...&kategori=...) --}}
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama aroma…"
                   class="w-48 rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">

            <select name="kategori" class="rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('kategori') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>

            <select name="status" class="rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
                <option value="">Semua status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>

            <button class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm hover:bg-gray-50">Terapkan</button>
            @if (request()->hasAny(['q', 'kategori', 'status']))
                <a href="{{ route('admin.products.index') }}" class="px-2 py-2 text-sm text-gray-500 hover:text-gray-700">Reset</a>
            @endif
        </form>

        <a href="{{ route('admin.products.create') }}"
           class="rounded-lg bg-gold px-4 py-2 text-center text-sm font-semibold text-gold-ink hover:bg-gold-light">
            + Tambah produk
        </a>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3 text-center">Total stok</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($products as $product)
                    <tr class="{{ $product->is_active ? '' : 'bg-gray-50 text-gray-400' }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                {{-- image_url = accessor di Model Product (placeholder jika belum ada foto) --}}
                                <img src="{{ $product->image_url }}" alt=""
                                     class="h-12 w-12 shrink-0 rounded-lg bg-charcoal object-cover">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $product->name }}</p>
                                    <div class="mt-1 flex gap-1">
                                        @if ($product->is_best_seller)
                                            <span class="rounded bg-gold/15 px-1.5 py-0.5 text-[11px] font-medium text-gold-dark">Best Seller</span>
                                        @endif
                                        @if ($product->is_featured_banner)
                                            <span class="rounded bg-blue-50 px-1.5 py-0.5 text-[11px] font-medium text-blue-700">Banner</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ $product->category->name }}</td>
                        <td class="px-4 py-3 text-center">
                            @php $total = (int) $product->stocks_sum_quantity; @endphp
                            <span class="{{ $total === 0 ? 'font-medium text-red-600' : '' }}">{{ $total }} botol</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            {{-- Klik badge untuk aktif/nonaktif --}}
                            <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                @csrf
                                @method('PATCH')
                                <button title="Klik untuk mengubah"
                                        class="rounded-full px-2 py-0.5 text-xs font-medium
                                               {{ $product->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-500' }}">
                                    {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.products.edit', $product) }}" class="font-medium text-gold-dark hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline"
                                  onsubmit="return confirm('Hapus produk {{ $product->name }}? Riwayat pesanan tetap aman.')">
                                @csrf
                                @method('DELETE')
                                <button class="ml-3 font-medium text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-gray-500">
                            {{ request()->hasAny(['q', 'kategori', 'status']) ? 'Tidak ada produk yang cocok dengan filter.' : 'Belum ada produk.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Navigasi halaman (otomatis dari paginate()) --}}
    <div class="mt-4">{{ $products->links() }}</div>
</x-layouts.admin>