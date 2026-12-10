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
    Schema::create('cart_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->enum('type', ['ready', 'preorder']);
        // Null untuk pre-order aroma bebas (tidak ada di katalog)
        $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
        $table->string('aroma_name', 150);
        $table->foreignId('product_size_id')->constrained()->cascadeOnDelete();
        $table->unsignedSmallInteger('quantity');
        $table->string('notes')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('cart_items');
}
};
