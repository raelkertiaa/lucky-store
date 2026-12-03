<x-layouts.admin title="Riwayat Stok">
    <a href="{{ route('admin.stocks.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Kembali ke stok</a>

    <form method="GET" class="mb-4 mt-4 flex flex-wrap gap-2">
        <select name="produk" class="rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
            <option value="">Semua produk</option>
            @foreach ($products as $p)
                <option value="{{ $p->id }}" @selected(request('produk') == $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
        <select name="jenis" class="rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
            <option value="">Semua jenis</option>
            <option value="restock" @selected(request('jenis') === 'restock')>Restock</option>
            <option value="sale_hold" @selected(request('jenis') === 'sale_hold')>Terjual</option>
            <option value="release" @selected(request('jenis') === 'release')>Dikembalikan</option>
            <option value="adjustment" @selected(request('jenis') === 'adjustment')>Koreksi</option>
        </select>
        <button class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm hover:bg-gray-50">Terapkan</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3 text-right">Perubahan</th>
                    <th class="px-4 py-3 text-right">Stok akhir</th>
                    <th class="px-4 py-3">Catatan</th>
                    <th class="px-4 py-3">Oleh</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($movements as $m)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $m->created_at->translatedFormat('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">
                            {{ $m->productStock->product->name }}
                            <span class="font-normal text-gray-500">{{ $m->productStock->size->size_label }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $m->typeLabel() }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $m->quantity > 0 ? 'text-green-700' : 'text-red-600' }}">
                            {{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}
                        </td>
                        <td class="px-4 py-3 text-right">{{ $m->stock_after }}</td>
                        <td class="px-4 py-3 text-gray-500">
                            {{ $m->notes ?: '—' }}
                            @if ($m->order_id) <span class="text-xs">(pesanan #{{ $m->order_id }})</span> @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500">{{ $m->creator?->name ?? 'Sistem' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">Belum ada riwayat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $movements->links() }}</div>
</x-layouts.admin>