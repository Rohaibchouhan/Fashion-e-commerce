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
        if (! Schema::hasTable('push_outbox')) {
            Schema::create('push_outbox', function (Blueprint $table) {
                $table->id();
                $table->uuid('notification_id')->nullable();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('audience', 20);
                $table->string('dedupe_key', 191)->nullable()->unique();
                $table->json('payload');
                $table->string('status', 20)->default('pending');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->unsignedTinyInteger('max_attempts')->default(3);
                $table->timestamp('next_attempt_at')->nullable();
                $table->string('claim_token', 64)->nullable();
                $table->timestamp('lease_until')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'next_attempt_at', 'lease_until'], 'push_outbox_dispatch_idx');
                $table->index(['user_id', 'audience'], 'push_outbox_user_audience_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('push_outbox');
    }
};
