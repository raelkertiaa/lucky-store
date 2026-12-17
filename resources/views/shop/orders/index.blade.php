<x-layouts.shop title="Pesanan saya">
    <section class="mx-auto max-w-4xl px-5 pt-12">
        <h1 class="font-serif text-5xl text-ivory">Pesanan saya</h1>

        @if ($orders->isEmpty())
            <p class="mt-10 border-b-2 border-gold pb-8 text-[17px] text-silver">Belum ada pesanan.</p>
        @else
            <ul class="mt-10 divide-y divide-charcoal-line border-y border-charcoal-line">
                @foreach ($orders as $order)
                    <li>
                        <a href="{{ route('orders.show', $order) }}" class="flex flex-wrap items-center gap-x-8 gap-y-1 py-5 hover:bg-charcoal">
                            <span class="w-48 font-medium text-ivory">{{ $order->order_code }}</span>
                            <span class="w-24 text-sm text-muted">{{ $order->isPreorder() ? 'Pre-order' : 'Ready' }}</span>
                            <span class="text-sm text-silver">{{ $order->created_at->translatedFormat('d M Y') }}, {{ $order->items_count }} item</span>
                            <span class="ml-auto text-sm {{ $order->status === \App\Enums\OrderStatus::Cancelled ? 'text-muted' : 'text-gold-light' }}">{{ $order->status->label() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            {{ $orders->links('shop.pagination') }}
        @endif
    </section>
</x-layouts.shop>