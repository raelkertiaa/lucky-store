<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\ProductStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * PINTU TUNGGAL perubahan stok.
 * Jangan pernah mengubah product_stocks.quantity langsung di tempat lain.
 */
class StockService
{
    /** Barang masuk (restock dari supplier). */
    public function restock(ProductStock $stock, int $qty, ?string $notes = null, ?int $userId = null): StockMovement
    {
        return $this->move($stock, 'restock', +$qty, $notes, $userId);
    }

    /**
     * Koreksi manual (stock opname): stok di-SET ke angka sebenarnya.
     * Contoh: sistem 5, dihitung fisik ternyata 3 → selisih -2 dicatat.
     */
    public function adjustTo(ProductStock $stock, int $actualQty, string $notes, ?int $userId = null): ?StockMovement
    {
        $delta = $actualQty - $stock->quantity;

        if ($delta === 0) {
            return null; // tidak ada perubahan, tidak perlu dicatat
        }

        return $this->move($stock, 'adjustment', $delta, $notes, $userId);
    }

    /** Dipakai Task 4: stok dikurangi (di-hold) saat checkout. */
    public function hold(ProductStock $stock, int $qty, int $orderId): StockMovement
    {
        return $this->move($stock, 'sale_hold', -$qty, null, null, $orderId);
    }

    /** Dipakai Task 4–5: stok dikembalikan saat pesanan batal. */
    public function release(ProductStock $stock, int $qty, int $orderId, ?string $notes = null): StockMovement
    {
        return $this->move($stock, 'release', +$qty, $notes, null, $orderId);
    }

    /**
     * Inti semua perubahan stok.
     */
    private function move(ProductStock $stock, string $type, int $delta, ?string $notes,
                          ?int $userId, ?int $orderId = null): StockMovement
    {
        return DB::transaction(function () use ($stock, $type, $delta, $notes, $userId, $orderId) {
            // Ambil ulang baris stok sambil MENGUNCI-nya sampai transaksi selesai
            $locked = ProductStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();

            $newQty = $locked->quantity + $delta;

            if ($newQty < 0) {
                $locked->loadMissing('product', 'size');
                throw InsufficientStockException::for(
                    "{$locked->product->name} {$locked->size->size_label}",
                    $locked->quantity,
                    abs($delta)
                );
            }

            $locked->update(['quantity' => $newQty]);

            // Perbarui objek asli supaya pemanggil melihat angka terbaru
            $stock->quantity = $newQty;

            return $locked->movements()->create([
                'type' => $type,
                'quantity' => $delta,
                'stock_after' => $newQty,
                'order_id' => $orderId,
                'notes' => $notes,
                'created_by' => $userId,
            ]);
        });
    }
}