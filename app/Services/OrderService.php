<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductStock;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private StockService $stocks,
        private OrderCodeGenerator $codes,
    ) {}

    /**
     * Ubah isi keranjang menjadi 1–2 pesanan.
     *
     * @return Collection<Order>
     * @throws \App\Exceptions\InsufficientStockException
     */
    public function checkout(User $user, string $address, ?string $notes): Collection
    {
        return DB::transaction(function () use ($user, $address, $notes) {
            $cart = $user->cartItems()->with('size')->get();

            if ($cart->isEmpty()) {
                throw new InvalidArgumentException('Keranjang kosong.');
            }

            $orders = collect();

            foreach (['ready', 'preorder'] as $type) {
                $items = $cart->where('type', $type);
                if ($items->isEmpty()) {
                    continue;
                }

                $isReady = $type === 'ready';
                $status = $isReady ? OrderStatus::AwaitingPayment : OrderStatus::PendingCheck;

                $order = Order::create([
                    'order_code' => $this->codes->next(),
                    'user_id' => $user->id,
                    'order_type' => $type,
                    'status' => $status,
                    'delivery_address' => $address,
                    'customer_notes' => $notes,
                    'payment_deadline' => $isReady
                        ? now()->addHours((int) Setting::get('payment_deadline_hours', 24))
                        : null,
                ]);

                foreach ($items as $cartItem) {
                    $this->addOrderItem($order, $cartItem, $isReady);
                }

                $this->recalculateTotals($order);
                $this->log($order, null, $status, $user->id, 'Pesanan dibuat');

                $orders->push($order);
            }

            $user->cartItems()->delete();

            return $orders;
        });
    }

    /**
     * Pintu tunggal perubahan status. Menolak perpindahan yang tidak sah.
     */
    public function changeStatus(Order $order, OrderStatus $to, ?int $byUserId = null, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($order, $to, $byUserId, $notes) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $order->status;

            if (! $from->canTransitionTo($to)) {
                throw new InvalidArgumentException("Status tidak bisa diubah dari \"{$from->label()}\" ke \"{$to->label()}\".");
            }

            $order->status = $to;

            match ($to) {
                // COD belum dibayar saat diproses; dibayar saat barang diterima (Selesai)
                OrderStatus::Processing => $order->payment_method === 'cod' ? null : ($order->paid_at ??= now()),
                OrderStatus::Completed => $order->fill(['completed_at' => now(), 'paid_at' => $order->paid_at ?? now()]),
                OrderStatus::Cancelled => $order->fill(['cancelled_at' => now(), 'cancel_reason' => $notes]),
                default => null,
            };

            $order->save();

            // Pesanan ready batal → stok yang di-hold dikembalikan
            if ($to === OrderStatus::Cancelled && $order->order_type === 'ready') {
                $this->releaseStock($order);
            }

            $this->log($order, $from, $to, $byUserId, $notes);

            return $order;
        });
    }

        /**
     * Simpan hasil cek ketersediaan pre-order oleh owner.
     *
     * @param array $results  [order_item_id => ['available' => bool, 'aroma_name' => string]]
     */
    public function checkPreorder(Order $order, array $results, int $adminId, ?string $adminNotes = null): Order
    {
        if ($order->status !== OrderStatus::PendingCheck) {
            throw new InvalidArgumentException('Pesanan ini sudah dicek sebelumnya.');
        }

        return DB::transaction(function () use ($order, $results, $adminId, $adminNotes) {
            foreach ($order->items as $item) {
                $result = $results[$item->id] ?? null;
                if (! $result) {
                    continue;
                }

                $item->update([
                    'availability' => $result['available'] ? 'available' : 'unavailable',
                    // Owner boleh merapikan nama, misal "dior savage" → "Sauvage"
                    'aroma_name' => trim($result['aroma_name'] ?? '') ?: $item->aroma_name,
                ]);
            }

            $order->update(['checked_at' => now(), 'admin_notes' => $adminNotes]);
            $this->recalculateTotals($order);

            $anyAvailable = $order->items()->where('availability', 'available')->exists();

            if (! $anyAvailable) {
                return $this->changeStatus($order, OrderStatus::Cancelled, $adminId,
                    'Semua aroma yang dipesan tidak tersedia di toko utama.');
            }

            $order->update([
                'payment_deadline' => now()->addHours((int) Setting::get('payment_deadline_hours', 24)),
            ]);

            return $this->changeStatus($order, OrderStatus::AwaitingPayment, $adminId, 'Ketersediaan sudah dicek');
        });
    }

        /**
     * Pelanggan memilih cara bayar.
     * - cod: langsung Diproses
     * - qris/transfer/ewallet: simpan bukti, status Menunggu verifikasi
     */
    public function submitPayment(Order $order, string $method, ?\Illuminate\Http\UploadedFile $proof, int $userId): Order
    {
        if ($order->status !== OrderStatus::AwaitingPayment) {
            throw new InvalidArgumentException('Pesanan ini tidak sedang menunggu pembayaran.');
        }

        if ($order->payment_deadline && $order->payment_deadline->isPast()) {
            throw new InvalidArgumentException('Batas waktu pembayaran sudah lewat.');
        }

        return DB::transaction(function () use ($order, $method, $proof, $userId) {
            $order->update(['payment_method' => $method]);

            if ($method === 'cod') {
                return $this->changeStatus($order, OrderStatus::Processing, $userId, 'Pelanggan memilih bayar di tempat (COD)');
            }

            // Disk 'local' = storage/app/private, TIDAK bisa diakses lewat URL
            $path = $proof->store('payments', 'local');

            $order->payments()->create([
                'method' => $method,
                'amount' => $order->payable(),
                'proof_path' => $path,
            ]);

            return $this->changeStatus($order, OrderStatus::WaitingVerification, $userId, 'Bukti pembayaran diupload');
        });
    }

    public function recalculateTotals(Order $order): void
    {
        $available = $order->items()->where('availability', '!=', 'unavailable')->get();

        $order->update([
            'total_amount' => $available->sum('subtotal'),
            'total_cost' => $available->sum(fn ($i) => $i->unit_cost * $i->quantity),
        ]);
    }

    // ===== Bantuan internal =====

    private function addOrderItem(Order $order, CartItem $cartItem, bool $isReady): void
    {
        $size = $cartItem->size;

        $order->items()->create([
            'product_id' => $cartItem->product_id,
            'product_size_id' => $size->id,
            'aroma_name' => $cartItem->aroma_name,
            'size_label' => $size->size_label,
            'quantity' => $cartItem->quantity,
            'unit_price' => $size->price,
            'unit_cost' => $size->cost_price,
            'subtotal' => $size->price * $cartItem->quantity,
            'availability' => $isReady ? 'available' : 'pending',
            'notes' => $cartItem->notes,
        ]);

        if ($isReady) {
            $stock = ProductStock::where('product_id', $cartItem->product_id)
                ->where('product_size_id', $size->id)
                ->firstOrFail();

            // Kalau stok kurang → InsufficientStockException → seluruh transaction dibatalkan
            $this->stocks->hold($stock, $cartItem->quantity, $order->id);
        }
    }

    private function releaseStock(Order $order): void
    {
        foreach ($order->items as $item) {
            $stock = ProductStock::where('product_id', $item->product_id)
                ->where('product_size_id', $item->product_size_id)
                ->first();

            if ($stock) {
                $this->stocks->release($stock, $item->quantity, $order->id, 'Pesanan dibatalkan');
            }
        }
    }

    private function log(Order $order, ?OrderStatus $from, OrderStatus $to, ?int $by, ?string $notes): void
    {
        $order->statusLogs()->create([
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'changed_by' => $by,
            'notes' => $notes,
        ]);
    }
}