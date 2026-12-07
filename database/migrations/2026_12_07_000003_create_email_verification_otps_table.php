<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_verification_otps')) {
            Schema::create('email_verification_otps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('purpose', 50)->default('account_activation')->index();
                $table->string('otp_hash');
                $table->timestamp('expires_at')->index();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->unsignedTinyInteger('max_attempts')->default(5);
                $table->timestamp('consumed_at')->nullable();
                $table->timestamp('invalidated_at')->nullable();
                $table->timestamp('last_sent_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'purpose']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_verification_otps');
    }
};
