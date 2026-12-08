<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Category;
use App\Models\Faq;
use App\Models\FooterLink;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Models\Product;
use App\Models\TrustBadge;
use App\Models\User;
use App\Services\CacheRevalidationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CmsController extends Controller
{
    public function banners()
    {
        $banners = Banner::orderBy('sort_order')->get();
        $sections = HomepageSection::orderBy('sort_order')->get();
        $trustBadges = TrustBadge::orderBy('sort_order')->get();

        return view('admin.cms.banners', compact('banners', 'sections', 'trustBadges'));
    }

    public function storeBanner(Request $request)
    {
        $data = $this->validateAndPrepareBanner($request);
        Banner::create($data);

        return back()->with('success', 'Banner created.');
    }

    public function editBanner(Banner $banner)
    {
        return view('admin.cms.banners-edit', compact('banner'));
    }

    public function updateBanner(Request $request, Banner $banner)
    {
        $data = $this->validateAndPrepareBanner($request, $banner);
        $banner->update($data);

        return redirect()
            ->route('admin.cms.banners')
            ->with('success', "Banner '{$banner->title}' updated.");
    }

    public function toggleBanner(Banner $banner)
    {
        $banner->update(['is_active' => !$banner->is_active]);
        return back()->with('success', "Banner '{$banner->title}' status updated.");
    }

    public function destroyBanner(Banner $banner)
    {
        $title = $banner->title;
        $banner->delete();

        return back()->with('success', "Banner '{$title}' deleted.");
    }

    // ─── Homepage Sections CRUD ──────────────────────────────────────────────

    public function storeHomepageSection(Request $request)
    {
        $data = $this->validateHomepageSection($request);
        HomepageSection::create($data);

        return back()->with('success', "Homepage section '{$data['title']}' created.");
    }

    public function updateHomepageSection(Request $request, HomepageSection $section)
    {
        $data = $this->validateHomepageSection($request, $section);
        $section->update($data);

        return back()->with('success', "Homepage section '{$section->title}' updated.");
    }

    public function toggleHomepageSection(HomepageSection $section)
    {
        $section->update(['is_active' => !$section->is_active]);
        return back()->with('success', "Homepage section '{$section->title}' visibility updated.");
    }

    public function destroyHomepageSection(HomepageSection $section)
    {
        $title = $section->title;
        $section->delete();

        return back()->with('success', "Homepage section '{$title}' deleted.");
    }

    public function validateHomepageSection(Request $request, ?HomepageSection $section = null): array
    {
        $request->merge([
            'section_key' => strtolower(trim((string) $request->input('section_key', ''))),
        ]);

        $validated = $request->validate([
            'section_key' => [
                'required',
                'string',
                'max:80',
                'alpha_dash',
                $section
                    ? \Illuminate\Validation\Rule::unique('homepage_sections', 'section_key')->ignore($section->id)
                    : \Illuminate\Validation\Rule::unique('homepage_sections', 'section_key'),
            ],
            'title' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:300',
            'content_json' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $content = $section?->content;
        if ($request->has('content_json')) {
            $raw = trim((string) ($validated['content_json'] ?? ''));
            if ($raw === '') {
                $content = null;
            } else {
                $decoded = json_decode($raw, true);
                if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'content_json' => ['Section content must be valid JSON (object or array).'],
                    ]);
                }
                $content = $decoded;
            }
        }

        if ($validated['section_key'] === 'outfit_builder') {
            $content = $this->validateOutfitBuilderContent($content, $request->has('content_json'));
        }

        return [
            'section_key' => $validated['section_key'],
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'content' => $content,
            'sort_order' => $validated['sort_order'] ?? ($section?->sort_order ?? 0),
            'is_active' => $section
                ? $request->boolean('is_active')
                : ($request->has('is_active') ? $request->boolean('is_active') : true),
        ];
    }

    /**
     * Validate outfit_builder section JSON structure and product ID references.
     * Ensures product_ids is a non-empty list of unique existing (non-deleted) product IDs.
     */
    public function validateOutfitBuilderContent(?array $content, bool $contentProvided): array
    {
        if (!is_array($content) || !array_key_exists('product_ids', $content) || !is_array($content['product_ids'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content_json' => ['Outfit Builder content must be JSON containing a "product_ids" array (e.g. {"product_ids": [1, 2, 3]}).'],
            ]);
        }

        $rawIds = $content['product_ids'];
        if (count($rawIds) === 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content_json' => ['Outfit Builder "product_ids" must contain at least one product ID.'],
            ]);
        }

        $normalizedIds = [];
        foreach ($rawIds as $rawId) {
            if (is_bool($rawId) || (!is_int($rawId) && !(is_string($rawId) && ctype_digit($rawId)))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'content_json' => ['Every entry in "product_ids" must be a positive integer product ID.'],
                ]);
            }
            $id = (int) $rawId;
            if ($id <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'content_json' => ['Every entry in "product_ids" must be a positive integer product ID.'],
                ]);
            }
            $normalizedIds[] = $id;
        }

        if (count($normalizedIds) !== count(array_unique($normalizedIds))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content_json' => ['Outfit Builder "product_ids" must not contain duplicate product IDs.'],
            ]);
        }

        $existingIds = \App\Models\Product::whereIn('id', $normalizedIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $missingIds = array_values(array_diff($normalizedIds, $existingIds));
        if (!empty($missingIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'content_json' => ['Outfit Builder references non-existent or deleted product IDs: ' . implode(', ', $missingIds) . '.'],
            ]);
        }

        return [
            ...$content,
            'product_ids' => $normalizedIds,
        ];
    }

    // ─── Trust Badges CRUD ───────────────────────────────────────────────────

    public const ALLOWED_TRUST_BADGE_ICONS = [
        'ShieldCheck',
        'Truck',
        'RotateCcw',
        'Star',
        'Heart',
        'Award',
        'Sparkles',
        'Lock',
        'Leaf',
    ];

    public function storeTrustBadge(Request $request)
    {
        $data = $this->validateTrustBadge($request);
        TrustBadge::create($data);

        return back()->with('success', "Trust badge '{$data['title']}' created.");
    }

    public function updateTrustBadge(Request $request, TrustBadge $badge)
    {
        $data = $this->validateTrustBadge($request, $badge);
        $badge->update($data);

        return back()->with('success', "Trust badge '{$badge->title}' updated.");
    }

    public function toggleTrustBadge(TrustBadge $badge)
    {
        $badge->update(['is_active' => !$badge->is_active]);
        return back()->with('success', "Trust badge '{$badge->title}' visibility updated.");
    }

    public function destroyTrustBadge(TrustBadge $badge)
    {
        $title = $badge->title;
        $badge->delete();

        return back()->with('success', "Trust badge '{$title}' deleted.");
    }

    public function validateTrustBadge(Request $request, ?TrustBadge $badge = null): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'icon' => ['required', 'string', \Illuminate\Validation\Rule::in(self::ALLOWED_TRUST_BADGE_ICONS)],
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        return [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'],
            'sort_order' => $validated['sort_order'] ?? ($badge?->sort_order ?? 0),
            'is_active' => $badge
                ? $request->boolean('is_active')
                : ($request->has('is_active') ? $request->boolean('is_active') : true),
        ];
    }

    public function validateAndPrepareBanner(Request $request, ?Banner $banner = null): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:300',
            'image_desktop' => 'nullable|url|max:500',
            'image_desktop_file' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'image_mobile' => 'nullable|url|max:500',
            'image_mobile_file' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'remove_image_mobile' => 'nullable|boolean',
            'button_text' => 'nullable|string|max:50',
            'button_url' => 'nullable|string|max:255',
            'position' => 'required|in:hero_main,promo_strip,collection_banner',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $buttonUrl = isset($validated['button_url']) ? trim((string) $validated['button_url']) : null;
        if ($buttonUrl !== null && $buttonUrl !== '' && ! self::isSafeBannerUrl($buttonUrl)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'button_url' => ['Banner destination URL must be a relative path starting with / or an http(s) URL.'],
            ]);
        }

        if ($request->hasFile('image_desktop_file')) {
            $imageDesktop = $this->storeBannerImageFile($request->file('image_desktop_file'));
        } elseif (! empty($validated['image_desktop'])) {
            $imageDesktop = $validated['image_desktop'];
        } elseif ($banner) {
            $imageDesktop = $banner->image_desktop;
        } else {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image_desktop' => ['Please upload a desktop banner image or provide a valid image URL.'],
            ]);
        }

        if ($request->hasFile('image_mobile_file')) {
            $imageMobile = $this->storeBannerImageFile($request->file('image_mobile_file'));
        } elseif ($request->boolean('remove_image_mobile')) {
            $imageMobile = null;
        } elseif (! empty($validated['image_mobile'])) {
            $imageMobile = $validated['image_mobile'];
        } else {
            $imageMobile = $banner?->image_mobile;
        }

        return [
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'image_desktop' => $imageDesktop,
            'image_mobile' => $imageMobile,
            'button_text' => $validated['button_text'] ?? null,
            'button_url' => ($buttonUrl !== '' ? $buttonUrl : null),
            'position' => $validated['position'],
            'sort_order' => $validated['sort_order'] ?? ($banner?->sort_order ?? 0),
            'is_active' => $banner
                ? $request->boolean('is_active')
                : ($request->has('is_active') ? $request->boolean('is_active') : true),
        ];
    }

    public static function isSafeBannerUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return true;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return true;
        }

        $scheme = parse_url($trimmed, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
    }

    protected function storeBannerImageFile(\Illuminate\Http\UploadedFile $file): string
    {
        if (! Storage::disk('public')->exists('banners')) {
            Storage::disk('public')->makeDirectory('banners');
        }

        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = Str::uuid()->toString() . '.' . strtolower($ext);
        $path = $file->storeAs('banners', $filename, 'public');

        return asset('storage/' . $path);
    }

    public function pages(Request $request)
    {
        $activeTab = $request->query('tab', 'pages');

        // Page query & filters
        $pageQuery = Page::with('footerLink');
        if ($request->filled('search')) {
            $term = trim($request->search);
            $pageQuery->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('slug', 'like', "%{$term}%")
                  ->orWhere('excerpt', 'like', "%{$term}%")
                  ->orWhere('content', 'like', "%{$term}%");
            });
        }
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'published') {
                $pageQuery->where('is_published', true);
            } elseif ($request->status === 'draft') {
                $pageQuery->where('is_published', false);
            }
        }
        $sort = $request->query('sort', 'updated');
        match ($sort) {
            'title' => $pageQuery->orderBy('title', 'asc'),
            'created' => $pageQuery->orderBy('created_at', 'desc'),
            default => $pageQuery->orderBy('updated_at', 'desc'),
        };
        $pages = $pageQuery->paginate(15)->withQueryString();

        // Real Metrics
        $totalPages = Page::count();
        $publishedPages = Page::where('is_published', true)->count();
        $draftPages = Page::where('is_published', false)->count();
        $recentUpdates = Page::where('updated_at', '>=', now()->subDays(7))->count();

        // FAQ query & filters
        $faqQuery = Faq::query();
        if ($request->filled('faq_search')) {
            $term = trim($request->faq_search);
            $faqQuery->where(function ($q) use ($term) {
                $q->where('question', 'like', "%{$term}%")
                  ->orWhere('answer', 'like', "%{$term}%");
            });
        }
        if ($request->filled('category') && $request->category !== 'all') {
            $faqQuery->where('category', $request->category);
        }
        $faqs = $faqQuery->orderBy('sort_order')->orderBy('id', 'desc')->paginate(20, ['*'], 'faq_page')->withQueryString();
        $totalFaqs = Faq::count();
        $activeFaqs = Faq::where('is_active', true)->count();

        // Footer Menu query & filters
        $footerQuery = FooterLink::with(['page', 'category']);
        if ($request->filled('footer_column') && $request->footer_column !== 'all') {
            $footerQuery->where('column', $request->footer_column);
        }
        if ($request->filled('footer_search')) {
            $term = trim($request->footer_search);
            $footerQuery->where('label', 'like', "%{$term}%");
        }
        $footerLinks = $footerQuery
            ->orderByRaw("FIELD(`column`, 'collection', 'help_support', 'policies')")
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $totalFooterLinks = FooterLink::count();
        $activeFooterLinks = FooterLink::where('is_active', true)->count();

        return view('admin.cms.pages.index', compact(
            'pages',
            'faqs',
            'footerLinks',
            'activeTab',
            'totalPages',
            'publishedPages',
            'draftPages',
            'recentUpdates',
            'totalFaqs',
            'activeFaqs',
            'totalFooterLinks',
            'activeFooterLinks'
        ));
    }

    public function createPage()
    {
        return view('admin.cms.pages.create');
    }

    public function storePage(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => 'nullable|string|max:200|unique:pages,slug',
            'content' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'is_published' => 'nullable|boolean',
            'show_in_footer' => 'nullable|boolean',
            'placement' => 'nullable|in:collection,help_support,policies,none',
            'sort_order' => 'nullable|integer|min:0',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
        ]);

        $validated['slug'] = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['title']);

        // Check button action
        if ($request->input('action') === 'draft') {
            $validated['is_published'] = false;
        } elseif ($request->input('action') === 'publish') {
            $validated['is_published'] = true;
        } else {
            $validated['is_published'] = $request->boolean('is_published', true);
        }

        $placement = $request->input('placement');
        if ($placement === null || $placement === '') {
            $placement = $request->boolean('show_in_footer', false) ? 'policies' : 'none';
        }

        $validated['show_in_footer'] = $placement !== 'none';
        $validated['sort_order'] = max(0, (int) $request->input('sort_order', 0));
        unset($validated['placement']);

        $page = DB::transaction(function () use ($validated, $placement) {
            $created = Page::create($validated);
            $this->syncPageFooterPlacement($created, $placement, (int) $validated['sort_order']);
            DB::afterCommit(function () {
                CacheRevalidationService::revalidateTag('footer-pages');
            });
            return $created;
        });

        return redirect()->route('admin.cms.pages')
            ->with('success', "Page '{$page->title}' created successfully.");
    }

    public function editPage(Page $page)
    {
        $page->load('footerLink');
        return view('admin.cms.pages.edit', compact('page'));
    }

    public function updatePage(Request $request, Page $page)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => 'nullable|string|max:200|unique:pages,slug,' . $page->id,
            'content' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'is_published' => 'nullable|boolean',
            'show_in_footer' => 'nullable|boolean',
            'placement' => 'nullable|in:collection,help_support,policies,none',
            'sort_order' => 'nullable|integer|min:0',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
        ]);

        if (!empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['slug']);
        } else {
            $validated['slug'] = $page->slug;
        }

        if ($request->input('action') === 'draft') {
            $validated['is_published'] = false;
        } elseif ($request->input('action') === 'publish') {
            $validated['is_published'] = true;
        } elseif ($request->has('is_published')) {
            $validated['is_published'] = $request->boolean('is_published');
        }

        $placement = $request->input('placement');
        if ($placement === null || $placement === '') {
            $placement = $request->boolean('show_in_footer', false) ? 'policies' : 'none';
        }

        $validated['show_in_footer'] = $placement !== 'none';
        $validated['sort_order'] = max(0, (int) $request->input('sort_order', 0));
        unset($validated['placement']);

        DB::transaction(function () use ($page, $validated, $placement) {
            $page->update($validated);
            $this->syncPageFooterPlacement($page, $placement, (int) $validated['sort_order']);
            DB::afterCommit(function () {
                CacheRevalidationService::revalidateTag('footer-pages');
            });
        });

        return redirect()->route('admin.cms.pages')
            ->with('success', "Page '{$page->title}' updated successfully.");
    }

    /**
     * Keep Footer Menu (single source of truth) synchronized with a CMS Page's placement.
     * Ensures at most one FooterLink exists per CMS page (no duplicate links).
     */
    protected function syncPageFooterPlacement(Page $page, string $placement, int $sortOrder): void
    {
        if ($placement === 'none') {
            FooterLink::where('page_id', $page->id)->delete();
            return;
        }

        $existing = FooterLink::where('page_id', $page->id)->first();
        if ($existing) {
            $existing->update([
                'column' => $placement,
                'link_type' => 'cms_page',
                'label' => $existing->label ?: $page->title,
                'sort_order' => $sortOrder,
                'is_active' => true,
                'category_id' => null,
                'store_route_key' => null,
                'custom_url' => null,
            ]);
        } else {
            FooterLink::create([
                'label' => $page->title,
                'column' => $placement,
                'link_type' => 'cms_page',
                'page_id' => $page->id,
                'sort_order' => $sortOrder,
                'is_active' => true,
                'is_highlight' => false,
            ]);
        }
    }

    public function destroyPage(Page $page)
    {
        $title = $page->title;
        DB::transaction(function () use ($page) {
            FooterLink::where('page_id', $page->id)->delete();
            $page->delete();
            DB::afterCommit(function () {
                CacheRevalidationService::revalidateTag('footer-pages');
            });
        });

        return redirect()->route('admin.cms.pages')
            ->with('success', "Page '{$title}' has been removed.");
    }

    public function previewPage(Page $page)
    {
        return view('admin.cms.pages.preview', compact('page'));
    }

    public function bulkPageAction(Request $request)
    {
        $action = $request->input('bulk_action');
        $ids = $request->input('selected_pages', []);

        if (empty($ids) || !is_array($ids)) {
            return back()->with('error', 'Please select at least one page.');
        }

        DB::transaction(function () use ($action, $ids) {
            if ($action === 'publish') {
                Page::whereIn('id', $ids)->update(['is_published' => true]);
            } elseif ($action === 'draft') {
                Page::whereIn('id', $ids)->update(['is_published' => false]);
            } elseif ($action === 'delete') {
                FooterLink::whereIn('page_id', $ids)->delete();
                Page::whereIn('id', $ids)->delete();
            }
            DB::afterCommit(function () {
                CacheRevalidationService::revalidateTag('footer-pages');
            });
        });

        if ($action === 'publish') {
            return back()->with('success', count($ids) . ' pages published.');
        } elseif ($action === 'draft') {
            return back()->with('success', count($ids) . ' pages moved to draft.');
        } elseif ($action === 'delete') {
            return back()->with('success', count($ids) . ' pages permanently deleted.');
        }

        return back();
    }

    // -------------------------------------------------------------------------
    // Footer Menu Navigation Link Management (Central Authority)
    // -------------------------------------------------------------------------

    public function createFooterLink()
    {
        $pages = Page::orderByDesc('is_published')->orderBy('title')->get(['id', 'title', 'slug', 'is_published']);
        $categories = Category::active()->orderBy('name')->get(['id', 'name', 'slug']);
        $storePages = FooterLink::STORE_PAGES;
        $columns = FooterLink::COLUMNS;

        return view('admin.cms.footer_links.create', compact('pages', 'categories', 'storePages', 'columns'));
    }

    public function storeFooterLink(Request $request)
    {
        $validated = $this->validateFooterLinkRequest($request);

        DB::transaction(function () use ($validated) {
            if ($validated['link_type'] === 'cms_page' && !empty($validated['page_id'])) {
                // Single authority: update existing assignment for this CMS page rather than creating a duplicate
                $link = FooterLink::updateOrCreate(
                    ['page_id' => $validated['page_id']],
                    $validated
                );
                Page::where('id', $link->page_id)->update([
                    'show_in_footer' => (bool) $link->is_active,
                    'sort_order' => (int) $link->sort_order,
                ]);
            } else {
                FooterLink::create($validated);
            }

            DB::afterCommit(function () {
                CacheRevalidationService::revalidateTag('footer-pages');
            });
        });

        return redirect()->route('admin.cms.pages', ['tab' => 'footer'])
            ->with('success', "Footer navigation link '{$validated['label']}' saved.");
    }

    public function editFooterLink(FooterLink $footerLink)
    {
        $pages = Page::orderByDesc('is_published')->orderBy('title')->get(['id', 'title', 'slug', 'is_published']);
        $categories = Category::active()->orderBy('name')->get(['id', 'name', 'slug']);
        $storePages = FooterLink::STORE_PAGES;
        $columns = FooterLink::COLUMNS;

        return view('admin.cms.footer_links.edit', compact('footerLink', 'pages', 'categories', 'storePages', 'columns'));
    }

    public function updateFooterLink(Request $request, FooterLink $footerLink)
    {
        $validated = $this->validateFooterLinkRequest($request, $footerLink->id);
        $oldPageId = $footerLink->page_id;

        DB::transaction(function () use ($footerLink, $validated, $oldPageId) {
            // If switching away from an old CMS page, clear old page's show_in_footer flag
            if ($oldPageId && ($validated['link_type'] !== 'cms_page' || (int) $validated['page_id'] !== (int) $oldPageId)) {
                Page::where('id', $oldPageId)->update(['show_in_footer' => false]);
            }

            $footerLink->update($validated);

            if ($footerLink->link_type === 'cms_page' && $footerLink->page_id) {
                Page::where('id', $footerLink->page_id)->update([
                    'show_in_footer' => (bool) $footerLink->is_active,
                    'sort_order' => (int) $footerLink->sort_order,
                ]);
            }

            DB::afterCommit(function () {
                CacheRevalidationService::revalidateTag('footer-pages');
            });
        });

        return redirect()->route('admin.cms.pages', ['tab' => 'footer'])
            ->with('success', "Footer navigation link '{$footerLink->label}' updated.");
    }

    public function toggleFooterLinkStatus(FooterLink $footerLink)
    {
        DB::transaction(function () use ($footerLink) {
            $footerLink->is_active = !$footerLink->is_active;
            $footerLink->save();

            if ($footerLink->link_type === 'cms_page' && $footerLink->page_id) {
                Page::where('id', $footerLink->page_id)->update([
                    'show_in_footer' => (bool) $footerLink->is_active,
                ]);
            }

            DB::afterCommit(function () {
                CacheRevalidationService::revalidateTag('footer-pages');
            });
        });

        return redirect()->route('admin.cms.pages', ['tab' => 'footer'])
            ->with('success', "Footer link '{$footerLink->label}' status updated.");
    }

    public function destroyFooterLink(FooterLink $footerLink)
    {
        $label = $footerLink->label;
        $pageId = $footerLink->page_id;

        DB::transaction(function () use ($footerLink, $pageId) {
            // Deleting the link NEVER deletes the underlying CMS page or Category
            $footerLink->delete();
            if ($pageId) {
                Page::where('id', $pageId)->update(['show_in_footer' => false]);
            }
            DB::afterCommit(function () {
                CacheRevalidationService::revalidateTag('footer-pages');
            });
        });

        return redirect()->route('admin.cms.pages', ['tab' => 'footer'])
            ->with('success', "Footer link '{$label}' removed from footer menu (underlying page/category preserved).");
    }

    protected function validateFooterLinkRequest(Request $request, ?int $ignoreId = null): array
    {
        $rules = [
            'label' => 'required|string|max:120',
            'column' => 'required|in:collection,help_support,policies',
            'link_type' => 'required|in:cms_page,store_page,category,custom_url',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'is_highlight' => 'nullable|boolean',
        ];

        $linkType = $request->input('link_type');
        if ($linkType === 'cms_page') {
            $uniqueRule = 'unique:footer_links,page_id' . ($ignoreId ? ',' . $ignoreId : '');
            $rules['page_id'] = ['required', 'exists:pages,id', $uniqueRule];
        } elseif ($linkType === 'store_page') {
            $rules['store_route_key'] = ['required', 'in:' . implode(',', array_keys(FooterLink::STORE_PAGES))];
        } elseif ($linkType === 'category') {
            $rules['category_id'] = ['required', 'exists:categories,id'];
        } elseif ($linkType === 'custom_url') {
            $rules['custom_url'] = ['required', 'string', 'max:500', function ($attribute, $value, $fail) {
                if (FooterLink::sanitizeUrl($value) === null) {
                    $fail('Custom URL must start with / (relative path) or http:// / https://.');
                }
            }];
        }

        $validated = $request->validate($rules);

        return [
            'label' => trim($validated['label']),
            'column' => $validated['column'],
            'link_type' => $linkType,
            'page_id' => $linkType === 'cms_page' ? (int) $validated['page_id'] : null,
            'store_route_key' => $linkType === 'store_page' ? $validated['store_route_key'] : null,
            'category_id' => $linkType === 'category' ? (int) $validated['category_id'] : null,
            'custom_url' => $linkType === 'custom_url' ? FooterLink::sanitizeUrl($validated['custom_url']) : null,
            'sort_order' => max(0, (int) $request->input('sort_order', 0)),
            'is_active' => $request->boolean('is_active', true),
            'is_highlight' => $request->boolean('is_highlight', false),
        ];
    }

    public function createFaq()
    {
        $categories = [
            'sizing' => 'Sizing & Measurement',
            'shipping' => 'Shipping & Delivery',
            'returns' => 'Returns & Exchanges',
            'orders' => 'Orders & Payments',
        ];

        return view('admin.cms.faqs.create', compact('categories'));
    }

    public function storeFaq(Request $request)
    {
        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'category' => 'required|in:sizing,shipping,returns,orders',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $faq = Faq::create($validated);

        return redirect()->route('admin.cms.pages', ['tab' => 'faqs'])
            ->with('success', 'FAQ question created successfully.');
    }

    public function editFaq(Faq $faq)
    {
        $categories = [
            'sizing' => 'Sizing & Measurement',
            'shipping' => 'Shipping & Delivery',
            'returns' => 'Returns & Exchanges',
            'orders' => 'Orders & Payments',
        ];

        return view('admin.cms.faqs.edit', compact('faq', 'categories'));
    }

    public function updateFaq(Request $request, Faq $faq)
    {
        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'category' => 'required|in:sizing,shipping,returns,orders',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['sort_order'] = $validated['sort_order'] ?? $faq->sort_order;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : false;

        $faq->update($validated);

        return redirect()->route('admin.cms.pages', ['tab' => 'faqs'])
            ->with('success', 'FAQ question updated successfully.');
    }

    public function destroyFaq(Faq $faq)
    {
        $faq->delete();

        return redirect()->route('admin.cms.pages', ['tab' => 'faqs'])
            ->with('success', 'FAQ question removed.');
    }

    public function toggleFaqStatus(Faq $faq)
    {
        $faq->is_active = !$faq->is_active;
        $faq->save();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $faq->is_active,
            ]);
        }

        return back()->with('success', 'FAQ status updated.');
    }

    // =========================================================================
    // EDITORIAL STORIES & STYLING GUIDES (MAIN LISTING DASHBOARD)
    // =========================================================================

    public function blog(Request $request)
    {
        // Real database statistics counters
        $totalCount = BlogPost::count();
        $publishedCount = BlogPost::where('status', 'published')->count();
        $draftCount = BlogPost::where('status', 'draft')->count();
        $scheduledCount = BlogPost::where('status', 'scheduled')->count();
        $archivedCount = BlogPost::where('status', 'archived')->count();

        $query = BlogPost::with(['category', 'author', 'tags']);

        // Search by title, excerpt, author name, or tag name
        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('excerpt', 'like', "%{$term}%")
                  ->orWhereHas('author', fn ($aq) => $aq->where('name', 'like', "%{$term}%"))
                  ->orWhereHas('tags', fn ($tq) => $tq->where('name', 'like', "%{$term}%"));
            });
        }

        // Filter by category
        if ($request->filled('category_id') && $request->category_id !== 'all') {
            $query->where('category_id', $request->category_id);
        }

        // Filter by status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by tag
        if ($request->filled('tag_id') && $request->tag_id !== 'all') {
            $query->whereHas('tags', fn ($tq) => $tq->where('blog_tags.id', $request->tag_id));
        }

        // Sort
        $sort = $request->input('sort', 'newest');
        if ($sort === 'oldest') {
            $query->oldest('id');
        } elseif ($sort === 'most_viewed') {
            $query->orderByDesc('view_count');
        } elseif ($sort === 'title_asc') {
            $query->orderBy('title', 'asc');
        } else {
            $query->latest('id');
        }

        $posts = $query->paginate(10)->withQueryString();
        $categories = BlogCategory::withCount('posts')->orderBy('name')->get();
        $tags = BlogTag::withCount('posts')->orderBy('name')->get();

        return view('admin.cms.blog.index', compact(
            'posts',
            'categories',
            'tags',
            'totalCount',
            'publishedCount',
            'draftCount',
            'scheduledCount',
            'archivedCount'
        ));
    }

    // =========================================================================
    // DEDICATED ADD STORY PAGE (SUMMERNOTE WYSIWYG)
    // =========================================================================

    public function createBlog()
    {
        $categories = BlogCategory::where('is_active', true)->orderBy('name')->get();
        $tags = BlogTag::orderBy('name')->get();
        $authors = User::orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.cms.blog.create', compact('categories', 'tags', 'authors'));
    }

    public function storeBlog(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blog_posts,slug',
            'category_id' => 'required|exists:blog_categories,id',
            'author_id' => 'nullable|exists:users,id',
            'excerpt' => 'required|string|max:600',
            'content' => 'required|string',
            'featured_image' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published,scheduled,archived',
            'scheduled_at' => 'nullable|required_if:status,scheduled|date',
            'published_at' => 'nullable|date',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:600',
            'canonical_url' => 'nullable|url|max:255',
            'social_image' => 'nullable|string|max:500',
            'is_featured' => 'nullable|boolean',
            'allow_comments' => 'nullable|boolean',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:blog_tags,id',
        ]);

        $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['title']);
        $originalSlug = $slug;
        $count = 1;
        while (BlogPost::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-" . (++$count);
        }

        $status = $validated['status'];
        $isPublished = ($status === 'published');
        $publishedAt = null;
        $scheduledAt = null;

        if ($status === 'published') {
            $publishedAt = !empty($validated['published_at']) ? Carbon::parse($validated['published_at']) : now();
        } elseif ($status === 'scheduled') {
            $scheduledAt = Carbon::parse($validated['scheduled_at']);
        }

        // Sanitize Summernote HTML content
        $cleanContent = $this->sanitizeHtml($validated['content']);

        $post = BlogPost::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'category_id' => $validated['category_id'],
            'author_id' => $validated['author_id'] ?? auth()->id() ?? 1,
            'excerpt' => $validated['excerpt'],
            'content' => $cleanContent,
            'featured_image' => $validated['featured_image'] ?: 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=800&auto=format&fit=crop&q=80',
            'status' => $status,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
            'scheduled_at' => $scheduledAt,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'social_image' => $validated['social_image'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'allow_comments' => $request->has('allow_comments') ? $request->boolean('allow_comments') : true,
        ]);

        if ($request->has('tag_ids')) {
            $post->tags()->sync($request->input('tag_ids'));
        }

        return redirect()->route('admin.cms.blog')->with('success', "Story '{$post->title}' created successfully.");
    }

    // =========================================================================
    // DEDICATED EDIT STORY PAGE
    // =========================================================================

    public function editBlog(BlogPost $post)
    {
        $post->load(['category', 'author', 'tags']);
        $categories = BlogCategory::where('is_active', true)->orderBy('name')->get();
        $tags = BlogTag::orderBy('name')->get();
        $authors = User::orderBy('name')->get(['id', 'name', 'email']);

        $wordCount = str_word_count(strip_tags($post->content ?? $post->excerpt ?? ''));
        $readingTime = max(1, (int) ceil($wordCount / 200));

        return view('admin.cms.blog.edit', compact('post', 'categories', 'tags', 'authors', 'wordCount', 'readingTime'));
    }

    public function updateBlog(Request $request, BlogPost $post)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blog_posts,slug,' . $post->id,
            'category_id' => 'required|exists:blog_categories,id',
            'author_id' => 'nullable|exists:users,id',
            'excerpt' => 'required|string|max:600',
            'content' => 'required|string',
            'featured_image' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published,scheduled,archived',
            'scheduled_at' => 'nullable|required_if:status,scheduled|date',
            'published_at' => 'nullable|date',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:600',
            'canonical_url' => 'nullable|url|max:255',
            'social_image' => 'nullable|string|max:500',
            'is_featured' => 'nullable|boolean',
            'allow_comments' => 'nullable|boolean',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:blog_tags,id',
        ]);

        if (!empty($validated['slug'])) {
            $slug = Str::slug($validated['slug']);
        } else {
            $slug = Str::slug($validated['title']);
        }

        if ($slug !== $post->slug) {
            $originalSlug = $slug;
            $count = 1;
            while (BlogPost::where('slug', $slug)->where('id', '!=', $post->id)->exists()) {
                $slug = "{$originalSlug}-" . (++$count);
            }
            $post->slug = $slug;
        }

        $status = $validated['status'];
        $post->title = $validated['title'];
        $post->category_id = $validated['category_id'];
        if (!empty($validated['author_id'])) {
            $post->author_id = $validated['author_id'];
        }
        $post->excerpt = $validated['excerpt'];
        $post->content = $this->sanitizeHtml($validated['content']);
        if (isset($validated['featured_image'])) {
            $post->featured_image = $validated['featured_image'];
        }
        $post->status = $status;
        $post->is_featured = $request->boolean('is_featured');
        $post->allow_comments = $request->has('allow_comments') ? $request->boolean('allow_comments') : true;
        $post->meta_title = $validated['meta_title'] ?? null;
        $post->meta_description = $validated['meta_description'] ?? null;
        $post->canonical_url = $validated['canonical_url'] ?? null;
        $post->social_image = $validated['social_image'] ?? null;

        if ($status === 'published') {
            $post->is_published = true;
            $post->published_at = !empty($validated['published_at']) ? Carbon::parse($validated['published_at']) : ($post->published_at ?? now());
            $post->scheduled_at = null;
        } elseif ($status === 'scheduled') {
            $post->is_published = false;
            $post->scheduled_at = Carbon::parse($validated['scheduled_at']);
            $post->published_at = null;
        } elseif ($status === 'draft') {
            $post->is_published = false;
            $post->scheduled_at = null;
        } elseif ($status === 'archived') {
            $post->is_published = false;
        }

        $post->touch();
        $post->save();

        if ($request->has('tag_ids')) {
            $post->tags()->sync($request->input('tag_ids'));
        } else {
            $post->tags()->sync([]);
        }

        return redirect()->route('admin.cms.blog')->with('success', "Story '{$post->title}' updated successfully.");
    }

    public function statusBlog(Request $request, BlogPost $post)
    {
        $validated = $request->validate([
            'status' => 'required|in:draft,published,scheduled,archived',
        ]);

        $status = $validated['status'];
        $post->status = $status;

        if ($status === 'published') {
            $post->is_published = true;
            if (!$post->published_at) {
                $post->published_at = now();
            }
            $post->scheduled_at = null;
        } elseif ($status === 'draft') {
            $post->is_published = false;
            $post->scheduled_at = null;
        } elseif ($status === 'archived') {
            $post->is_published = false;
        }

        $post->save();

        return back()->with('success', "Story status updated to '{$status}'.");
    }

    public function toggleFeatured(BlogPost $post)
    {
        $post->is_featured = !$post->is_featured;
        $post->save();

        $state = $post->is_featured ? 'marked as featured' : 'unmarked as featured';
        return back()->with('success', "Story '{$post->title}' {$state}.");
    }

    public function duplicateBlog(BlogPost $post)
    {
        $post->load('tags');
        $newTitle = "{$post->title} (Copy)";
        $newSlug = Str::slug($newTitle);
        $originalSlug = $newSlug;
        $count = 1;
        while (BlogPost::where('slug', $newSlug)->exists()) {
            $newSlug = "{$originalSlug}-" . (++$count);
        }

        $newPost = BlogPost::create([
            'title' => $newTitle,
            'slug' => $newSlug,
            'category_id' => $post->category_id,
            'author_id' => auth()->id() ?? $post->author_id,
            'excerpt' => $post->excerpt,
            'content' => $post->content,
            'featured_image' => $post->featured_image,
            'status' => 'draft',
            'is_published' => false,
            'published_at' => null,
            'scheduled_at' => null,
            'is_featured' => false,
            'allow_comments' => $post->allow_comments,
            'meta_title' => $post->meta_title,
            'meta_description' => $post->meta_description,
            'canonical_url' => $post->canonical_url,
            'social_image' => $post->social_image,
            'view_count' => 0,
        ]);

        $newPost->tags()->sync($post->tags->pluck('id')->toArray());

        return redirect()->route('admin.cms.blog')->with('success', "Story duplicated as draft: '{$newTitle}'.");
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:publish,draft,archive,delete,assign_category,assign_tags',
            'ids' => 'required|array',
            'ids.*' => 'exists:blog_posts,id',
            'bulk_category_id' => 'nullable|exists:blog_categories,id',
            'bulk_tag_ids' => 'nullable|array',
            'bulk_tag_ids.*' => 'exists:blog_tags,id',
        ]);

        $ids = $validated['ids'];
        $action = $validated['action'];
        $count = count($ids);

        if ($action === 'publish') {
            BlogPost::whereIn('id', $ids)->update([
                'status' => 'published',
                'is_published' => true,
                'published_at' => now(),
                'scheduled_at' => null,
            ]);
            $msg = "Successfully published {$count} story(s).";
        } elseif ($action === 'draft') {
            BlogPost::whereIn('id', $ids)->update([
                'status' => 'draft',
                'is_published' => false,
                'scheduled_at' => null,
            ]);
            $msg = "Successfully set {$count} story(s) to draft.";
        } elseif ($action === 'archive') {
            BlogPost::whereIn('id', $ids)->update([
                'status' => 'archived',
                'is_published' => false,
            ]);
            $msg = "Successfully archived {$count} story(s).";
        } elseif ($action === 'delete') {
            foreach (BlogPost::whereIn('id', $ids)->get() as $post) {
                $post->tags()->detach();
                $post->delete();
            }
            $msg = "Successfully deleted {$count} story(s).";
        } elseif ($action === 'assign_category' && !empty($validated['bulk_category_id'])) {
            BlogPost::whereIn('id', $ids)->update(['category_id' => $validated['bulk_category_id']]);
            $msg = "Successfully assigned category to {$count} story(s).";
        } elseif ($action === 'assign_tags' && !empty($validated['bulk_tag_ids'])) {
            foreach (BlogPost::whereIn('id', $ids)->get() as $post) {
                $post->tags()->syncWithoutDetaching($validated['bulk_tag_ids']);
            }
            $msg = "Successfully assigned tags to {$count} story(s).";
        } else {
            $msg = "Bulk operation processed.";
        }

        return redirect()->route('admin.cms.blog')->with('success', $msg);
    }

    public function destroyBlog(BlogPost $post)
    {
        $title = $post->title;
        $post->tags()->detach();
        $post->delete();

        return redirect()->route('admin.cms.blog')->with('success', "Story '{$title}' removed.");
    }

    public function previewBlog(BlogPost $post)
    {
        $post->load(['category', 'author', 'tags']);

        $wordCount = str_word_count(strip_tags($post->content ?? $post->excerpt ?? ''));
        $readingTime = max(1, (int) ceil($wordCount / 200));

        // Curated active products preview
        $products = Product::with(['images', 'brand'])->where('is_active', true)->take(3)->get();

        return view('admin.cms.blog.preview', compact('post', 'readingTime', 'wordCount', 'products'));
    }

    // =========================================================================
    // EDITORIAL MEDIA LIBRARY & IMAGE UPLOADER ENDPOINTS
    // =========================================================================

    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            
            // Ensure directory exists
            if (!Storage::disk('public')->exists('blog')) {
                Storage::disk('public')->makeDirectory('blog');
            }

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $cleanName = Str::slug($originalName);
            $extension = $file->getClientOriginalExtension();
            $filename = time() . '_' . ($cleanName ? substr($cleanName, 0, 30) : Str::random(8)) . '.' . $extension;

            $path = $file->storeAs('blog', $filename, 'public');
            $url = asset('storage/' . $path);

            return response()->json([
                'success' => true,
                'url' => $url,
                'filename' => $filename,
                'original_name' => $file->getClientOriginalName(),
                'size' => $this->formatBytes($file->getSize()),
                'path' => $path,
            ]);
        }

        return response()->json(['success' => false, 'message' => 'No image uploaded.'], 400);
    }

    public function mediaLibrary(Request $request)
    {
        $search = strtolower(trim($request->query('search', '')));

        if (!Storage::disk('public')->exists('blog')) {
            Storage::disk('public')->makeDirectory('blog');
        }

        $files = Storage::disk('public')->files('blog');
        if (Storage::disk('public')->exists('media')) {
            $files = array_merge($files, Storage::disk('public')->files('media'));
        }

        $items = [];
        foreach ($files as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                continue;
            }

            $basename = basename($file);
            if ($search && !str_contains(strtolower($basename), $search)) {
                continue;
            }

            $sizeBytes = Storage::disk('public')->size($file);
            $lastModified = Storage::disk('public')->lastModified($file);

            $items[] = [
                'url' => asset('storage/' . $file),
                'filename' => $basename,
                'path' => $file,
                'size' => $this->formatBytes($sizeBytes),
                'bytes' => $sizeBytes,
                'extension' => $ext,
                'updated_at' => date('M d, Y h:i A', $lastModified),
                'timestamp' => $lastModified,
                'source' => 'upload',
            ];
        }

        // Sort uploads newest first
        usort($items, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        // Curated Editorial styling and magazine assets
        $curated = [
            [
                'url' => 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'men-tailored-suit-editorial.jpg',
                'size' => '840 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'casual-layering-denim-street.jpg',
                'size' => '910 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'french-linen-summer-palette.jpg',
                'size' => '760 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'cashmere-wool-care-flatlay.jpg',
                'size' => '1.1 MB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1544441893-675973e31985?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'modern-tailoring-hanger-rack.jpg',
                'size' => '650 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'capsule-wardrobe-minimalist.jpg',
                'size' => '820 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'runway-fashion-yellow-coat.jpg',
                'size' => '950 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'organic-cotton-tshirt-rack.jpg',
                'size' => '780 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1445205170230-053b83016050?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'autumn-winter-coats-collection.jpg',
                'size' => '980 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1469334031218-e382a71b716b?w=1200&auto=format&fit=crop&q=80',
                'filename' => 'spring-editorial-model-outdoors.jpg',
                'size' => '890 KB',
                'updated_at' => 'Curated Editorial',
                'source' => 'editorial',
            ],
        ];

        if ($search) {
            $curated = array_values(array_filter($curated, fn($c) => str_contains(strtolower($c['filename']), $search)));
        }

        return response()->json([
            'success' => true,
            'uploads' => $items,
            'curated' => $curated,
            'all' => array_merge($items, $curated),
        ]);
    }

    public function deleteMedia(Request $request)
    {
        $path = $request->input('path');
        if ($path && (str_starts_with($path, 'blog/') || str_starts_with($path, 'media/'))) {
            if (!str_contains($path, '..') && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
                return response()->json(['success' => true, 'message' => 'Media removed successfully.']);
            }
        }
        return response()->json(['success' => false, 'message' => 'File not found or cannot be deleted.'], 404);
    }

    private function formatBytes($bytes, $precision = 1)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    // =========================================================================
    // CATEGORY MANAGEMENT
    // =========================================================================

    public function categories(Request $request)
    {
        $query = BlogCategory::with(['parent'])->withCount('posts');

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%");
        }

        $categories = $query->orderBy('name')->paginate(12)->withQueryString();
        $parentCategories = BlogCategory::whereNull('parent_id')->orderBy('name')->get();

        $editCategory = null;
        if ($request->filled('edit')) {
            $editCategory = BlogCategory::find($request->edit);
        }

        return view('admin.cms.blog.categories', compact('categories', 'parentCategories', 'editCategory'));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100|unique:blog_categories,slug',
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|url|max:500',
            'parent_id' => 'nullable|exists:blog_categories,id',
            'is_active' => 'nullable|boolean',
        ]);

        $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);
        $originalSlug = $slug;
        $count = 1;
        while (BlogCategory::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-" . (++$count);
        }

        $cat = BlogCategory::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'image' => $validated['image'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->route('admin.cms.blog.categories')->with('success', "Category '{$cat->name}' created.");
    }

    public function updateCategory(Request $request, BlogCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100|unique:blog_categories,slug,' . $category->id,
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|url|max:500',
            'parent_id' => 'nullable|exists:blog_categories,id|not_in:' . $category->id,
            'is_active' => 'nullable|boolean',
        ]);

        $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);

        $category->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'image' => $validated['image'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->route('admin.cms.blog.categories')->with('success', "Category '{$category->name}' updated.");
    }

    public function destroyCategory(BlogCategory $category)
    {
        $postCount = $category->posts()->count();
        if ($postCount > 0) {
            return back()->with('error', "Cannot delete category '{$category->name}' because it has {$postCount} assigned story(s). Please reassign or delete the stories first.");
        }

        // Unlink children
        $category->children()->update(['parent_id' => null]);
        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.cms.blog.categories')->with('success', "Category '{$name}' deleted.");
    }

    // =========================================================================
    // TAG MANAGEMENT
    // =========================================================================

    public function tags(Request $request)
    {
        $query = BlogTag::withCount('posts');

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%");
        }

        $tags = $query->orderBy('name')->paginate(15)->withQueryString();

        $editTag = null;
        if ($request->filled('edit')) {
            $editTag = BlogTag::find($request->edit);
        }

        return view('admin.cms.blog.tags', compact('tags', 'editTag'));
    }

    public function storeTag(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100|unique:blog_tags,slug',
            'description' => 'nullable|string|max:500',
        ]);

        $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);
        $originalSlug = $slug;
        $count = 1;
        while (BlogTag::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-" . (++$count);
        }

        $tag = BlogTag::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('admin.cms.blog.tags')->with('success', "Tag '{$tag->name}' created.");
    }

    public function updateTag(Request $request, BlogTag $tag)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100|unique:blog_tags,slug,' . $tag->id,
            'description' => 'nullable|string|max:500',
        ]);

        $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);

        $tag->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('admin.cms.blog.tags')->with('success', "Tag '{$tag->name}' updated.");
    }

    public function destroyTag(BlogTag $tag)
    {
        $name = $tag->name;
        $tag->posts()->detach();
        $tag->delete();

        return redirect()->route('admin.cms.blog.tags')->with('success', "Tag '{$name}' deleted.");
    }

    // =========================================================================
    // HTML SANITIZATION HELPER
    // =========================================================================

    private function sanitizeHtml(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        // Remove script tags and their content
        $html = preg_replace('#<script(.*?)>(.*?)</script>#is', '', $html);

        // Remove style tags and their content
        $html = preg_replace('#<style(.*?)>(.*?)</style>#is', '', $html);

        // Remove inline event handlers (onload, onerror, onclick, onmouseover, etc.)
        $html = preg_replace('/\s*on[a-zA-Z]+\s*=\s*(["\']).*?\1/i', '', $html);

        // Remove javascript: pseudo-protocols
        $html = preg_replace('/href\s*=\s*(["\'])javascript:.*?\1/i', 'href="#"', $html);
        $html = preg_replace('/src\s*=\s*(["\'])javascript:.*?\1/i', '', $html);

        return $html;
    }
}
