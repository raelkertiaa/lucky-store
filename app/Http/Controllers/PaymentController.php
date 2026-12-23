<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function store(Request $request, Order $order, OrderService $service)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'method' => ['required', Rule::in(['qris', 'transfer', 'ewallet', 'cod'])],
            // Bukti wajib kecuali COD. mimes mengecek ISI file, bukan cuma nama ekstensinya
            'proof' => ['required_unless:method,cod', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ], [
            'proof.required_unless' => 'Upload bukti pembayaran terlebih dahulu.',
        ], ['proof' => 'bukti pembayaran']);

        try {
            $service->submitPayment($order, $data['method'], $request->file('proof'), $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $data['method'] === 'cod'
            ? 'Pesanan diproses. Siapkan uang tunai saat barang diantar.'
            : 'Bukti diterima. Owner akan mengecek pembayaranmu.');
    }
}