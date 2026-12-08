<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\PushOutbox;
use App\Models\PushToken;
use App\Models\User;
use App\Notifications\AdminInAppNotification;
use App\Notifications\CustomerInAppNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class NotificationService
{
    public function __construct(protected FcmService $fcmService) {}

    public function getNotificationsForUser(
        User $user,
        int $perPage = 15,
        string $audience = PushToken::AUDIENCE_CUSTOMER
    ): LengthAwarePaginator {
        $boundedPerPage = max(1, min($perPage, 50));

        return $user->notifications()
            ->where('audience', $audience)
            ->latest()
            ->paginate($boundedPerPage);
    }

    public function getUnreadCount(User $user, string $audience = PushToken::AUDIENCE_CUSTOMER): int
    {
        return $user->unreadNotifications()
            ->where('audience', $audience)
            ->count();
    }

    public function markAsRead(
        User $user,
        string $notificationId,
        string $audience = PushToken::AUDIENCE_CUSTOMER
    ): bool {
        $notification = $user->notifications()
            ->where('audience', $audience)
            ->where('id', $notificationId)
            ->first();

        if (! $notification) {
            return false;
        }

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return true;
    }

    public function markAllAsRead(User $user, string $audience = PushToken::AUDIENCE_CUSTOMER): int
    {
        return $user->unreadNotifications()
            ->where('audience', $audience)
            ->update(['read_at' => now()]);
    }

    public function registerPushToken(
        User $user,
        string $audience,
        string $token,
        string $platform = 'web',
        ?string $userAgent = null
    ): PushToken {
        $cleanToken = trim($token);
        $tokenHash = PushToken::hashToken($cleanToken);

        return PushToken::updateOrCreate(
            ['token_hash' => $tokenHash],
            [
                'user_id' => $user->id,
                'audience' => $audience,
                'token' => $cleanToken,
                'platform' => $platform ?: 'web',
                'user_agent' => $userAgent ? Str::limit($userAgent, 255, '') : null,
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );
    }

    public function removePushToken(User $user, string $audience, string $token): bool
    {
        $tokenHash = PushToken::hashToken($token);

        return PushToken::query()
            ->where('user_id', $user->id)
            ->where('audience', $audience)
            ->where('token_hash', $tokenHash)
            ->delete() > 0;
    }

    public function sendCustomerNotification(
        User $user,
        string $title,
        string $message,
        ?string $link = null,
        ?string $type = 'info',
        array $extra = [],
        ?string $dedupeKey = null
    ): bool {
        if ($dedupeKey !== null && $dedupeKey !== '') {
            $alreadyExists = $user->notifications()
                ->where('audience', PushToken::AUDIENCE_CUSTOMER)
                ->where('data->dedupe_key', $dedupeKey)
                ->exists();

            if ($alreadyExists) {
                return false;
            }
        }

        $notificationId = Str::uuid()->toString();
        $resolvedType = $type ?: 'info';
        $notification = new CustomerInAppNotification(
            $title,
            $message,
            $link,
            $resolvedType,
            $extra ?: null,
            $dedupeKey
        );
        $notification->id = $notificationId;

        DB::afterCommit(function () use ($user, $notification, $dedupeKey, $title, $message, $link, $resolvedType, $extra, $notificationId) {
            if ($dedupeKey !== null && $dedupeKey !== '') {
                $existsAfterCommit = $user->notifications()
                    ->where('audience', PushToken::AUDIENCE_CUSTOMER)
                    ->where('data->dedupe_key', $dedupeKey)
                    ->exists();
                if ($existsAfterCommit) {
                    return;
                }
            }

            $user->notifyNow($notification);

            $nowIso = now()->toISOString();
            $payload = [
                'id' => $notificationId,
                'title' => $title,
                'message' => $message,
                'link' => $link,
                'type' => $resolvedType,
                'extra' => $extra ?: null,
                'read' => false,
                'readAt' => null,
                'createdAt' => $nowIso,
                'timestamp' => $nowIso,
            ];

            $this->enqueuePushOutbox(
                (int) $user->id,
                PushToken::AUDIENCE_CUSTOMER,
                $notificationId,
                $payload,
                $dedupeKey ? "customer:{$user->id}:{$dedupeKey}" : null
            );
        });

        return true;
    }

    /**
     * Persist and queue push outbox for all active admin staff authorized by any of $permissions.
     */
    public function sendAdminNotification(
        array $permissions,
        string $title,
        string $message,
        ?string $link = null,
        string $type = 'info',
        array $extra = [],
        ?string $dedupeKey = null
    ): int {
        $admins = $this->resolveEligibleAdmins($permissions);
        if ($admins->isEmpty()) {
            return 0;
        }

        DB::afterCommit(function () use ($admins, $title, $message, $link, $type, $extra, $dedupeKey) {
            foreach ($admins as $admin) {
                if ($dedupeKey !== null && $dedupeKey !== '') {
                    $exists = $admin->notifications()
                        ->where('audience', PushToken::AUDIENCE_ADMIN)
                        ->where('data->dedupe_key', $dedupeKey)
                        ->exists();
                    if ($exists) {
                        continue;
                    }
                }

                $notificationId = Str::uuid()->toString();
                $notification = new AdminInAppNotification(
                    $title,
                    $message,
                    $link,
                    $type ?: 'info',
                    $extra ?: null,
                    $dedupeKey
                );
                $notification->id = $notificationId;

                $admin->notifyNow($notification);

                $this->enqueuePushOutbox(
                    (int) $admin->id,
                    PushToken::AUDIENCE_ADMIN,
                    $notificationId,
                    [
                        'id' => $notificationId,
                        'title' => $title,
                        'message' => $message,
                        'link' => $link,
                        'type' => $type ?: 'info',
                    ],
                    $dedupeKey ? "admin:{$admin->id}:{$dedupeKey}" : null
                );
            }
        });

        return $admins->count();
    }

    protected function enqueuePushOutbox(
        int $userId,
        string $audience,
        string $notificationId,
        array $payload,
        ?string $outboxDedupeKey = null
    ): void {
        try {
            if (! $this->fcmService->isConfigured()) {
                return;
            }

            if (! Schema::hasTable('push_outbox')) {
                return;
            }

            $hasActiveTokens = PushToken::query()
                ->where('user_id', $userId)
                ->forAudience($audience)
                ->active()
                ->exists();

            if (! $hasActiveTokens) {
                return;
            }

            $normalizedDedupeKey = $outboxDedupeKey ? Str::limit($outboxDedupeKey, 191, '') : null;

            $attributes = [
                'notification_id' => $notificationId,
                'user_id' => $userId,
                'audience' => $audience,
                'dedupe_key' => $normalizedDedupeKey,
                'payload' => $payload,
                'status' => PushOutbox::STATUS_PENDING,
                'attempts' => 0,
                'max_attempts' => 3,
            ];

            if ($normalizedDedupeKey !== null) {
                PushOutbox::firstOrCreate(
                    ['dedupe_key' => $normalizedDedupeKey],
                    $attributes
                );
            } else {
                PushOutbox::create($attributes);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to enqueue push outbox record: ' . $e->getMessage(), [
                'user_id' => $userId,
                'audience' => $audience,
                'notification_id' => $notificationId,
            ]);
        }
    }

    /**
     * Resolve active admin staff matching super_admin, admin, or any required permission slug.
     */
    public function resolveEligibleAdmins(array $permissions)
    {
        return User::query()
            ->where('status', 'active')
            ->whereHas('roles', function ($roleQuery) use ($permissions) {
                $roleQuery->whereIn('slug', [UserRole::SUPER_ADMIN->value, UserRole::ADMIN->value]);
                if (! empty($permissions)) {
                    $roleQuery->orWhereHas('permissions', function ($permQuery) use ($permissions) {
                        $permQuery->whereIn('slug', $permissions);
                    });
                }
            })
            ->get();
    }
}
