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
    Schema::create('payments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('order_id')->constrained()->cascadeOnDelete();
        $table->string('method', 20);                  // qris / transfer / ewallet
        $table->decimal('amount', 12, 2);              // nominal tagihan saat bukti diupload
        $table->string('proof_path');                  // lokasi file di disk private
        $table->string('status', 20)->default('pending'); // pending / approved / rejected
        $table->string('rejection_reason')->nullable();
        $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamp('verified_at')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('payments');
}
};
