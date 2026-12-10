<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'type', 'product_id', 'aroma_name', 'product_size_id', 'quantity', 'notes'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(ProductSize::class, 'product_size_id');
    }

    /** Stok ready saat ini untuk produk + ukuran ini (0 untuk aroma bebas). */
    public function availableStock(): int
    {
        if (! $this->product_id) {
            return 0;
        }

        return (int) ProductStock::where('product_id', $this->product_id)
            ->where('product_size_id', $this->product_size_id)
            ->value('quantity');
    }

    public function subtotal(): int
    {
        return (int) $this->size->price * $this->quantity;
    }
}