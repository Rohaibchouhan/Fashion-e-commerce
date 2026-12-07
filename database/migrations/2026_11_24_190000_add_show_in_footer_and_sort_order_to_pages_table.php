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
        Schema::table('pages', function (Blueprint $table) {
            if (!Schema::hasColumn('pages', 'show_in_footer')) {
                $table->boolean('show_in_footer')->default(false)->after('is_published')->index();
            }
            if (!Schema::hasColumn('pages', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('show_in_footer')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (Schema::hasColumn('pages', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
            if (Schema::hasColumn('pages', 'show_in_footer')) {
                $table->dropColumn('show_in_footer');
            }
        });
    }
};
