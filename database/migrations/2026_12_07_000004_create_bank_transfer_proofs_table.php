<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_status` ENUM('pending','awaiting_verification','authorized','paid','failed','cancelled','partially_refunded','refunded') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE `payments` MODIFY COLUMN `status` ENUM('pending','awaiting_verification','authorized','paid','failed','cancelled','partially_refunded','refunded') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('placed','confirmed','processing','packed','dispatched','in_transit','out_for_delivery','delivered','cancelled','payment_received_stock_unavailable') NOT NULL DEFAULT 'placed'");
        }

        if (!Schema::hasTable('bank_transfer_proofs')) {
            Schema::create('bank_transfer_proofs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('transfer_reference', 120);
                $table->string('proof_disk', 30)->default('local');
                $table->string('proof_path', 255);
                $table->string('original_mime', 100);
                $table->unsignedInteger('file_size');
                $table->text('notes')->nullable();
                $table->enum('status', ['pending_review', 'approved', 'rejected'])->default('pending_review')->index();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();

                $table->index(['payment_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfer_proofs');

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_status` ENUM('pending','authorized','paid','failed','cancelled','partially_refunded','refunded') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE `payments` MODIFY COLUMN `status` ENUM('pending','authorized','paid','failed','cancelled','partially_refunded','refunded') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('placed','confirmed','processing','packed','dispatched','in_transit','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'placed'");
        }
    }
};
