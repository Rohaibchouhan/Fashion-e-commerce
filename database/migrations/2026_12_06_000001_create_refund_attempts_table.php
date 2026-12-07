<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('refund_attempts')) {
            Schema::create('refund_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('refund_id')->nullable()->constrained('refunds')->nullOnDelete();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->string('provider', 50)->index();
                $table->enum('environment', ['test', 'live'])->default('test')->index();
                $table->decimal('amount', 10, 2);
                $table->string('currency', 10)->default('USD');
                $table->enum('status', ['requested', 'dispatched', 'unknown', 'succeeded', 'failed'])->default('requested')->index();
                $table->string('idempotency_key', 120)->unique();
                $table->string('dispatch_token', 64)->nullable()->index();
                $table->timestamp('dispatch_started_at')->nullable();
                $table->timestamp('dispatch_lease_until')->nullable()->index();
                $table->string('reconciliation_token', 64)->nullable()->index();
                $table->timestamp('reconciliation_started_at')->nullable();
                $table->timestamp('reconciliation_lease_until')->nullable()->index();
                $table->string('provider_refund_id', 191)->nullable()->index();
                $table->string('failure_code', 100)->nullable();
                $table->text('failure_message')->nullable();
                $table->boolean('requires_manual_review')->default(false)->index();
                $table->json('sanitized_response')->nullable();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['payment_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_attempts');
    }
};
