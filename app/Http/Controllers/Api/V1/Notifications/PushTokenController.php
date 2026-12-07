<?php

namespace App\Http\Controllers\Api\V1\Notifications;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushTokenController extends Controller
{
    public function __construct(protected NotificationService $notificationService) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|min:20|max:512',
            'platform' => 'nullable|string|in:web,android,ios',
        ]);

        $pushToken = $this->notificationService->registerPushToken(
            $request->user(),
            PushToken::AUDIENCE_CUSTOMER,
            $validated['token'],
            $validated['platform'] ?? 'web',
            $request->userAgent()
        );

        return response()->json([
            'success' => true,
            'message' => 'Push notification token registered.',
            'data' => [
                'id' => $pushToken->id,
                'audience' => $pushToken->audience,
                'platform' => $pushToken->platform,
                'is_active' => $pushToken->is_active,
            ],
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|max:512',
        ]);

        $removed = $this->notificationService->removePushToken(
            $request->user(),
            PushToken::AUDIENCE_CUSTOMER,
            $validated['token']
        );

        return response()->json([
            'success' => true,
            'removed' => $removed,
        ]);
    }
}
