<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('contact_replies')) {
            Schema::create('contact_replies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contact_message_id')->constrained('contact_messages')->cascadeOnDelete();
                $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('recipient_email', 191);
                $table->string('subject', 200);
                $table->text('body');
                $table->enum('delivery_status', ['queued', 'sent', 'failed'])->default('queued')->index();
                $table->text('error_message')->nullable();
                $table->string('idempotency_key', 64)->nullable()->unique();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['contact_message_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_replies');
    }
};
