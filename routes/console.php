<?php

use App\Models\Inventory;
use App\Services\InventoryService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ecommerce:release-expired-reservations', function (InventoryService $inventoryService) {
    $this->info('Releasing expired stock reservations...');
    $count = $inventoryService->releaseExpiredReservations();
    $this->info("Successfully released {$count} expired reservation(s).");
})->purpose('Release stock reservations that have exceeded the 30-minute hold window');

Artisan::command('ecommerce:cancel-expired-orders', function (InventoryService $inventoryService) {
    $this->info('Scanning for unpaid pending orders older than 60 minutes...');
    $count = $inventoryService->cancelExpiredOrders(60);
    $this->info("Successfully cancelled {$count} expired pending order(s) and restored reserved inventory.");
})->purpose('Cancel unpaid pending orders past the 60-minute reservation window and release their reserved inventory');

Artisan::command('ecommerce:check-low-stock', function () {
    $this->info('Scanning inventory for low-stock warnings...');
    $lowStockItems = Inventory::whereColumn('quantity', '<=', 'low_stock_threshold')
        ->with(['product', 'variant'])
        ->get();

    if ($lowStockItems->isEmpty()) {
        $this->info('All inventory levels are within normal operating parameters.');
        return;
    }

    $this->warn("Found {$lowStockItems->count()} low-stock item(s):");
    foreach ($lowStockItems as $inv) {
        $pName = $inv->product->name ?? 'Unknown';
        $vSku = $inv->variant->sku ?? 'No-SKU';
        $this->line("- [{$vSku}] {$pName}: {$inv->quantity} left (Threshold: {$inv->low_stock_threshold})");
        Log::warning("Low stock alert: [{$vSku}] {$pName} quantity={$inv->quantity}, threshold={$inv->low_stock_threshold}");
    }
})->purpose('Audit inventory levels against defined thresholds and trigger alert logs');

Artisan::command('blog:publish-scheduled', function () {
    $now = now();
    $posts = \App\Models\BlogPost::where('status', 'scheduled')
        ->where('scheduled_at', '<=', $now)
        ->get();

    if ($posts->isEmpty()) {
        $this->info('No scheduled blog stories due for publication.');
        return;
    }

    $count = 0;
    foreach ($posts as $post) {
        $post->update([
            'status' => 'published',
            'is_published' => true,
            'published_at' => $post->scheduled_at ?? $now,
        ]);
        $count++;
        $this->info("Published scheduled story: [{$post->id}] {$post->title}");
    }
    $this->info("Successfully published {$count} scheduled story(s).");
})->purpose('Publish scheduled blog posts whose scheduled date/time has passed');

Artisan::command('ecommerce:reconcile-refunds', function (\App\Services\Payments\PaymentRefundService $refundService) {
    $now = now();
    $attempts = \App\Models\RefundAttempt::where(function ($q) use ($now) {
        $q->where(function ($q2) use ($now) {
            $q2->where('status', 'dispatched')
                ->where(function ($q3) use ($now) {
                    $q3->whereNull('dispatch_lease_until')->orWhere('dispatch_lease_until', '<', $now);
                });
        })->orWhere('status', 'unknown');
    })
        ->where(function ($q) use ($now) {
            $q->whereNull('reconciliation_lease_until')->orWhere('reconciliation_lease_until', '<', $now);
        })
        ->orderBy('id')
        ->limit(50)
        ->get();

    $reconciled = 0;
    foreach ($attempts as $attempt) {
        $res = $refundService->reconcileAttempt($attempt);
        if (!empty($res['claimed'])) {
            $reconciled++;
        }
    }

    $this->info("Processed {$reconciled} refund attempt reconciliation(s).");
})->purpose('Reconcile stale dispatched or unknown refund attempts with payment providers');

Artisan::command('notifications:process-push-outbox {--limit=50}', function (\App\Services\FcmService $fcmService) {
    $limit = (int) $this->option('limit');
    $result = $fcmService->processOutbox($limit);
    $this->info("Push outbox processed: claimed={$result['claimed']}, sent={$result['sent']}, retried={$result['retried']}, failed={$result['failed']}.");
})->purpose('Process pending FCM push notifications from push_outbox without blocking web requests');

// Scheduled Tasks
Schedule::command('ecommerce:release-expired-reservations')->everyTenMinutes()->withoutOverlapping();
Schedule::command('ecommerce:cancel-expired-orders')->everyTenMinutes()->withoutOverlapping();
Schedule::command('ecommerce:check-low-stock')->hourly()->withoutOverlapping();
Schedule::command('blog:publish-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('ecommerce:reconcile-refunds')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('notifications:process-push-outbox --limit=50')->everyMinute()->withoutOverlapping(2);
Schedule::command('queue:work --stop-when-empty --tries=3 --timeout=30 --max-time=50')->everyMinute()->withoutOverlapping(2);

