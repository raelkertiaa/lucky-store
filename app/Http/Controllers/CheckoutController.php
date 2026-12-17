<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function create(Request $request)
    {
        $items = $request->user()->cartItems()->with(['product', 'size'])->get();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        return view('shop.checkout.create', [
            'ready' => $items->where('type', 'ready'),
            'preorder' => $items->where('type', 'preorder'),
            'deliveryArea' => Setting::get('delivery_area'),
            'deadlineHours' => (int) Setting::get('payment_deadline_hours', 24),
        ]);
    }

    public function store(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'delivery_address' => ['required', 'string', 'min:10', 'max:500'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ], [], ['delivery_address' => 'alamat antar', 'customer_notes' => 'catatan']);

        try {
            $created = $orders->checkout($request->user(), $data['delivery_address'], $data['customer_notes'] ?? null);
        } catch (InsufficientStockException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage() . ' Ubah jumlahnya lalu coba lagi.');
        }

        // Simpan alamat ke profil supaya otomatis terisi di checkout berikutnya
        if ($request->boolean('save_address')) {
            $request->user()->update(['address' => $data['delivery_address']]);
        }

        $codes = $created->pluck('order_code')->join(' dan ');

        return redirect()->route('orders.index')->with('success', "Pesanan {$codes} dibuat.");
    }
}