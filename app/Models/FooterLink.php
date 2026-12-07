<?php

namespace App\Models;

use App\Http\Controllers\Api\V1\Content\CmsController as ApiCmsController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FooterLink extends Model
{
    public const COLUMNS = [
        'collection' => 'Collection',
        'help_support' => 'Help & Support',
        'policies' => 'Policies',
    ];

    public const LINK_TYPES = [
        'cms_page' => 'Existing CMS Page',
        'store_page' => 'Existing Store Page',
        'category' => 'Product Category',
        'custom_url' => 'Custom URL',
    ];

    public const STORE_PAGES = [
        'men' => ['label' => "Men's Wardrobe", 'url' => '/men'],
        'women' => ['label' => "Women's Wardrobe", 'url' => '/women'],
        'new-arrivals' => ['label' => 'New Arrivals', 'url' => '/new-arrivals'],
        'best-sellers' => ['label' => 'Best Sellers', 'url' => '/best-sellers'],
        'trending' => ['label' => 'Trending Pieces', 'url' => '/trending'],
        'sale' => ['label' => 'Sale & Archive', 'url' => '/sale'],
        'shop' => ['label' => 'All Products (Shop)', 'url' => '/shop'],
        'categories' => ['label' => 'Categories Directory', 'url' => '/categories'],
        'order-tracking' => ['label' => 'Track Your Order', 'url' => '/order-tracking'],
        'returns-exchanges' => ['label' => 'Returns & Exchanges', 'url' => '/account/returns'],
        'faq' => ['label' => 'Frequently Asked Questions', 'url' => '/faq'],
        'contact' => ['label' => 'Contact Us', 'url' => '/contact'],
        'about' => ['label' => 'Our Story & Craft', 'url' => '/about'],
        'blog' => ['label' => 'Styling Journal', 'url' => '/blog'],
    ];

    protected $fillable = [
        'label',
        'column',
        'link_type',
        'page_id',
        'category_id',
        'store_route_key',
        'custom_url',
        'sort_order',
        'is_active',
        'is_highlight',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'is_highlight' => 'boolean',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Resolve the public storefront URL for this footer link.
     * Returns null if the underlying target is missing, inactive, draft, or unsafe.
     */
    public function resolveUrl(): ?string
    {
        return match ($this->link_type) {
            'cms_page' => ($this->page && $this->page->is_published)
                ? ApiCmsController::resolvePageUrl($this->page->slug)
                : null,
            'store_page' => self::STORE_PAGES[$this->store_route_key]['url'] ?? null,
            'category' => ($this->category && $this->category->is_active)
                ? '/shop?category=' . urlencode($this->category->slug)
                : null,
            'custom_url' => self::sanitizeUrl($this->custom_url),
            default => null,
        };
    }

    public function destinationSummary(): string
    {
        return match ($this->link_type) {
            'cms_page' => $this->page
                ? 'CMS: /pages/' . $this->page->slug . ($this->page->is_published ? '' : ' (Draft)')
                : 'Missing CMS Page',
            'store_page' => 'Store: ' . (self::STORE_PAGES[$this->store_route_key]['url'] ?? $this->store_route_key),
            'category' => $this->category
                ? 'Category: /shop?category=' . $this->category->slug
                : 'Missing Category',
            'custom_url' => 'Custom: ' . ($this->custom_url ?? ''),
            default => 'Unknown',
        };
    }

    public static function sanitizeUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        return null;
    }
}
