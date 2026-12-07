<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('blog_categories', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }
            if (!Schema::hasColumn('blog_categories', 'image')) {
                $table->string('image')->nullable()->after('description');
            }
            if (!Schema::hasColumn('blog_categories', 'parent_id')) {
                $table->foreignId('parent_id')->nullable()->after('image')->constrained('blog_categories')->nullOnDelete();
            }
            if (!Schema::hasColumn('blog_categories', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('parent_id');
            }
        });

        Schema::table('blog_tags', function (Blueprint $table) {
            if (!Schema::hasColumn('blog_tags', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }
        });

        Schema::table('blog_posts', function (Blueprint $table) {
            if (!Schema::hasColumn('blog_posts', 'canonical_url')) {
                $table->string('canonical_url')->nullable()->after('meta_description');
            }
            if (!Schema::hasColumn('blog_posts', 'social_image')) {
                $table->string('social_image')->nullable()->after('canonical_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn(['canonical_url', 'social_image']);
        });

        Schema::table('blog_tags', function (Blueprint $table) {
            $table->dropColumn(['description']);
        });

        Schema::table('blog_categories', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn(['description', 'image', 'parent_id', 'is_active']);
        });
    }
};
