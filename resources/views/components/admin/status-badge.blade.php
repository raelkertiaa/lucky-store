@props(['status'])

@php
    use App\Enums\OrderStatus;

    $style = match ($status) {
        OrderStatus::PendingCheck => 'bg-amber-100 text-amber-800',
        OrderStatus::AwaitingPayment => 'bg-blue-100 text-blue-800',
        OrderStatus::WaitingVerification => 'bg-purple-100 text-purple-800',
        OrderStatus::Processing => 'bg-gold/20 text-gold-dark',
        OrderStatus::Ready => 'bg-teal-100 text-teal-800',
        OrderStatus::Completed => 'bg-green-100 text-green-800',
        OrderStatus::Cancelled => 'bg-gray-100 text-gray-500',
    };
@endphp

<span class="inline-block whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium {{ $style }}">
    {{ $status->label() }}
</span>