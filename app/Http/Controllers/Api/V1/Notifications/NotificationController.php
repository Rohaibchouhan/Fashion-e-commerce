<?php

namespace App\Http\Controllers\Api\V1\Notifications;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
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
        $notifications = $this->notificationService->getNotificationsForUser($user, $perPage, PushToken::AUDIENCE_CUSTOMER);
        $unreadCount = $this->notificationService->getUnreadCount($user, PushToken::AUDIENCE_CUSTOMER);

        return response()->json([
            'success' => true,
            'data' => $notifications->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Notification',
                'message' => $n->data['message'] ?? '',
                'link' => $n->data['link'] ?? null,
                'type' => $n->data['type'] ?? 'info',
                'extra' => $n->data['extra'] ?? null,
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
        $unreadCount = $this->notificationService->getUnreadCount($request->user(), PushToken::AUDIENCE_CUSTOMER);

        return response()->json([
            'success' => true,
            'data' => [
                'unread_count' => $unreadCount,
            ],
            'unread_count' => $unreadCount,
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $updated = $this->notificationService->markAsRead($user, $id, PushToken::AUDIENCE_CUSTOMER);

        if (! $updated) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
            'unread_count' => $this->notificationService->getUnreadCount($user, PushToken::AUDIENCE_CUSTOMER),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->notificationService->markAllAsRead($user, PushToken::AUDIENCE_CUSTOMER);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
            'unread_count' => 0,
        ]);
    }
}
