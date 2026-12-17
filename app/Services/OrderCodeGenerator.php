<?php

namespace App\Services;

use App\Models\Order;

class OrderCodeGenerator
{
    /**
     * LOS-YYYYMMDD-001, 002, ... (reset setiap hari).
     * WAJIB dipanggil di dalam DB::transaction agar lock-nya bekerja.
     */
    public function next(): string
    {
        $prefix = 'LOS-' . now()->format('Ymd') . '-';

        // Kunci baris pesanan hari ini supaya dua checkout bersamaan tidak dapat nomor sama
        $last = Order::where('order_code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('order_code')
            ->value('order_code');

        $number = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
    }
}