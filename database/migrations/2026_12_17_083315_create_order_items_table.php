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
    Schema::create('order_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('order_id')->constrained()->cascadeOnDelete();
        $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
        $table->foreignId('product_size_id')->constrained()->restrictOnDelete();
        // SNAPSHOT: disalin saat checkout, tidak ikut berubah jika harga/nama diedit nanti
        $table->string('aroma_name', 150);
        $table->string('size_label', 20);
        $table->unsignedSmallInteger('quantity');
        $table->decimal('unit_price', 12, 2);
        $table->decimal('unit_cost', 12, 2);
        $table->decimal('subtotal', 12, 2);
        // Ready = available sejak awal; Pre-order = pending sampai dicek owner
        $table->string('availability', 20)->default('pending');
        $table->string('notes')->nullable();
    });
}

public function down(): void
{
    Schema::dropIfExists('order_items');
}
};
