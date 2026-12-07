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
        if (Schema::hasTable('notifications') && ! Schema::hasColumn('notifications', 'audience')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->string('audience', 20)->default('customer')->after('notifiable_id');
                $table->index(
                    ['notifiable_type', 'notifiable_id', 'audience', 'read_at'],
                    'notifications_notifiable_audience_read_idx'
                );
            });
        }

        if (! Schema::hasTable('push_tokens')) {
            Schema::create('push_tokens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('audience', 20);
                $table->string('token', 512);
                $table->char('token_hash', 64)->unique();
                $table->string('platform', 20)->default('web');
                $table->string('user_agent', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'audience', 'is_active'], 'push_tokens_user_audience_active_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('push_tokens');

        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'audience')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropIndex('notifications_notifiable_audience_read_idx');
                $table->dropColumn('audience');
            });
        }
    }
};
