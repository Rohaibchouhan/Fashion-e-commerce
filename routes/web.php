<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailLogController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShippingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web & Admin Dashboard Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

// Interactive API Documentation (Swagger UI)
Route::get('/api/documentation', function () {
    return view('swagger');
})->name('api.documentation');

// Password Reset Redirect to Next.js Frontend
Route::get('/reset-password/{token}', function (Illuminate\Http\Request $request, string $token) {
    $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
    return redirect("{$frontendUrl}/auth/reset-password?token={$token}&email=" . urlencode((string) $request->query('email')));
})->name('password.reset');

// Admin Authentication (Public)
Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.submit')->middleware('throttle:auth.login');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

});

// Protected Admin Portal (Requires Auth + Active User + Admin Staff Role)
Route::prefix('admin')->middleware(['auth', 'active.user', 'admin.staff'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'));

    // Admin Notifications & Push Tokens
    Route::prefix('notifications')->group(function () {
        Route::get('/', [AdminNotificationController::class, 'index'])->name('admin.notifications.index');
        Route::get('/unread-count', [AdminNotificationController::class, 'unreadCount'])->name('admin.notifications.unread_count');
        Route::post('/{id}/read', [AdminNotificationController::class, 'markAsRead'])->name('admin.notifications.read');
        Route::post('/read-all', [AdminNotificationController::class, 'markAllRead'])->name('admin.notifications.read_all');
        Route::post('/push-tokens', [AdminNotificationController::class, 'registerPushToken'])->name('admin.notifications.push_tokens.store');
        Route::delete('/push-tokens', [AdminNotificationController::class, 'removePushToken'])->name('admin.notifications.push_tokens.destroy');
    });

    // Activity Audit Logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity_logs')->middleware('permission:logs.view');

    // Reports & Sales Analytics
    Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports')->middleware('permission:payments.view');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export')->middleware('permission:payments.view');

    // Products Catalog
    Route::get('/products', [ProductController::class, 'index'])->name('admin.products')->middleware('permission:products.view');
    Route::get('/products/create', [ProductController::class, 'create'])->name('admin.products.create')->middleware('permission:products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('admin.products.store')->middleware('permission:products.create');
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('admin.products.show')->middleware('permission:products.view');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('admin.products.edit')->middleware('permission:products.edit');
    Route::post('/products/{product}', [ProductController::class, 'update'])->name('admin.products.update')->middleware('permission:products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('permission:products.edit');
    Route::post('/products/{product}/toggle', [ProductController::class, 'toggleStatus'])->name('admin.products.toggle')->middleware('permission:products.edit');
    Route::match(['post', 'delete'], '/products/{product}/delete', [ProductController::class, 'destroy'])->name('admin.products.destroy')->middleware('permission:products.delete');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('permission:products.delete');
    Route::match(['post', 'delete'], '/products/{product}/images/{image}/delete', [ProductController::class, 'deleteImage'])->name('admin.products.images.delete')->middleware('permission:products.edit');
    Route::post('/products/{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])->name('admin.products.images.primary')->middleware('permission:products.edit');
    Route::post('/products/{product}/images/reorder', [ProductController::class, 'reorderImages'])->name('admin.products.images.reorder')->middleware('permission:products.edit');

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories')->middleware('permission:products.view');
    Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store')->middleware('permission:products.create');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('admin.categories.edit')->middleware('permission:products.edit');
    Route::match(['put', 'patch', 'post'], '/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update')->middleware('permission:products.edit');
    Route::post('/categories/toggle-global-slider', [CategoryController::class, 'toggleGlobalSlider'])->name('admin.categories.toggle_global_slider')->middleware('permission:products.edit');
    Route::post('/categories/{category}/toggle-slider', [CategoryController::class, 'toggleSlider'])->name('admin.categories.toggle_slider')->middleware('permission:products.edit');
    Route::match(['post', 'delete'], '/categories/{category}/delete', [CategoryController::class, 'destroy'])->name('admin.categories.destroy')->middleware('permission:products.delete');

    // Brands
    Route::get('/brands', [BrandController::class, 'index'])->name('admin.brands')->middleware('permission:products.view');
    Route::post('/brands', [BrandController::class, 'store'])->name('admin.brands.store')->middleware('permission:products.create');
    Route::get('/brands/{brand}/edit', [BrandController::class, 'edit'])->name('admin.brands.edit')->middleware('permission:products.edit');
    Route::match(['put', 'patch', 'post'], '/brands/{brand}', [BrandController::class, 'update'])->name('admin.brands.update')->middleware('permission:products.edit');
    Route::match(['post', 'delete'], '/brands/{brand}/delete', [BrandController::class, 'destroy'])->name('admin.brands.destroy')->middleware('permission:products.delete');

    // Inventory & Stock Adjustments
    Route::get('/inventory', [InventoryController::class, 'index'])->name('admin.inventory')->middleware('permission:inventory.view');
    Route::post('/inventory/{variantId}/adjust', [InventoryController::class, 'adjust'])->name('admin.inventory.adjust')->middleware('permission:inventory.adjust');
    Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('admin.inventory.movements')->middleware('permission:inventory.view');

    // Orders & Tracking
    Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders')->middleware('permission:orders.view');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('admin.orders.show')->middleware('permission:orders.view');
    Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('admin.orders.status')->middleware('permission:orders.update_status');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('admin.orders.cancel')->middleware('permission:orders.cancel');

    // Payments & Transactions
    Route::get('/payments', [PaymentController::class, 'index'])->name('admin.payments')->middleware('permission:payments.view');
    Route::get('/payments/providers', [PaymentController::class, 'providers'])->name('admin.payments.providers')->middleware('permission:payments.view');
    Route::post('/payments/environment', [PaymentController::class, 'switchEnvironment'])->name('admin.payments.environment')->middleware('permission:settings.manage');
    Route::post('/payments/providers/{code}', [PaymentController::class, 'updateProvider'])->name('admin.payments.providers.update')->middleware('permission:settings.manage');
    Route::post('/payments/providers/{code}/verify', [PaymentController::class, 'verifyProvider'])->name('admin.payments.providers.verify')->middleware('permission:settings.manage');
    Route::post('/payments/test-mode/toggle', [PaymentController::class, 'toggleTestMode'])->name('admin.payments.test_mode.toggle')->middleware('permission:settings.manage');
    Route::post('/payments/test-simulate', [PaymentController::class, 'simulateTestPayment'])->name('admin.payments.simulate')->middleware('permission:settings.manage');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('admin.payments.show')->middleware('permission:payments.view');
    Route::get('/payments/bank-proofs/{proof}/file', [PaymentController::class, 'showBankProof'])->name('admin.payments.bank_proof.file')->middleware('permission:payments.view');
    Route::post('/payments/{payment}/bank-verify', [PaymentController::class, 'verifyBankTransfer'])->name('admin.payments.bank_verify')->middleware('permission:payments.manage');
    Route::post('/payments/{payment}/cod-collection', [PaymentController::class, 'recordCodCollection'])->name('admin.payments.cod_collection')->middleware('permission:payments.manage');
    Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('admin.payments.refund')->middleware('permission:payments.manage');

    // Shipping & Delivery Methods
    Route::get('/shipping', [ShippingController::class, 'index'])->name('admin.shipping')->middleware('permission:shipping.manage');
    Route::post('/shipping/zones', [ShippingController::class, 'storeZone'])->name('admin.shipping.zone.store')->middleware('permission:shipping.manage');
    Route::match(['post', 'put', 'patch'], '/shipping/zones/{zone}', [ShippingController::class, 'updateZone'])->name('admin.shipping.zone.update')->middleware('permission:shipping.manage');
    Route::match(['post', 'delete'], '/shipping/zones/{zone}/delete', [ShippingController::class, 'destroyZone'])->name('admin.shipping.zone.destroy')->middleware('permission:shipping.manage');
    Route::post('/shipping/methods', [ShippingController::class, 'storeMethod'])->name('admin.shipping.method.store')->middleware('permission:shipping.manage');
    Route::post('/shipping/methods/{method}', [ShippingController::class, 'updateMethod'])->name('admin.shipping.method.update')->middleware('permission:shipping.manage');
    Route::match(['post', 'delete'], '/shipping/methods/{method}/delete', [ShippingController::class, 'destroyMethod'])->name('admin.shipping.method.destroy')->middleware('permission:shipping.manage');

    // Returns & Inspection
    Route::get('/returns', [ReturnController::class, 'index'])->name('admin.returns')->middleware('permission:returns.view');
    Route::get('/returns/images/{imageId}', [ReturnController::class, 'showImage'])->whereNumber('imageId')->name('admin.returns.images.show')->middleware('permission:returns.view');
    Route::get('/returns/{return}', [ReturnController::class, 'show'])->name('admin.returns.show')->middleware('permission:returns.view');
    Route::post('/returns/{return}/approve', [ReturnController::class, 'approve'])->name('admin.returns.approve')->middleware('permission:returns.approve');
    Route::post('/returns/{return}/reject', [ReturnController::class, 'reject'])->name('admin.returns.reject')->middleware('permission:returns.approve');
    Route::post('/returns/{return}/inspect', [ReturnController::class, 'inspect'])->name('admin.returns.inspect')->middleware('permission:returns.inspect');
    Route::post('/returns/{return}/refund', [ReturnController::class, 'refund'])->name('admin.returns.refund')->middleware(['permission:returns.approve', 'permission:refunds.process']);

    // Refunds
    Route::get('/refunds', [RefundController::class, 'index'])->name('admin.refunds')->middleware('permission:payments.view');
    Route::post('/refunds/{refund}/retry', [RefundController::class, 'retry'])->name('admin.refunds.retry')->middleware('permission:refunds.retry');
    Route::post('/refunds/{refund}/complete-manual', [RefundController::class, 'completeManual'])->name('admin.refunds.complete_manual')->middleware('permission:refunds.process');
    Route::post('/refunds/{refund}/reject-manual', [RefundController::class, 'rejectManual'])->name('admin.refunds.reject_manual')->middleware('permission:refunds.process');

    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])->name('admin.customers')->middleware('permission:customers.view');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('admin.customers.show')->middleware('permission:customers.view');
    Route::post('/customers/{customer}/toggle', [CustomerController::class, 'toggleStatus'])->name('admin.customers.toggle')->middleware('permission:customers.manage');
    Route::match(['post', 'delete'], '/customers/{customer}/delete', [CustomerController::class, 'destroy'])->name('admin.customers.destroy')->middleware('permission:customers.manage');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:customers.manage');

    // Contact Inquiries
    Route::get('/contacts', [ContactController::class, 'index'])->name('admin.contacts')->middleware('permission:customers.view');
    Route::get('/contacts/{contact}', [ContactController::class, 'show'])->name('admin.contacts.show')->middleware('permission:customers.view');
    Route::post('/contacts/{contact}/status', [ContactController::class, 'updateStatus'])->name('admin.contacts.status')->middleware('permission:customers.manage');
    Route::post('/contacts/{contact}/reply', [ContactController::class, 'reply'])->name('admin.contacts.reply')->middleware('permission:customers.manage');

    // Newsletter Subscribers
    Route::get('/newsletter', [NewsletterController::class, 'index'])->name('admin.newsletter')->middleware('permission:customers.view');
    Route::post('/newsletter/{subscriber}/status', [NewsletterController::class, 'updateStatus'])->name('admin.newsletter.status')->middleware('permission:customers.manage');

    // Coupons
    Route::get('/coupons', [CouponController::class, 'index'])->name('admin.coupons')->middleware('permission:coupons.manage');
    Route::post('/coupons', [CouponController::class, 'store'])->name('admin.coupons.store')->middleware('permission:coupons.manage');
    Route::get('/coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('admin.coupons.edit')->middleware('permission:coupons.manage');
    Route::match(['put', 'patch', 'post'], '/coupons/{coupon}', [CouponController::class, 'update'])->name('admin.coupons.update')->middleware('permission:coupons.manage');
    Route::post('/coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('admin.coupons.toggle')->middleware('permission:coupons.manage');
    Route::match(['post', 'delete'], '/coupons/{coupon}/delete', [CouponController::class, 'destroy'])->name('admin.coupons.destroy')->middleware('permission:coupons.manage');

    // Reviews Moderation (Guarded by reviews.moderate permission)
    Route::middleware('permission:reviews.moderate')->group(function () {
        Route::get('/reviews', [ReviewController::class, 'index'])->name('admin.reviews');
        Route::get('/reviews/{review}', [ReviewController::class, 'show'])->name('admin.reviews.show');
        Route::post('/reviews/{review}/approve', [ReviewController::class, 'approve'])->name('admin.reviews.approve');
        Route::post('/reviews/{review}/reject', [ReviewController::class, 'reject'])->name('admin.reviews.reject');
        Route::post('/reviews/{review}/hide', [ReviewController::class, 'hide'])->name('admin.reviews.hide');
        Route::post('/reviews/{review}/restore', [ReviewController::class, 'restore'])->name('admin.reviews.restore');
        Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply'])->name('admin.reviews.reply');
        Route::match(['post', 'delete'], '/reviews/{review}/delete', [ReviewController::class, 'destroy'])->name('admin.reviews.destroy');
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
    });

    // CMS & Store Content (Guarded by cms.manage permission)
    Route::middleware('permission:cms.manage')->group(function () {
        Route::get('/cms/banners', [CmsController::class, 'banners'])->name('admin.cms.banners');
        Route::post('/cms/banners', [CmsController::class, 'storeBanner'])->name('admin.cms.banners.store');
        Route::get('/cms/banners/{banner}/edit', [CmsController::class, 'editBanner'])->name('admin.cms.banners.edit');
        Route::match(['put', 'patch', 'post'], '/cms/banners/{banner}', [CmsController::class, 'updateBanner'])->name('admin.cms.banners.update');
        Route::post('/cms/banners/{banner}/toggle', [CmsController::class, 'toggleBanner'])->name('admin.cms.banners.toggle');
        Route::match(['post', 'delete'], '/cms/banners/{banner}/delete', [CmsController::class, 'destroyBanner'])->name('admin.cms.banners.destroy');

        // Homepage Sections Management
        Route::post('/cms/homepage-sections', [CmsController::class, 'storeHomepageSection'])->name('admin.cms.sections.store');
        Route::match(['put', 'patch', 'post'], '/cms/homepage-sections/{section}', [CmsController::class, 'updateHomepageSection'])->name('admin.cms.sections.update');
        Route::post('/cms/homepage-sections/{section}/toggle', [CmsController::class, 'toggleHomepageSection'])->name('admin.cms.sections.toggle');
        Route::match(['post', 'delete'], '/cms/homepage-sections/{section}/delete', [CmsController::class, 'destroyHomepageSection'])->name('admin.cms.sections.destroy');

        // Trust Badges Management
        Route::post('/cms/trust-badges', [CmsController::class, 'storeTrustBadge'])->name('admin.cms.badges.store');
        Route::match(['put', 'patch', 'post'], '/cms/trust-badges/{badge}', [CmsController::class, 'updateTrustBadge'])->name('admin.cms.badges.update');
        Route::post('/cms/trust-badges/{badge}/toggle', [CmsController::class, 'toggleTrustBadge'])->name('admin.cms.badges.toggle');
        Route::match(['post', 'delete'], '/cms/trust-badges/{badge}/delete', [CmsController::class, 'destroyTrustBadge'])->name('admin.cms.badges.destroy');
        // CMS Static Pages Management
        Route::get('/cms/pages', [CmsController::class, 'pages'])->name('admin.cms.pages');
        Route::get('/cms/pages/create', [CmsController::class, 'createPage'])->name('admin.cms.pages.create');
        Route::post('/cms/pages', [CmsController::class, 'storePage'])->name('admin.cms.pages.store');
        Route::get('/cms/pages/{page}/edit', [CmsController::class, 'editPage'])->name('admin.cms.pages.edit');
        Route::match(['post', 'put'], '/cms/pages/{page}/update', [CmsController::class, 'updatePage'])->name('admin.cms.pages.update');
        Route::put('/cms/pages/{page}', [CmsController::class, 'updatePage']);
        Route::get('/cms/pages/{page}/preview', [CmsController::class, 'previewPage'])->name('admin.cms.pages.preview');
        Route::post('/cms/pages/bulk', [CmsController::class, 'bulkPageAction'])->name('admin.cms.pages.bulk');
        Route::match(['post', 'delete'], '/cms/pages/{page}/delete', [CmsController::class, 'destroyPage'])->name('admin.cms.pages.destroy');
        Route::delete('/cms/pages/{page}', [CmsController::class, 'destroyPage']);

        // CMS Footer Menu Navigation Links
        Route::get('/cms/footer-links/create', [CmsController::class, 'createFooterLink'])->name('admin.cms.footer_links.create');
        Route::post('/cms/footer-links', [CmsController::class, 'storeFooterLink'])->name('admin.cms.footer_links.store');
        Route::get('/cms/footer-links/{footerLink}/edit', [CmsController::class, 'editFooterLink'])->name('admin.cms.footer_links.edit');
        Route::match(['post', 'put'], '/cms/footer-links/{footerLink}/update', [CmsController::class, 'updateFooterLink'])->name('admin.cms.footer_links.update');
        Route::put('/cms/footer-links/{footerLink}', [CmsController::class, 'updateFooterLink']);
        Route::post('/cms/footer-links/{footerLink}/toggle', [CmsController::class, 'toggleFooterLinkStatus'])->name('admin.cms.footer_links.toggle');
        Route::match(['post', 'delete'], '/cms/footer-links/{footerLink}/delete', [CmsController::class, 'destroyFooterLink'])->name('admin.cms.footer_links.destroy');
        Route::delete('/cms/footer-links/{footerLink}', [CmsController::class, 'destroyFooterLink']);

        // CMS FAQs Management
        Route::get('/cms/faqs/create', [CmsController::class, 'createFaq'])->name('admin.cms.faqs.create');
        Route::post('/cms/faqs', [CmsController::class, 'storeFaq'])->name('admin.cms.faqs.store');
        Route::get('/cms/faqs/{faq}/edit', [CmsController::class, 'editFaq'])->name('admin.cms.faqs.edit');
        Route::match(['post', 'put'], '/cms/faqs/{faq}/update', [CmsController::class, 'updateFaq'])->name('admin.cms.faqs.update');
        Route::put('/cms/faqs/{faq}', [CmsController::class, 'updateFaq']);
        Route::post('/cms/faqs/{faq}/status', [CmsController::class, 'toggleFaqStatus'])->name('admin.cms.faqs.status');
        Route::match(['post', 'delete'], '/cms/faqs/{faq}/delete', [CmsController::class, 'destroyFaq'])->name('admin.cms.faqs.destroy');
        Route::delete('/cms/faqs/{faq}', [CmsController::class, 'destroyFaq']);

        // Editorial Stories & Styling Guides (Full CMS Module)
        Route::get('/cms/blog', [CmsController::class, 'blog'])->name('admin.cms.blog');
        Route::get('/cms/blog/create', [CmsController::class, 'createBlog'])->name('admin.cms.blog.create');
        Route::post('/cms/blog', [CmsController::class, 'storeBlog'])->name('admin.cms.blog.store');
        Route::get('/cms/blog/{post}/edit', [CmsController::class, 'editBlog'])->name('admin.cms.blog.edit');
        Route::match(['post', 'put'], '/cms/blog/{post}/update', [CmsController::class, 'updateBlog'])->name('admin.cms.blog.update');
        Route::put('/cms/blog/{post}', [CmsController::class, 'updateBlog']);
        Route::get('/cms/blog/{post}/preview', [CmsController::class, 'previewBlog'])->name('admin.cms.blog.preview');
        Route::post('/cms/blog/{post}/duplicate', [CmsController::class, 'duplicateBlog'])->name('admin.cms.blog.duplicate');
        Route::post('/cms/blog/{post}/featured', [CmsController::class, 'toggleFeatured'])->name('admin.cms.blog.featured');
        Route::post('/cms/blog/{post}/status', [CmsController::class, 'statusBlog'])->name('admin.cms.blog.status');
        Route::post('/cms/blog/bulk', [CmsController::class, 'bulkAction'])->name('admin.cms.blog.bulk');
        Route::match(['post', 'delete'], '/cms/blog/{post}/delete', [CmsController::class, 'destroyBlog'])->name('admin.cms.blog.destroy');
        Route::delete('/cms/blog/{post}', [CmsController::class, 'destroyBlog']);
        Route::post('/cms/blog/upload-image', [CmsController::class, 'uploadImage'])->name('admin.cms.blog.upload_image');
        Route::get('/cms/blog/media-library', [CmsController::class, 'mediaLibrary'])->name('admin.cms.blog.media_library');
        Route::post('/cms/blog/media-library/delete', [CmsController::class, 'deleteMedia'])->name('admin.cms.blog.media_library.delete');

        // Category Management (Dedicated Page)
        Route::get('/cms/blog/categories', [CmsController::class, 'categories'])->name('admin.cms.blog.categories');
        Route::post('/cms/blog/categories', [CmsController::class, 'storeCategory'])->name('admin.cms.blog.categories.store');
        Route::match(['post', 'put'], '/cms/blog/categories/{category}/update', [CmsController::class, 'updateCategory'])->name('admin.cms.blog.categories.update');
        Route::match(['post', 'delete'], '/cms/blog/categories/{category}/delete', [CmsController::class, 'destroyCategory'])->name('admin.cms.blog.categories.destroy');

        // Tag Management (Dedicated Page)
        Route::get('/cms/blog/tags', [CmsController::class, 'tags'])->name('admin.cms.blog.tags');
        Route::post('/cms/blog/tags', [CmsController::class, 'storeTag'])->name('admin.cms.blog.tags.store');
        Route::match(['post', 'put'], '/cms/blog/tags/{tag}/update', [CmsController::class, 'updateTag'])->name('admin.cms.blog.tags.update');
        Route::match(['post', 'delete'], '/cms/blog/tags/{tag}/delete', [CmsController::class, 'destroyTag'])->name('admin.cms.blog.tags.destroy');
    });

    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('admin.settings')->middleware('permission:settings.manage');
    Route::post('/settings', [SettingController::class, 'update'])->name('admin.settings.update')->middleware('permission:settings.manage');

    // Admin Users & Roles (Requires admin_users.manage permission)
    Route::middleware('permission:admin_users.manage')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('admin.users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('admin.users.show');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('admin.users.edit');
        Route::post('/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
        Route::put('/users/{user}', [AdminUserController::class, 'update']);
        Route::post('/users/{user}/toggle', [AdminUserController::class, 'toggleStatus'])->name('admin.users.toggle');
        Route::match(['post', 'delete'], '/users/{user}/delete', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);

        // Roles & Permissions CRUD
        Route::get('/roles', [RoleController::class, 'index'])->name('admin.roles');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('admin.roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('admin.roles.store');
        Route::get('/roles/{role}', [RoleController::class, 'show'])->name('admin.roles.show');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('admin.roles.edit');
        Route::post('/roles/{role}', [RoleController::class, 'update'])->name('admin.roles.update');
        Route::put('/roles/{role}', [RoleController::class, 'update']);
        Route::match(['post', 'delete'], '/roles/{role}/delete', [RoleController::class, 'destroy'])->name('admin.roles.destroy');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy']);
    });

    // Email Delivery Audit Logs
    Route::get('/email-logs', [EmailLogController::class, 'index'])->name('admin.email_logs')->middleware('permission:logs.view');
});
