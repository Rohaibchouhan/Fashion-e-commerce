<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            if (!Schema::hasColumn('product_reviews', 'status')) {
                $table->string('status', 20)->default('pending')->after('is_approved')->index();
            }
            if (!Schema::hasColumn('product_reviews', 'deleted_at')) {
                $table->softDeletes()->after('images');
            }
        });

        // Sync existing data: if is_approved is true, set status = 'approved'
        DB::table('product_reviews')->where('is_approved', true)->update(['status' => 'approved']);
        DB::table('product_reviews')->where('is_approved', false)->update(['status' => 'pending']);
    }

    public function down(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            if (Schema::hasColumn('product_reviews', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            if (Schema::hasColumn('product_reviews', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
