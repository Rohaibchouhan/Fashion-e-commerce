<?php

namespace App\Http\Controllers\Api\V1\Content;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Faq;
use App\Models\FooterLink;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Models\Product;
use App\Models\TrustBadge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CmsController extends Controller
{
    public function banners(): JsonResponse
    {
        $banners = Banner::active()->get();

        return response()->json([
            'success' => true,
            'data' => $banners->map(function ($b) {
                $safeUrl = ($b->button_url && \App\Http\Controllers\Admin\CmsController::isSafeBannerUrl($b->button_url))
                    ? $b->button_url
                    : null;

                return [
                    'id' => (string) $b->id,
                    'title' => $b->title,
                    'subtitle' => $b->subtitle,
                    'imageDesktop' => $b->image_desktop,
                    'imageMobile' => $b->image_mobile ?? $b->image_desktop,
                    'buttonText' => $b->button_text,
                    'buttonUrl' => $safeUrl,
                    'position' => $b->position,
                    'sortOrder' => (int) ($b->sort_order ?? 0),
                ];
            }),
        ]);
    }

    public function homepageSections(): JsonResponse
    {
        $sections = HomepageSection::active()->get();

        $payload = [];
        foreach ($sections as $section) {
            $item = $section->toArray();
            if ($section->section_key === 'outfit_builder') {
                $item['resolved_products'] = $this->resolveOutfitBuilderProducts($section);
            }
            $payload[$section->section_key] = $item;
        }

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    /**
     * Resolve configured outfit_builder product references into active, purchasable ProductResource arrays.
     * Excludes inactive, soft-deleted, and zero-available-stock products/variants while preserving configured order.
     */
    public function resolveOutfitBuilderProducts(HomepageSection $section): array
    {
        if (!$section->is_active || !is_array($section->content)) {
            return [];
        }

        $rawIds = $section->content['product_ids'] ?? [];
        if (!is_array($rawIds) || empty($rawIds)) {
            return [];
        }

        $orderedIds = [];
        foreach ($rawIds as $rawId) {
            if (is_int($rawId) || (is_string($rawId) && ctype_digit($rawId))) {
                $id = (int) $rawId;
                if ($id > 0 && !in_array($id, $orderedIds, true)) {
                    $orderedIds[] = $id;
                }
            }
        }

        if (empty($orderedIds)) {
            return [];
        }

        $productsById = Product::with([
            'category',
            'images',
            'variants' => fn ($q) => $q->where('is_active', true)->with('inventory'),
            'reviews' => fn ($q) => $q->where('is_approved', true)->latest()->limit(10)->with('user'),
        ])
            ->whereIn('id', $orderedIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $resolved = [];
        $request = request();

        foreach ($orderedIds as $id) {
            $product = $productsById->get($id);
            if (!$product) {
                continue;
            }

            $purchasableVariants = $product->variants
                ->filter(fn ($v) => (bool) $v->is_active && $v->available_stock > 0)
                ->values();

            if ($purchasableVariants->isEmpty()) {
                continue;
            }

            $product->setRelation('variants', $purchasableVariants);
            $resolved[] = (new ProductResource($product))->resolve($request);
        }

        return $resolved;
    }

    public function trustBadges(): JsonResponse
    {
        $badges = TrustBadge::active()->get();

        return response()->json([
            'success' => true,
            'data' => $badges->map(fn ($b) => [
                'id' => (string) $b->id,
                'title' => $b->title,
                'description' => $b->description,
                'icon' => $b->icon,
            ]),
        ]);
    }

    public function faqs(Request $request): JsonResponse
    {
        $query = Faq::active();
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function footerPages(): JsonResponse
    {
        $pages = Page::published()
            ->inFooter()
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'title', 'slug', 'sort_order']);

        $data = $pages->map(function ($page) {
            return [
                'title' => $page->title,
                'slug' => $page->slug,
                'sort_order' => (int) $page->sort_order,
                'url' => self::resolvePageUrl($page->slug),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Central storefront Footer Menu API grouped by column:
     * collection, help_support, and policies.
     * Enforces active status, published CMS page status, and active category status.
     */
    public function footerMenu(): JsonResponse
    {
        $links = FooterLink::with(['page', 'category'])
            ->active()
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $grouped = [
            'collection' => [],
            'help_support' => [],
            'policies' => [],
        ];

        $seenUrls = [];

        foreach ($links as $link) {
            if (!array_key_exists($link->column, $grouped)) {
                continue;
            }

            $url = $link->resolveUrl();
            if (!$url) {
                continue;
            }

            // Avoid duplicate links in the same column
            $dedupeKey = $link->column . '|' . $url;
            if (isset($seenUrls[$dedupeKey])) {
                continue;
            }
            $seenUrls[$dedupeKey] = true;

            $grouped[$link->column][] = [
                'id' => (int) $link->id,
                'label' => $link->label,
                'url' => $url,
                'link_type' => $link->link_type,
                'sort_order' => (int) $link->sort_order,
                'is_highlight' => (bool) $link->is_highlight,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $grouped,
        ]);
    }

    public static function resolvePageUrl(string $slug): string
    {
        $slug = trim($slug);
        $policyMap = [
            'privacy' => '/policies/privacy',
            'privacy-policy' => '/policies/privacy',
            'terms' => '/policies/terms',
            'terms-conditions' => '/policies/terms',
            'terms-and-conditions' => '/policies/terms',
            'return' => '/policies/returns',
            'returns' => '/policies/returns',
            'return-policy' => '/policies/returns',
            'returns-policy' => '/policies/returns',
            'refund' => '/policies/refund',
            'refund-policy' => '/policies/refund',
            'refunds-policy' => '/policies/refund',
            'shipping' => '/policies/shipping',
            'shipping-policy' => '/policies/shipping',
            'shipping-returns' => '/policies/shipping',
            'cancellation' => '/policies/cancellation',
            'cancellation-policy' => '/policies/cancellation',
            'exchange' => '/policies/exchange',
            'exchange-policy' => '/policies/exchange',
            'exchanges-policy' => '/policies/exchange',
            'payment' => '/policies/payment',
            'payment-policy' => '/policies/payment',
            'cookie' => '/policies/cookies',
            'cookies' => '/policies/cookies',
            'cookie-policy' => '/policies/cookies',
        ];

        if (isset($policyMap[$slug])) {
            return $policyMap[$slug];
        }

        if (preg_match('/^[a-z0-9\-]+$/i', $slug)) {
            return '/pages/' . urlencode($slug);
        }

        return '/pages/' . urlencode($slug);
    }

    public function page(string $slug): JsonResponse
    {
        $page = Page::published()->where('slug', $slug)->first();

        if (!$page) {
            return response()->json(['success' => false, 'message' => 'Page not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (string) $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => $page->content,
                'excerpt' => $page->excerpt,
                'metaTitle' => $page->meta_title,
                'metaDescription' => $page->meta_description,
            ],
        ]);
    }

    public function blogPosts(Request $request): JsonResponse
    {
        $limit = $request->integer('limit', 9);
        $query = BlogPost::published()
            ->with(['category', 'author', 'tags'])
            ->latest('published_at');

        if ($request->has('featured') && $request->boolean('featured')) {
            $query->featured();
        }

        if ($request->has('category') && $request->category !== 'all') {
            $catSlug = $request->category;
            $query->whereHas('category', fn ($q) => $q->where('slug', $catSlug)->orWhere('name', $catSlug));
        }

        if ($request->has('tag') && $request->tag !== 'all') {
            $tagSlug = $request->tag;
            $query->whereHas('tags', fn ($q) => $q->where('slug', $tagSlug)->orWhere('name', $tagSlug));
        }

        $posts = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => $posts->map(function ($p) {
                $wordCount = str_word_count(strip_tags($p->content ?? $p->excerpt ?? ''));
                $readingTime = max(1, (int) ceil($wordCount / 200));

                return [
                    'id' => (string) $p->id,
                    'title' => $p->title,
                    'slug' => $p->slug,
                    'excerpt' => $p->excerpt,
                    'featuredImage' => $p->featured_image,
                    'category' => $p->category?->name,
                    'author' => $p->author?->name ?? 'WearDay Studio',
                    'publishedAt' => $p->published_at?->toISOString(),
                    'readingTime' => $readingTime,
                    'isFeatured' => (bool) $p->is_featured,
                    'tags' => $p->tags->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug]),
                ];
            }),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    public function blogCategories(): JsonResponse
    {
        $categories = BlogCategory::where('is_active', true)
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $categories->map(fn ($c) => [
                'id' => (string) $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'description' => $c->description,
                'image' => $c->image,
                'postCount' => $c->posts_count,
            ]),
        ]);
    }

    public function blogTags(): JsonResponse
    {
        $tags = BlogTag::withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $tags->map(fn ($t) => [
                'id' => (string) $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'description' => $t->description,
                'postCount' => $t->posts_count,
            ]),
        ]);
    }

    public function blogPost(Request $request, string $slug): JsonResponse
    {
        $query = BlogPost::with(['category', 'author', 'tags'])
            ->where('slug', $slug);

        if ($request->boolean('preview')) {
            // Draft preview must be protected and accessible only to authorized users
            if (!auth('sanctum')->check() && !auth()->check()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized preview access.'], 403);
            }
        } else {
            $query->published();
        }

        $post = $query->first();

        if (!$post) {
            return response()->json(['success' => false, 'message' => 'Blog article not found.'], 404);
        }

        if (!$request->boolean('preview')) {
            $post->increment('view_count');
        }

        $wordCount = str_word_count(strip_tags($post->content ?? $post->excerpt ?? ''));
        $readingTime = max(1, (int) ceil($wordCount / 200));

        return response()->json([
            'success' => true,
            'data' => [
                'id' => (string) $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'content' => $post->content,
                'excerpt' => $post->excerpt,
                'featuredImage' => $post->featured_image,
                'category' => $post->category?->name,
                'author' => $post->author?->name ?? 'WearDay Studio',
                'publishedAt' => $post->published_at?->toISOString(),
                'readingTime' => $readingTime,
                'viewCount' => $post->view_count,
                'tags' => $post->tags->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug]),
            ],
        ]);
    }
}

