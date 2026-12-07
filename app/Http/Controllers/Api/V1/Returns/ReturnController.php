<?php

namespace App\Http\Controllers\Api\V1\Returns;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReturnResource;
use App\Models\ReturnImage;
use App\Models\ReturnRequest;
use App\Services\ReturnPhotoService;
use App\Services\ReturnService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReturnController extends Controller
{
    public function __construct(
        protected ReturnService $returnService,
        protected ReturnPhotoService $returnPhotoService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $returns = ReturnRequest::where('user_id', $request->user()->id)
            ->with(['items.images', 'order'])
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => ReturnResource::collection($returns),
            'meta' => [
                'current_page' => $returns->currentPage(),
                'last_page' => $returns->lastPage(),
                'total' => $returns->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => 'required',
            'resolution' => 'nullable|in:refund,exchange',
            'exchange_details' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.order_item_id' => 'required',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.reason' => 'required|string',
            'items.*.comment' => 'nullable|string|max:1000',
            'items.*.images' => 'nullable|array|max:' . ReturnPhotoService::MAX_PHOTOS_PER_ITEM,
            'items.*.images.*' => 'required|file|mimes:jpg,jpeg,png,webp|max:' . ReturnPhotoService::MAX_FILE_SIZE_KB,
            'photos' => 'nullable|array|max:' . ReturnPhotoService::MAX_PHOTOS_PER_ITEM,
            'photos.*' => 'required|file|mimes:jpg,jpeg,png,webp|max:' . ReturnPhotoService::MAX_FILE_SIZE_KB,
        ]);

        $uploadedByIndex = [];
        foreach (array_keys($validated['items']) as $idx) {
            $itemFiles = $request->file("items.{$idx}.images", []);
            if (is_array($itemFiles) && ! empty($itemFiles)) {
                $uploadedByIndex[$idx] = $itemFiles;
            }
        }
        $topLevelPhotos = $request->file('photos', []);
        if (! is_array($topLevelPhotos)) {
            $topLevelPhotos = $topLevelPhotos ? [$topLevelPhotos] : [];
        }

        try {
            $returnRequest = $this->returnService->createReturnRequest(
                $request->user(),
                $validated,
                $uploadedByIndex,
                $topLevelPhotos
            );

            return response()->json([
                'success' => true,
                'message' => "Return request submitted under RMA #{$returnRequest->rma_number}.",
                'data' => new ReturnResource($returnRequest),
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function uploadPhotos(Request $request, string $rmaNumber): JsonResponse
    {
        $validated = $request->validate([
            'return_item_id' => 'nullable|integer',
            'photos' => 'required|array|min:1|max:' . ReturnPhotoService::MAX_PHOTOS_PER_ITEM,
            'photos.*' => 'required|file|mimes:jpg,jpeg,png,webp|max:' . ReturnPhotoService::MAX_FILE_SIZE_KB,
        ]);

        $files = $request->file('photos', []);
        if (! is_array($files)) {
            $files = $files ? [$files] : [];
        }

        try {
            $returnRequest = $this->returnService->attachPhotosToReturn(
                $request->user(),
                $rmaNumber,
                $files,
                isset($validated['return_item_id']) ? (int) $validated['return_item_id'] : null
            );

            return response()->json([
                'success' => true,
                'message' => 'Return photos uploaded successfully.',
                'data' => new ReturnResource($returnRequest),
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function showImage(Request $request, int $imageId): StreamedResponse|JsonResponse
    {
        $image = ReturnImage::with('returnItem.returnRequest')->findOrFail($imageId);
        $ownerId = $image->returnItem?->returnRequest?->user_id;

        $user = $request->user();
        $isOwner = $ownerId !== null && (int) $ownerId === (int) $user->id;
        $isAuthorizedAdmin = $user->isAdminStaff() && $user->hasPermission('returns.view');

        if (! $isOwner && ! $isAuthorizedAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to return photo.',
            ], 403);
        }

        $path = (string) $image->url;
        if (! $this->returnPhotoService->isSafeRelativePath($path)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid return photo path.',
            ], 404);
        }

        $disk = Storage::disk(ReturnPhotoService::DISK);
        if (! $disk->exists($path)) {
            return response()->json([
                'success' => false,
                'message' => 'Return photo file not found.',
            ], 404);
        }

        return $disk->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $request, string $rmaNumber): JsonResponse
    {
        $returnRequest = ReturnRequest::where('user_id', $request->user()->id)
            ->where(function ($q) use ($rmaNumber) {
                $q->where('rma_number', $rmaNumber)
                  ->orWhere('id', $rmaNumber);
            })
            ->with(['items.images', 'order'])
            ->first();

        if (!$returnRequest) {
            return response()->json(['success' => false, 'message' => 'Return record not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new ReturnResource($returnRequest),
        ]);
    }
}

