<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->string('order_code', 30)->unique();
        $table->foreignId('user_id')->constrained()->restrictOnDelete();
        $table->enum('order_type', ['ready', 'preorder']);
        // String (bukan enum database) supaya daftar status mudah diubah lewat Enum PHP
        $table->string('status', 30)->index();
        $table->string('payment_method', 20)->nullable();   // qris / transfer / ewallet / cod
        $table->text('delivery_address');
        $table->text('customer_notes')->nullable();
        $table->decimal('total_amount', 12, 2)->default(0);  // total jual
        $table->decimal('total_cost', 12, 2)->default(0);    // total modal
        $table->decimal('discount_amount', 12, 2)->default(0); // potongan manual owner (promo pembelian kedua)
        $table->string('discount_note')->nullable();
        $table->text('admin_notes')->nullable();
        $table->text('cancel_reason')->nullable();
        $table->timestamp('payment_deadline')->nullable();
        $table->timestamp('checked_at')->nullable();
        $table->timestamp('paid_at')->nullable();
        $table->timestamp('completed_at')->nullable();
        $table->timestamp('cancelled_at')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('orders');
}
};
