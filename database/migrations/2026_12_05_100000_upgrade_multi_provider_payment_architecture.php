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
            DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_status` ENUM('pending','authorized','paid','failed','cancelled','partially_refunded','refunded') NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE `payments` MODIFY COLUMN `status` ENUM('pending','authorized','paid','failed','cancelled','partially_refunded','refunded') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'provider')) {
                $table->string('provider', 50)->nullable()->index()->after('payment_method');
            }
            if (!Schema::hasColumn('payments', 'environment')) {
                $table->enum('environment', ['test', 'live'])->default('test')->index()->after('is_test');
            }
            if (!Schema::hasColumn('payments', 'idempotency_key')) {
                $table->string('idempotency_key', 120)->nullable()->unique()->after('transaction_id');
            }
            if (!Schema::hasColumn('payments', 'provider_checkout_id')) {
                $table->string('provider_checkout_id')->nullable()->index()->after('idempotency_key');
            }
            if (!Schema::hasColumn('payments', 'provider_payment_id')) {
                $table->string('provider_payment_id')->nullable()->index()->after('provider_checkout_id');
            }
            if (!Schema::hasColumn('payments', 'cod_collection_status')) {
                $table->enum('cod_collection_status', ['pending', 'collected', 'failed'])->nullable()->index()->after('failure_reason');
            }
            if (!Schema::hasColumn('payments', 'cod_collected_at')) {
                $table->timestamp('cod_collected_at')->nullable()->after('cod_collection_status');
            }
            if (!Schema::hasColumn('payments', 'cod_collected_by')) {
                $table->foreignId('cod_collected_by')->nullable()->after('cod_collected_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('payments', 'cod_notes')) {
                $table->text('cod_notes')->nullable()->after('cod_collected_by');
            }
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_transactions', 'provider')) {
                $table->string('provider', 50)->nullable()->index()->after('payment_id');
            }
            if (!Schema::hasColumn('payment_transactions', 'environment')) {
                $table->enum('environment', ['test', 'live'])->default('test')->index()->after('is_test');
            }
            if (!Schema::hasColumn('payment_transactions', 'currency')) {
                $table->string('currency', 10)->default('USD')->after('amount');
            }
            if (!Schema::hasColumn('payment_transactions', 'idempotency_key')) {
                $table->string('idempotency_key', 120)->nullable()->index()->after('reference_id');
            }
            if (!Schema::hasColumn('payment_transactions', 'notes')) {
                $table->text('notes')->nullable()->after('raw_payload');
            }
        });

        if (!Schema::hasTable('payment_providers')) {
            Schema::create('payment_providers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique(); // stripe, paypal, cod, bank
                $table->string('name', 100);
                $table->boolean('is_enabled')->default(false)->index();
                $table->enum('environment', ['test', 'live'])->default('test');
                $table->longText('test_credentials')->nullable(); // encrypted JSON
                $table->longText('live_credentials')->nullable(); // encrypted JSON
                $table->json('public_config')->nullable();
                $table->string('connection_status', 30)->default('unconfigured'); // unconfigured, connected, error, coming_soon
                $table->timestamp('last_verified_at')->nullable();
                $table->text('last_verification_message')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payment_webhook_events')) {
            Schema::create('payment_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 50)->index();
                $table->string('event_id', 191);
                $table->string('event_type', 120)->index();
                $table->enum('environment', ['test', 'live'])->default('test')->index();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->boolean('signature_valid')->default(false);
                $table->enum('status', ['received', 'processed', 'ignored', 'failed'])->default('received')->index();
                $table->text('error_message')->nullable();
                $table->json('payload')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->unique(['provider', 'event_id'], 'payment_webhook_events_provider_event_unique');
            });
        }

        if (!Schema::hasTable('payment_status_histories')) {
            Schema::create('payment_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->string('previous_status', 50)->nullable();
                $table->string('new_status', 50);
                $table->string('event_type', 80)->index();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('description')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['payment_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_status_histories');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payment_providers');

        Schema::table('payment_transactions', function (Blueprint $table) {
            foreach (['provider', 'environment', 'currency', 'idempotency_key', 'notes'] as $col) {
                if (Schema::hasColumn('payment_transactions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'cod_collected_by')) {
                $table->dropForeign(['cod_collected_by']);
            }
            foreach ([
                'provider',
                'environment',
                'idempotency_key',
                'provider_checkout_id',
                'provider_payment_id',
                'cod_collection_status',
                'cod_collected_at',
                'cod_collected_by',
                'cod_notes',
            ] as $col) {
                if (Schema::hasColumn('payments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
