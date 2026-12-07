<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            if (!Schema::hasColumn('blog_posts', 'status')) {
                $table->string('status', 20)->default('published')->index()->after('is_published');
            }
            if (!Schema::hasColumn('blog_posts', 'scheduled_at')) {
                $table->timestamp('scheduled_at')->nullable()->index()->after('published_at');
            }
            if (!Schema::hasColumn('blog_posts', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->index()->after('status');
            }
            if (!Schema::hasColumn('blog_posts', 'allow_comments')) {
                $table->boolean('allow_comments')->default(true)->after('is_featured');
            }
        });

        // Backfill existing posts based on is_published flag
        DB::table('blog_posts')->where('is_published', true)->update(['status' => 'published']);
        DB::table('blog_posts')->where('is_published', false)->update(['status' => 'draft']);
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn(['status', 'scheduled_at', 'is_featured', 'allow_comments']);
        });
    }
};
