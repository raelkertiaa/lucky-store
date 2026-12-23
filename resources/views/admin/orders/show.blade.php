@php use App\Enums\OrderStatus; @endphp

<x-layouts.admin :title="$order->order_code">
    <a href="{{ route('admin.orders.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Semua pesanan</a>

    <div class="mt-4 grid gap-6 lg:grid-cols-3">
        {{-- ===== KIRI: item ===== --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border border-gray-200 bg-white p-6">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-lg font-semibold text-gray-900">{{ $order->isPreorder() ? 'Pre-order' : 'Ready' }}</h2>
                    <x-admin.status-badge :status="$order->status" />
                    @if ($order->payment_deadline && $order->status === OrderStatus::AwaitingPayment)
                        <span class="text-sm text-gray-500">Batas bayar {{ $order->payment_deadline->translatedFormat('d M Y, H:i') }}</span>
                    @endif
                </div>

                @if ($order->status === OrderStatus::PendingCheck)
                    {{-- ===== FORM CEK PRE-ORDER ===== --}}
                    <form method="POST" action="{{ route('admin.orders.check', $order) }}" class="mt-5">
                        @csrf
                        <p class="mb-3 text-sm text-gray-600">Tanyakan ke toko utama, lalu tandai tiap aroma. Nama boleh dirapikan.</p>

                        <div class="divide-y divide-gray-100 border-y border-gray-100">
                            @foreach ($order->items as $item)
                                <div class="grid items-center gap-3 py-3 sm:grid-cols-[1fr_auto]" x-data="{ ok: true }">
                                    <div>
                                        <input name="items[{{ $item->id }}][aroma_name]" value="{{ $item->aroma_name }}"
                                               class="w-full rounded-lg border-gray-300 text-sm font-medium focus:border-gold focus:ring-gold">
                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ $item->size_label }} × {{ $item->quantity }} · {{ rupiah($item->subtotal) }}
                                            @unless ($item->product_id) · di luar katalog @endunless
                                            @if ($item->notes) · Catatan: {{ $item->notes }} @endif
                                        </p>
                                    </div>
                                    {{-- Dua pilihan; nilai dikirim lewat input tersembunyi --}}
                                    <input type="hidden" name="items[{{ $item->id }}][available]" :value="ok ? 1 : 0">
                                    <div class="flex overflow-hidden rounded-lg border border-gray-300 text-sm">
                                        <button type="button" @click="ok = true" class="px-3 py-1.5"
                                                :class="ok ? 'bg-green-600 text-white' : 'bg-white text-gray-600'">Tersedia</button>
                                        <button type="button" @click="ok = false" class="px-3 py-1.5"
                                                :class="!ok ? 'bg-red-600 text-white' : 'bg-white text-gray-600'">Tidak ada</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            <x-admin.input label="Catatan untuk pelanggan (opsional)" name="admin_notes"
                                           placeholder="Ukuran 50ml habis, tersedia 30ml" />
                        </div>

                        <div class="mt-4 flex justify-end">
                            <button class="rounded-lg bg-gold px-5 py-2 text-sm font-semibold text-gold-ink hover:bg-gold-light"
                                    onclick="return confirm('Simpan hasil cek? Pelanggan akan diminta membayar item yang tersedia.')">
                                Simpan hasil cek
                            </button>
                        </div>
                    </form>
                @else
                    {{-- ===== DAFTAR ITEM (sudah dicek / ready) ===== --}}
                    <table class="mt-5 min-w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($order->items as $item)
                                <tr class="{{ $item->availability === 'unavailable' ? 'text-gray-400 line-through' : '' }}">
                                    <td class="py-2 font-medium">{{ $item->aroma_name }}</td>
                                    <td class="py-2 text-gray-500">{{ $item->size_label }} × {{ $item->quantity }}</td>
                                    <td class="py-2 text-right">{{ rupiah($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if ($order->admin_notes)
                        <p class="mt-3 text-sm text-gray-600">Catatan owner: {{ $order->admin_notes }}</p>
                    @endif
                @endif

                <dl class="mt-5 space-y-1 border-t border-gray-100 pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500">Total item tersedia</dt><dd>{{ rupiah($order->total_amount) }}</dd></div>
                    @if ($order->discount_amount > 0)
                        <div class="flex justify-between"><dt class="text-gray-500">Potongan {{ $order->discount_note }}</dt><dd>−{{ rupiah($order->discount_amount) }}</dd></div>
                    @endif
                    <div class="flex justify-between text-base font-semibold"><dt>Harus dibayar</dt><dd>{{ rupiah($order->payable()) }}</dd></div>
                    <div class="flex justify-between text-gray-500"><dt>Modal</dt><dd>{{ rupiah($order->total_cost) }}</dd></div>
                </dl>
            </div>

            {{-- Riwayat status --}}
            <div class="rounded-xl border border-gray-200 bg-white p-6">
                <h3 class="mb-3 font-semibold text-gray-900">Riwayat</h3>
                <ol class="space-y-2 border-l border-gray-200 pl-4 text-sm">
                    @foreach ($order->logs as $log)
                        <li>
                            <span class="font-medium">{{ $log->to_status->label() }}</span>
                            <span class="text-gray-500">· {{ $log->created_at->translatedFormat('d M Y H:i') }} · {{ $log->changer?->name ?? 'Sistem' }}</span>
                            @if ($log->notes) <p class="text-gray-500">{{ $log->notes }}</p> @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        {{-- ===== KANAN: pelanggan & aksi ===== --}}
        <div class="space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white p-6 text-sm">
                <h3 class="mb-3 font-semibold text-gray-900">Pelanggan</h3>
                <p class="font-medium">{{ $order->user->name }}</p>
                <a href="https://wa.me/{{ $order->user->phone }}" target="_blank" rel="noopener" class="text-gold-dark hover:underline">
                    WhatsApp {{ preg_replace('/^62/', '0', $order->user->phone) }}
                </a>
                <p class="mt-3 text-gray-500">Alamat antar</p>
                <p>{{ $order->delivery_address }}</p>
                @if ($order->customer_notes)
                    <p class="mt-3 text-gray-500">Catatan pelanggan</p>
                    <p>{{ $order->customer_notes }}</p>
                @endif
                <p class="mt-3 rounded-lg bg-gray-50 px-3 py-2 {{ $previousCompleted > 0 ? 'text-green-700' : 'text-gray-500' }}">
                    {{ $previousCompleted > 0
                        ? "Pelanggan lama: {$previousCompleted} pesanan selesai sebelumnya. Promo pembelian kedua berlaku."
                        : 'Pelanggan baru, belum ada pesanan selesai.' }}
                </p>
            </div>

            @if (in_array($order->status, [OrderStatus::PendingCheck, OrderStatus::AwaitingPayment], true))
                <form method="POST" action="{{ route('admin.orders.discount', $order) }}" class="space-y-3 rounded-xl border border-gray-200 bg-white p-6">
                    @csrf @method('PATCH')
                    <h3 class="font-semibold text-gray-900">Potongan harga</h3>
                    <x-admin.input label="Jumlah" name="discount_amount" prefix="Rp" inputmode="numeric" :value="(int) $order->discount_amount" />
                    <x-admin.input label="Keterangan" name="discount_note" :value="$order->discount_note" placeholder="Promo pembelian kedua" />
                    <button class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm hover:bg-gray-50">Simpan potongan</button>
                </form>
            @endif

            @if ($order->status === OrderStatus::Processing)
                <div class="rounded-xl border border-gray-200 bg-white p-6 text-sm">
                    <h3 class="font-semibold text-gray-900">Penyiapan</h3>
                    @if ($order->prepared_at)
                        <p class="mt-2 text-gray-600">Mulai disiapkan {{ $order->prepared_at->translatedFormat('d M Y, H:i') }}.</p>
                    @else
                        <p class="mt-2 text-gray-600">
                            {{ $order->payment_method === 'cod' ? 'Pelanggan COD masih bisa membatalkan sampai tombol ini ditekan.' : 'Tandai saat mulai mengambil barang.' }}
                        </p>
                        <form method="POST" action="{{ route('admin.orders.prepare', $order) }}" class="mt-3">
                            @csrf
                            <button class="w-full rounded-lg bg-gold px-4 py-2 font-semibold text-gold-ink hover:bg-gold-light">Mulai siapkan</button>
                        </form>
                    @endif
                </div>
            @endif

            @if ($order->status->canTransitionTo(OrderStatus::Cancelled))
                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="space-y-3 rounded-xl border border-red-200 bg-white p-6"
                      onsubmit="return confirm('Batalkan pesanan ini?')">
                    @csrf
                    <h3 class="font-semibold text-red-700">Batalkan pesanan</h3>
                    <x-admin.input label="Alasan (dikirim ke pelanggan)" name="reason" required placeholder="Stok di toko utama habis" />
                    <button class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Batalkan</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.admin>