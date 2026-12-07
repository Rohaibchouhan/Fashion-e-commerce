<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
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
    protected ReturnPhotoService $returnPhotoService;

    public function __construct(
        protected ReturnService $returnService,
        ?ReturnPhotoService $returnPhotoService = null
    ) {
        $this->returnPhotoService = $returnPhotoService ?? app(ReturnPhotoService::class);
    }

    public function index(Request $request)
    {
        $query = ReturnRequest::with(['user', 'order', 'items'])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $returns = $query->paginate(15)->withQueryString();
        $statuses = ReturnStatus::cases();

        return view('admin.returns.index', compact('returns', 'statuses'));
    }

    public function show(ReturnRequest $return)
    {
        $return->load(['user', 'order.items', 'items.images', 'refunds']);
        return view('admin.returns.show', compact('return'));
    }

    public function showImage(Request $request, int $imageId): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdminStaff() || ! $user->hasPermission('returns.view')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to return photo.',
            ], 403);
        }

        $image = ReturnImage::with('returnItem.returnRequest')->find($imageId);
        if (! $image || ! $image->returnItem?->returnRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Return photo not found.',
            ], 404);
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
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function approve(Request $request, ReturnRequest $return)
    {
        $validated = $request->validate([
            'label_url' => 'nullable|url|max:500',
            'tracking_number' => 'nullable|string|max:100',
        ]);

        try {
            $updated = $this->returnService->approveReturn(
                $return,
                $validated['label_url'] ?? null,
                $validated['tracking_number'] ?? null
            );

            ActivityLog::log('return.approved', "Approved return RMA #{$return->rma_number}", $return);

            $message = ($updated->label_url || $updated->tracking_number)
                ? "Return RMA #{$return->rma_number} approved."
                : "Return RMA #{$return->rma_number} approved. No shipping label or tracking number was generated (no shipping provider configured).";

            return back()->with('success', $message);
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, ReturnRequest $return)
    {
        $request->validate(['rejection_reason' => 'required|string|max:500']);

        try {
            $this->returnService->rejectReturn($return, $request->rejection_reason);

            ActivityLog::log('return.rejected', "Rejected return RMA #{$return->rma_number}. Reason: {$request->rejection_reason}", $return);

            return back()->with('success', "Return RMA #{$return->rma_number} rejected.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function inspect(Request $request, ReturnRequest $return)
    {
        $validated = $request->validate([
            'results' => 'required|array',
            'results.*.condition' => 'required|in:resellable,damaged,scrap',
        ]);

        try {
            $this->returnService->completeInspection($return, $validated['results'], auth()->id());

            ActivityLog::log('return.inspected', "Completed quality inspection for RMA #{$return->rma_number}", $return);

            return back()->with('success', "Quality inspection recorded. Resellable items have been restocked to warehouse inventory.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refund(Request $request, ReturnRequest $return)
    {
        try {
            $refund = $this->returnService->processApprovedRefund($return, auth()->id());

            if ($refund->status === 'manual_required') {
                ActivityLog::log('refund.manual_required', "Recorded manual refund requirement (#{$refund->refund_number}) for RMA #{$return->rma_number} (no payment record)", $refund);

                return back()->with('warning', "No payment record exists for Order #{$return->order->order_number}. Refund #{$refund->refund_number} was recorded for manual handling and the return was not marked as refunded.");
            }

            ActivityLog::log('refund.processed', "Issued refund of \${$refund->amount} for RMA #{$return->rma_number}", $refund);

            return back()->with('success', "Refund of \${$refund->amount} successfully processed via payment gateway.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

