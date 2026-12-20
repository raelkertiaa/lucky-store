@php use App\Enums\OrderStatus; @endphp

<x-layouts.admin title="Pesanan">
    {{-- Tab status dengan jumlah --}}
    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.orders.index', request()->except(['status', 'page'])) }}"
           class="rounded-lg px-3 py-1.5 {{ ! request('status') ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50' }}">
            Semua
        </a>
        @foreach (OrderStatus::cases() as $s)
            <a href="{{ route('admin.orders.index', array_merge(request()->except('page'), ['status' => $s->value])) }}"
               class="rounded-lg px-3 py-1.5 {{ request('status') === $s->value ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50' }}">
                {{ $s->label() }}
                @if ($counts[$s->value] ?? 0) <span class="ml-1 opacity-70">{{ $counts[$s->value] }}</span> @endif
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        @if (request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Kode pesanan / nama pelanggan"
               class="w-64 rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
        <select name="jenis" class="rounded-lg border-gray-300 text-sm focus:border-gold focus:ring-gold">
            <option value="">Ready & Pre-order</option>
            <option value="ready" @selected(request('jenis') === 'ready')>Ready</option>
            <option value="preorder" @selected(request('jenis') === 'preorder')>Pre-order</option>
        </select>
        <button class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm hover:bg-gray-50">Terapkan</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Pelanggan</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Dibuat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($orders as $order)
                    <tr class="cursor-pointer hover:bg-gray-50" onclick="window.location='{{ route('admin.orders.show', $order) }}'">
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $order->order_code }}</td>
                        <td class="px-4 py-3">{{ $order->user->name }}</td>
                        <td class="px-4 py-3">{{ $order->isPreorder() ? 'Pre-order' : 'Ready' }} · {{ $order->items_count }} item</td>
                        <td class="px-4 py-3 text-right">{{ rupiah($order->payable()) }}</td>
                        <td class="px-4 py-3"><x-admin.status-badge :status="$order->status" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $order->created_at->translatedFormat('d M, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">Tidak ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
</x-layouts.admin>