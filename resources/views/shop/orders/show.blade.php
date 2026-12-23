@php use App\Enums\OrderStatus; @endphp

<x-layouts.shop :title="$order->order_code">
    <section class="mx-auto max-w-3xl px-5 pt-12">
        <a href="{{ route('orders.index') }}" class="text-[15px] text-silver hover:text-ivory">Semua pesanan</a>

        <h1 class="mt-6 font-serif text-4xl text-ivory sm:text-5xl">{{ $order->order_code }}</h1>
        <p class="mt-2 text-[15px] text-silver">
            {{ $order->isPreorder() ? 'Pre-order' : 'Ready' }}, dibuat {{ $order->created_at->translatedFormat('d F Y, H:i') }}
        </p>
        <p class="mt-6 font-serif text-2xl {{ $order->status === OrderStatus::Cancelled ? 'text-muted' : 'text-gold-light' }}">
            {{ $order->status->label() }}
        </p>

        {{-- Keterangan langkah berikutnya sesuai status --}}
        <p class="mt-2 max-w-[56ch] text-[15px] leading-relaxed text-silver">
            @switch($order->status)
                @case(OrderStatus::PendingCheck)
                    Owner sedang mengecek ketersediaan ke toko utama. Tagihan dikirim lewat WhatsApp setelah dicek.
                    @break
                @case(OrderStatus::AwaitingPayment)
                    Pilih cara bayar di bawah.
                    @break
                @case(OrderStatus::WaitingVerification)
                    Bukti pembayaranmu sedang dicek owner.
                    @break
                @case(OrderStatus::Processing)
                    {{ $order->payment_method === 'cod'
                        ? 'Pesanan diproses. Siapkan uang tunai ' . rupiah($order->payable()) . ' saat barang diantar.'
                        : 'Pembayaran diterima. Pesanan sedang disiapkan.' }}
                    @break
                @case(OrderStatus::Cancelled)
                    {{ $order->cancel_reason }}
                    @break
                @default
            @endswitch
        </p>

        {{-- Item --}}
        <ul class="mt-10 divide-y divide-charcoal-line border-y border-charcoal-line">
            @foreach ($order->items as $item)
                <li class="flex flex-wrap items-baseline gap-x-6 py-4 text-[15px] {{ $item->availability === 'unavailable' ? 'text-muted line-through' : '' }}">
                    <span class="flex-1 text-ivory">{{ $item->aroma_name }} <span class="text-muted">{{ $item->size_label }} × {{ $item->quantity }}</span></span>
                    @if ($item->availability === 'unavailable')
                        <span class="text-sm no-underline">Tidak tersedia</span>
                    @endif
                    <span class="w-24 text-right">{{ rb($item->subtotal) }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-4 space-y-1 text-right text-[15px]">
            @if ($order->discount_amount > 0)
                <p class="text-silver">Potongan {{ $order->discount_note ? '(' . $order->discount_note . ')' : '' }} <span class="ml-3">−{{ rupiah($order->discount_amount) }}</span></p>
            @endif
            <p class="text-silver">{{ $order->status === OrderStatus::PendingCheck ? 'Perkiraan total' : 'Total' }}
                <span class="ml-3 text-xl text-gold-light">{{ rupiah($order->payable()) }}</span></p>
        </div>

        <dl class="mt-10 space-y-3 text-[15px]">
            <div><dt class="text-muted">Alamat antar</dt><dd class="text-ivory">{{ $order->delivery_address }}</dd></div>
            @if ($order->customer_notes)
                <div><dt class="text-muted">Catatan</dt><dd class="text-ivory">{{ $order->customer_notes }}</dd></div>
            @endif
        </dl>

        @if ($order->status === OrderStatus::AwaitingPayment)
            @include('shop.orders._payment')
        @endif

        @if ($order->payment_method)
            <p class="mt-8 text-[15px] text-silver">Cara bayar: <span class="text-ivory">{{ \App\Models\Payment::methodLabel($order->payment_method) }}</span></p>
        @endif

        {{-- Riwayat status --}}
        <h2 class="mt-12 font-serif text-2xl italic text-ivory">Riwayat</h2>
        <ol class="mt-4 space-y-2 border-l border-charcoal-line pl-5 text-sm">
            @foreach ($order->logs as $log)
                <li>
                    <span class="text-ivory">{{ $log->to_status->label() }}</span>
                    <span class="text-muted">, {{ $log->created_at->translatedFormat('d M Y H:i') }}</span>
                </li>
            @endforeach
        </ol>

        @if ($order->customerCanCancel())
    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-12"
          onsubmit="return confirm('Batalkan pesanan {{ $order->order_code }}?')">
        @csrf
        <button class="text-sm text-muted hover:text-red-300">Batalkan pesanan</button>
        @if ($order->payment_method === 'cod')
            <p class="mt-1 text-xs text-muted">Bisa dibatalkan sampai owner mulai menyiapkan pesananmu.</p>
        @endif
    </form>
@elseif ($order->needsOwnerToCancel() && ($wa = \App\Models\Setting::get('store_whatsapp')))
    <p class="mt-12 text-sm text-muted">
        Perlu membatalkan?
        <a href="https://wa.me/{{ $wa }}?text={{ urlencode('Halo, saya ingin membatalkan pesanan ' . $order->order_code) }}"
           target="_blank" rel="noopener" class="border-b border-gold text-ivory hover:text-gold">Hubungi owner lewat WhatsApp</a>
    </p>
@endif
    </section>
</x-layouts.shop>