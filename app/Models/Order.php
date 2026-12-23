<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
        protected $fillable = [
        'order_code', 'user_id', 'order_type', 'status', 'payment_method',
        'delivery_address', 'customer_notes', 'total_amount', 'total_cost',
        'discount_amount', 'discount_note', 'admin_notes', 'cancel_reason',
        'payment_deadline', 'checked_at', 'paid_at', 'prepared_at', 'completed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total_amount' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'payment_deadline' => 'datetime',
            'checked_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'prepared_at' => 'datetime',
        ];
    }

    /** URL memakai order_code: /pesanan/LOS-20261211-001 */
    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function isPreorder(): bool
    {
        return $this->order_type === 'preorder';
    }

        public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    /** Pembayaran paling baru, untuk menampilkan status/alasan penolakan terakhir. */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /** Total yang harus dibayar = total item tersedia − potongan. */
    public function payable(): int
    {
        return max(0, (int) $this->total_amount - (int) $this->discount_amount);
    }
        /**
     * Pelanggan boleh membatalkan sendiri jika:
     * - belum ada uang yang dibayar (Menunggu cek / Menunggu pembayaran), ATAU
     * - COD yang belum mulai disiapkan owner.
     */
    public function customerCanCancel(): bool
    {
        return match ($this->status) {
            OrderStatus::PendingCheck, OrderStatus::AwaitingPayment => true,
            OrderStatus::Processing => $this->payment_method === 'cod' && $this->prepared_at === null,
            default => false,
        };
    }

    /** Sudah bayar (non-COD) dan belum selesai/batal: pembatalan harus lewat owner. */
    public function needsOwnerToCancel(): bool
    {
        return in_array($this->status, [OrderStatus::WaitingVerification, OrderStatus::Processing, OrderStatus::Ready], true)
            && ! $this->customerCanCancel();
    }
}