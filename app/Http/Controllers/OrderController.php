<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('shop.orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $order->load(['items', 'logs']);

        return view('shop.orders.show', compact('order'));
    }

    public function cancel(Request $request, Order $order, OrderService $service)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if (! $order->status->customerCanCancel()) {
            return back()->with('error', 'Pesanan ini sudah tidak bisa dibatalkan. Hubungi owner lewat WhatsApp.');
        }

        $service->changeStatus($order, OrderStatus::Cancelled, $request->user()->id, 'Dibatalkan pelanggan');

        return back()->with('success', "Pesanan {$order->order_code} dibatalkan.");
    }
}