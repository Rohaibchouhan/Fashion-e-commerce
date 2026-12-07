<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'confirmation_token_hash')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->char('confirmation_token_hash', 64)->nullable()->unique()->after('guest_session_id');
                $table->timestamp('confirmation_token_expires_at')->nullable()->after('confirmation_token_hash');
                $table->timestamp('confirmation_token_revoked_at')->nullable()->after('confirmation_token_expires_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'confirmation_token_hash')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropUnique(['confirmation_token_hash']);
                $table->dropColumn([
                    'confirmation_token_hash',
                    'confirmation_token_expires_at',
                    'confirmation_token_revoked_at',
                ]);
            });
        }
    }
};
