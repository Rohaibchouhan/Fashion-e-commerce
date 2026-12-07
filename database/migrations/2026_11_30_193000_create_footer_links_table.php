<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('footer_links')) {
            Schema::create('footer_links', function (Blueprint $table) {
                $table->id();
                $table->string('label', 120);
                $table->string('column', 32)->index(); // collection | help_support | policies
                $table->string('link_type', 32)->index(); // cms_page | store_page | category | custom_url
                $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->string('store_route_key', 64)->nullable();
                $table->string('custom_url', 500)->nullable();
                $table->unsignedInteger('sort_order')->default(0)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_highlight')->default(false);
                $table->timestamps();

                $table->unique('page_id');
            });
        }

        // Backfill default storefront footer links and existing show_in_footer CMS pages if empty
        if (DB::table('footer_links')->count() === 0) {
            $now = now();
            $defaults = [
                // Collection column
                ['label' => "Men's Wardrobe", 'column' => 'collection', 'link_type' => 'store_page', 'store_route_key' => 'men', 'sort_order' => 1, 'is_highlight' => false],
                ['label' => "Women's Wardrobe", 'column' => 'collection', 'link_type' => 'store_page', 'store_route_key' => 'women', 'sort_order' => 2, 'is_highlight' => false],
                ['label' => 'New Arrivals', 'column' => 'collection', 'link_type' => 'store_page', 'store_route_key' => 'new-arrivals', 'sort_order' => 3, 'is_highlight' => false],
                ['label' => 'Best Sellers', 'column' => 'collection', 'link_type' => 'store_page', 'store_route_key' => 'best-sellers', 'sort_order' => 4, 'is_highlight' => false],
                ['label' => 'Trending Pieces', 'column' => 'collection', 'link_type' => 'store_page', 'store_route_key' => 'trending', 'sort_order' => 5, 'is_highlight' => false],
                ['label' => 'Sale & Archive', 'column' => 'collection', 'link_type' => 'store_page', 'store_route_key' => 'sale', 'sort_order' => 6, 'is_highlight' => true],

                // Help & Support column
                ['label' => 'Track Your Order', 'column' => 'help_support', 'link_type' => 'store_page', 'store_route_key' => 'order-tracking', 'sort_order' => 1, 'is_highlight' => false],
                ['label' => 'Returns & Exchanges', 'column' => 'help_support', 'link_type' => 'store_page', 'store_route_key' => 'returns-exchanges', 'sort_order' => 2, 'is_highlight' => false],
                ['label' => 'Frequently Asked Questions', 'column' => 'help_support', 'link_type' => 'store_page', 'store_route_key' => 'faq', 'sort_order' => 3, 'is_highlight' => false],
                ['label' => 'Contact Us', 'column' => 'help_support', 'link_type' => 'store_page', 'store_route_key' => 'contact', 'sort_order' => 4, 'is_highlight' => false],
                ['label' => 'Our Story & Craft', 'column' => 'help_support', 'link_type' => 'store_page', 'store_route_key' => 'about', 'sort_order' => 5, 'is_highlight' => false],
                ['label' => 'Styling Journal', 'column' => 'help_support', 'link_type' => 'store_page', 'store_route_key' => 'blog', 'sort_order' => 6, 'is_highlight' => false],
            ];

            foreach ($defaults as $row) {
                DB::table('footer_links')->insert(array_merge($row, [
                    'page_id' => null,
                    'category_id' => null,
                    'custom_url' => null,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            // Backfill existing CMS pages marked show_in_footer = true into Policies column
            $footerPages = DB::table('pages')->where('show_in_footer', true)->orderBy('sort_order')->orderBy('id')->get();
            foreach ($footerPages as $p) {
                DB::table('footer_links')->insert([
                    'label' => $p->title,
                    'column' => 'policies',
                    'link_type' => 'cms_page',
                    'page_id' => $p->id,
                    'category_id' => null,
                    'store_route_key' => null,
                    'custom_url' => null,
                    'sort_order' => (int) ($p->sort_order ?? 0),
                    'is_active' => true,
                    'is_highlight' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('footer_links');
    }
};
