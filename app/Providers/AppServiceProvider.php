<?php

namespace App\Providers;

use App\Events\OrderPlacedEvent;
use App\Events\OrderStatusUpdatedEvent;
use App\Events\ReturnStatusUpdatedEvent;
use App\Listeners\NotificationPersistenceSubscriber;
use App\Listeners\SendOrderConfirmationListener;
use App\Listeners\SendOrderStatusNotificationListener;
use App\Listeners\SendReturnStatusNotificationListener;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::subscribe(NotificationPersistenceSubscriber::class);
        Event::listen(OrderPlacedEvent::class, SendOrderConfirmationListener::class);
        Event::listen(OrderStatusUpdatedEvent::class, SendOrderStatusNotificationListener::class);
        Event::listen(ReturnStatusUpdatedEvent::class, SendReturnStatusNotificationListener::class);

        Event::listen(MessageSent::class, function (MessageSent $event) {
            try {
                $to = array_keys($event->message->getTo() ?? []);
                $subject = $event->message->getSubject();
                if (!empty($to)) {
                    EmailLog::whereIn('recipient_email', $to)
                        ->when($subject, fn ($q) => $q->where('subject', $subject))
                        ->where('status', 'queued')
                        ->latest('id')
                        ->limit(1)
                        ->update([
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to update EmailLog on MessageSent: ' . $e->getMessage());
            }
        });

        Queue::failing(function (JobFailed $event) {
            Log::error('Queued job failed', [
                'connection' => $event->connectionName,
                'queue' => $event->job->getQueue(),
                'job' => $event->job->resolveName(),
                'exception' => $event->exception->getMessage(),
            ]);
        });

        // Super Admin bypass for all gates
        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }
        });

        // Permission based gates
        Gate::define('manage-catalog', fn (User $user) => $user->hasPermission('products.view') || $user->hasRole(['admin', 'store_manager', 'product_manager']));
        Gate::define('manage-orders', fn (User $user) => $user->hasPermission('orders.view') || $user->hasRole(['admin', 'store_manager', 'order_manager']));
        Gate::define('manage-inventory', fn (User $user) => $user->hasPermission('inventory.view') || $user->hasRole(['admin', 'store_manager', 'inventory_manager']));
        Gate::define('manage-returns', fn (User $user) => $user->hasPermission('returns.view') || $user->hasRole(['admin', 'store_manager', 'customer_support']));
        Gate::define('manage-settings', fn (User $user) => $user->hasPermission('settings.manage') || $user->hasRole(['admin']));
        Gate::define('manage-users', fn (User $user) => $user->hasPermission('admin_users.manage'));
        Gate::define('access-admin', fn (User $user) => $user->isAdminStaff());

        // Password Reset Frontend URL
        ResetPassword::createUrlUsing(function (User $user, string $token) {
            $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
            return "{$frontendUrl}/auth/reset-password?token={$token}&email=" . urlencode($user->email);
        });

        // Authentication Rate Limiters
        RateLimiter::for('auth.login', function (Request $request) {
            $email = (string) $request->input('email');
            $max = (int) config('auth.rate_limiting.login', 10);
            return [
                Limit::perMinute($max)->by($request->ip()),
                Limit::perMinute($max)->by($email ? strtolower($email) . '|' . $request->ip() : $request->ip()),
            ];
        });

        RateLimiter::for('contact.submit', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('newsletter.subscribe', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('auth.otp-verify', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));
            $max = (int) config('auth.rate_limiting.otp_verify', 10);
            return [
                Limit::perMinute($max)->by($request->ip()),
                Limit::perMinute($max)->by(($email ?: 'anon') . '|' . $request->ip()),
            ];
        });

        RateLimiter::for('auth.otp-resend', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));
            $max = (int) config('auth.rate_limiting.otp_resend', 3);
            return [
                Limit::perMinute($max)->by($request->ip()),
                Limit::perMinute($max)->by(($email ?: 'anon') . '|' . $request->ip()),
            ];
        });

        RateLimiter::for('auth.register', function (Request $request) {
            $max = (int) config('auth.rate_limiting.register', 10);
            return Limit::perMinute($max)->by($request->ip());
        });

        RateLimiter::for('auth.forgot-password', function (Request $request) {
            $email = (string) $request->input('email');
            $max = (int) config('auth.rate_limiting.forgot_password', 5);
            return [
                Limit::perMinute($max)->by($request->ip()),
                Limit::perMinute($max)->by($email ? strtolower($email) . '|' . $request->ip() : $request->ip()),
            ];
        });

        RateLimiter::for('auth.reset-password', function (Request $request) {
            $email = (string) $request->input('email');
            $max = (int) config('auth.rate_limiting.reset_password', 5);
            return [
                Limit::perMinute($max)->by($request->ip()),
                Limit::perMinute($max)->by($email ? strtolower($email) . '|' . $request->ip() : $request->ip()),
            ];
        });

        // Review Submission Rate Limiter (6 per minute per customer, 12 per minute per IP)
        RateLimiter::for('reviews.submit', function (Request $request) {
            $user = $request->user();
            return [
                Limit::perMinute(6)->by($user ? (string) $user->id : $request->ip()),
                Limit::perMinute(12)->by($request->ip()),
            ];
        });

        RateLimiter::for('orders.confirmation', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });
    }
}
