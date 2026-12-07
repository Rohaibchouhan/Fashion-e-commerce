<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    public function __construct(protected NotificationService $notificationService) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:50',
            'page' => 'nullable|integer|min:1',
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $user = $request->user();
        $notifications = $this->notificationService->getNotificationsForUser($user, $perPage, PushToken::AUDIENCE_ADMIN);
        $unreadCount = $this->notificationService->getUnreadCount($user, PushToken::AUDIENCE_ADMIN);

        return response()->json([
            'success' => true,
            'data' => $notifications->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Admin Alert',
                'message' => $n->data['message'] ?? '',
                'link' => $n->data['link'] ?? null,
                'type' => $n->data['type'] ?? 'info',
                'read' => ! is_null($n->read_at),
                'readAt' => $n->read_at?->toISOString(),
                'createdAt' => $n->created_at->toISOString(),
                'timestamp' => $n->data['timestamp'] ?? $n->created_at->toISOString(),
            ])->values(),
            'meta' => [
                'unread_count' => $unreadCount,
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $unreadCount = $this->notificationService->getUnreadCount($request->user(), PushToken::AUDIENCE_ADMIN);

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $updated = $this->notificationService->markAsRead($user, $id, PushToken::AUDIENCE_ADMIN);

        if (! $updated) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'unread_count' => $this->notificationService->getUnreadCount($user, PushToken::AUDIENCE_ADMIN),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $this->notificationService->markAllAsRead($request->user(), PushToken::AUDIENCE_ADMIN);

        return response()->json([
            'success' => true,
            'unread_count' => 0,
        ]);
    }

    public function registerPushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|min:20|max:512',
            'platform' => 'nullable|string|in:web,android,ios',
        ]);

        $pushToken = $this->notificationService->registerPushToken(
            $request->user(),
            PushToken::AUDIENCE_ADMIN,
            $validated['token'],
            $validated['platform'] ?? 'web',
            $request->userAgent()
        );

        return response()->json([
            'success' => true,
            'message' => 'Admin push token registered.',
            'data' => [
                'id' => $pushToken->id,
                'audience' => $pushToken->audience,
                'is_active' => $pushToken->is_active,
            ],
        ]);
    }

    public function removePushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|max:512',
        ]);

        $removed = $this->notificationService->removePushToken(
            $request->user(),
            PushToken::AUDIENCE_ADMIN,
            $validated['token']
        );

        return response()->json([
            'success' => true,
            'removed' => $removed,
        ]);
    }
}
