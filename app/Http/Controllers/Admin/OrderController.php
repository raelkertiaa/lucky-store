<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class OrderController extends Controller
{
    /**
     * /admin/pesanan?status=pending_check&jenis=preorder&q=LOS-2026
     */
    public function index(Request $request)
    {
        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->jenis, fn ($q, $t) => $q->where('order_type', $t))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('order_code', 'like', "%{$term}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"))))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Jumlah per status untuk tab filter
        $counts = Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.orders.index', compact('orders', 'counts'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product', 'logs.changer']);

        // Untuk promo "pembelian kedua": berapa pesanan SELESAI pelanggan ini sebelumnya
        $previousCompleted = Order::where('user_id', $order->user_id)
            ->where('status', OrderStatus::Completed)
            ->whereKeyNot($order->id)
            ->count();

        return view('admin.orders.show', compact('order', 'previousCompleted'));
    }

    public function check(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.available' => ['required', 'boolean'],
            'items.*.aroma_name' => ['nullable', 'string', 'max:150'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $order = $service->checkPreorder($order, $data['items'], $request->user()->id, $data['admin_notes'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $order->status === OrderStatus::Cancelled
            ? "Semua item tidak tersedia. Pesanan {$order->order_code} dibatalkan otomatis."
            : "Hasil cek disimpan. Pesanan menunggu pembayaran " . rupiah($order->payable()) . '.');
    }

    public function discount(Request $request, Order $order)
    {
        if (! in_array($order->status, [OrderStatus::PendingCheck, OrderStatus::AwaitingPayment], true)) {
            return back()->with('error', 'Potongan hanya bisa diubah sebelum pesanan dibayar.');
        }

        $request->merge(['discount_amount' => preg_replace('/\D/', '', (string) $request->discount_amount) ?: 0]);

        $data = $request->validate([
            'discount_amount' => ['required', 'integer', 'min:0', 'lte:' . (int) $order->total_amount],
            'discount_note' => ['nullable', 'string', 'max:100'],
        ], ['discount_amount.lte' => 'Potongan tidak boleh lebih besar dari total.'],
           ['discount_amount' => 'potongan']);

        $order->update($data);

        return back()->with('success', 'Potongan disimpan.');
    }

    public function cancel(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => 'alasan']);

        try {
            $service->changeStatus($order, OrderStatus::Cancelled, $request->user()->id, $data['reason']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} dibatalkan.");
    }

    public function prepare(Order $order)
    {
        $updated = \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();

            if ($locked->status !== OrderStatus::Processing || $locked->prepared_at) {
                return false;
            }

            $locked->prepared_at = now();   // assignment langsung, tidak tergantung $fillable
            $locked->save();

            $locked->statusLogs()->create([
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'changed_by' => auth()->id(),
                'notes' => 'Owner mulai menyiapkan pesanan',
            ]);

            return true;
        });

        return back()->with($updated ? 'success' : 'error',
            $updated ? 'Pesanan ditandai sedang disiapkan.' : 'Pesanan ini sudah ditandai sebelumnya.');
    }
}