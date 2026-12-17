<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_code', 'user_id', 'order_type', 'status', 'payment_method',
        'delivery_address', 'customer_notes', 'total_amount', 'total_cost',
        'discount_amount', 'discount_note', 'admin_notes', 'cancel_reason',
        'payment_deadline', 'checked_at', 'paid_at', 'completed_at', 'cancelled_at',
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

    /** Total yang harus dibayar = total item tersedia − potongan. */
    public function payable(): int
    {
        return max(0, (int) $this->total_amount - (int) $this->discount_amount);
    }
}