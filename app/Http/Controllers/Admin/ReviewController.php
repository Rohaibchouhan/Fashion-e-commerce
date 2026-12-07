<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\ReviewService;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(protected ReviewService $reviewService) {}

    public function index(Request $request)
    {
        $query = ProductReview::with(['product.images', 'user', 'order'])
            ->latest();

        // 1. Text Search: Customer name/email, Product name/SKU, Review title/comment
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('comment', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        // 2. Status Filter
        $status = $request->input('status', 'all');
        if ($status && $status !== 'all') {
            if ($status === 'trashed') {
                $query->onlyTrashed();
            } else {
                $query->where('status', $status);
            }
        }

        // 3. Rating Filter
        if ($rating = $request->input('rating')) {
            if ($rating !== 'all') {
                $query->where('rating', (int) $rating);
            }
        }

        // 4. Verified Buyer Filter
        if ($request->filled('verified') && $request->input('verified') !== 'all') {
            $isVerified = in_array($request->input('verified'), ['1', 'true', 'yes'], true);
            $query->where('is_verified_purchase', $isVerified);
        }

        // 5. Date Filters
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $reviews = $query->paginate(15)->withQueryString();

        // KPI Counts for Dashboard & Quick Filter Tabs
        $counts = [
            'all' => ProductReview::count(),
            'pending' => ProductReview::where('status', ProductReview::STATUS_PENDING)->count(),
            'approved' => ProductReview::where('status', ProductReview::STATUS_APPROVED)->count(),
            'rejected' => ProductReview::where('status', ProductReview::STATUS_REJECTED)->count(),
            'hidden' => ProductReview::where('status', ProductReview::STATUS_HIDDEN)->count(),
            'avg_rating' => round((float) (ProductReview::where('status', ProductReview::STATUS_APPROVED)->avg('rating') ?? 0.0), 1),
        ];

        return view('admin.reviews.index', compact('reviews', 'counts'));
    }

    public function show(int $id)
    {
        $review = ProductReview::withTrashed()
            ->with(['product.images', 'user', 'order.items'])
            ->findOrFail($id);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'title' => $review->title,
                    'comment' => $review->comment,
                    'status' => $review->status,
                    'is_approved' => (bool) $review->is_approved,
                    'is_verified_purchase' => (bool) $review->is_verified_purchase,
                    'admin_reply' => $review->admin_reply,
                    'created_at' => $review->created_at->format('M d, Y H:i'),
                    'product' => [
                        'id' => $review->product->id,
                        'name' => $review->product->name,
                        'sku' => $review->product->sku,
                        'slug' => $review->product->slug,
                        'image' => $review->product->images->first()?->url,
                        'rating' => $review->product->rating,
                        'review_count' => $review->product->review_count,
                    ],
                    'user' => [
                        'id' => $review->user?->id,
                        'name' => $review->user?->name ?? 'Guest/Unknown',
                        'email' => $review->user?->email ?? 'No email',
                    ],
                    'customer' => [
                        'id' => $review->user?->id,
                        'name' => $review->user?->name ?? 'Guest/Unknown',
                        'email' => $review->user?->email ?? 'No email',
                    ],
                    'order' => $review->order ? [
                        'id' => $review->order->id,
                        'order_number' => $review->order->order_number,
                        'status' => $review->order->status->value,
                        'total' => $review->order->total,
                        'created_at' => $review->order->created_at->format('M d, Y'),
                    ] : null,
                ],
            ]);
        }

        return view('admin.reviews.show', compact('review'));
    }

    public function approve(Request $request, int $id)
    {
        $review = ProductReview::withTrashed()->findOrFail($id);
        $this->reviewService->approveReview($review, $request->input('admin_reply'));

        return back()->with('success', "Review #{$review->id} has been approved and published to the storefront.");
    }

    public function reject(Request $request, int $id)
    {
        $review = ProductReview::withTrashed()->findOrFail($id);
        $this->reviewService->rejectReview($review, $request->input('admin_reply'));

        return back()->with('success', "Review #{$review->id} has been rejected and hidden from the storefront.");
    }

    public function hide(int $id)
    {
        $review = ProductReview::withTrashed()->findOrFail($id);
        $this->reviewService->hideReview($review);

        return back()->with('success', "Review #{$review->id} has been hidden from the storefront.");
    }

    public function restore(int $id)
    {
        $review = ProductReview::withTrashed()->findOrFail($id);
        $this->reviewService->restoreReview($review);

        return back()->with('success', "Review #{$review->id} has been restored successfully.");
    }

    public function reply(Request $request, int $id)
    {
        $review = ProductReview::withTrashed()->findOrFail($id);
        $request->validate(['admin_reply' => 'required|string|max:2000']);

        $reply = strip_tags(trim($request->input('admin_reply')));
        if (empty($reply)) {
            return back()->withErrors(['admin_reply' => 'Public response cannot be empty or contain only invalid HTML tags.']);
        }

        $review->update(['admin_reply' => $reply]);

        return back()->with('success', "Public response updated for Review #{$review->id}.");
    }

    public function destroy(Request $request, int $id)
    {
        $review = ProductReview::withTrashed()->findOrFail($id);
        $force = $request->boolean('force', false);

        $this->reviewService->deleteReview($review, $force);

        return back()->with('success', "Review #{$review->id} has been deleted.");
    }
}
