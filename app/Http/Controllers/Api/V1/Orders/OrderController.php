<?php

namespace App\Http\Controllers\Api\V1\Orders;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Exception;
use InvalidArgumentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->getCustomerOrders(
            $request->user(),
            $request->query('status')
        );

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, string $orderIdentifier): JsonResponse
    {
        try {
            $order = $this->orderService->getOrderForCustomer($request->user(), $orderIdentifier);

            return response()->json([
                'success' => true,
                'data' => new OrderResource($order),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function confirmation(Request $request, string $orderIdentifier): JsonResponse
    {
        $user = $request->user('sanctum');
        if ($user && ! $user->isActive() && $user->status !== 'pending_activation') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is not active.',
            ], 403);
        }

        $plainToken = (string) ($request->header('X-Order-Confirmation-Token') ?? $request->input('confirmation_token', ''));

        try {
            $result = $this->orderService->getOrderConfirmation($orderIdentifier, $user, $plainToken);
            $order = $result['order'];

            if ($result['access'] === 'authenticated') {
                return response()->json([
                    'success' => true,
                    'access' => 'authenticated',
                    'data' => new OrderResource($order),
                ]);
            }

            // Minimized guest confirmation payload (omits billing address, street, phone, email, admin_notes)
            $ship = is_array($order->shipping_address) ? $order->shipping_address : [];
            return response()->json([
                'success' => true,
                'access' => 'guest_token',
                'data' => [
                    'id' => (string) $order->id,
                    'orderNumber' => $order->order_number,
                    'date' => $order->created_at->toISOString(),
                    'status' => $order->status->value,
                    'statusLabel' => $order->status->label(),
                    'paymentStatus' => $order->payment_status->value,
                    'fulfillmentStatus' => $order->fulfillment_status->value,
                    'trackingNumber' => $order->tracking_number ?? 'Pending Allocation',
                    'carrier' => $order->carrier ?? 'Standard Ground',
                    'estimatedDelivery' => $order->estimated_delivery ? $order->estimated_delivery->toDateString() : null,
                    'items' => $order->items->map(fn ($item) => [
                        'id' => (string) $item->id,
                        'productId' => (string) $item->product_id,
                        'variantId' => $item->variant_id ? (string) $item->variant_id : null,
                        'slug' => $item->product_slug,
                        'name' => $item->product_name,
                        'sku' => $item->product_sku,
                        'price' => (float) $item->unit_price,
                        'quantity' => (int) $item->quantity,
                        'color' => $item->selected_color ?? '',
                        'size' => $item->selected_size ?? '',
                        'image' => $item->image_url ?? '',
                    ])->values(),
                    'subtotal' => (float) $order->subtotal,
                    'discount' => (float) $order->discount,
                    'shipping' => (float) $order->shipping,
                    'tax' => (float) $order->tax,
                    'total' => (float) $order->total,
                    'shippingAddress' => [
                        'firstName' => $ship['firstName'] ?? $ship['first_name'] ?? '',
                        'lastName' => $ship['lastName'] ?? $ship['last_name'] ?? '',
                        'city' => $ship['city'] ?? '',
                        'state' => $ship['state'] ?? '',
                        'zipCode' => $ship['zipCode'] ?? $ship['postal_code'] ?? '',
                        'country' => $ship['country'] ?? 'United States',
                    ],
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            $status = in_array($e->getCode(), [401, 403], true) ? $e->getCode() : 403;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function track(Request $request): JsonResponse
    {
        $request->validate([
            'order_number' => 'required|string|min:4',
            'email_or_zip' => 'required|string|min:3',
        ]);

        try {
            $order = $this->orderService->trackOrder($request->order_number, $request->email_or_zip);

            return response()->json([
                'success' => true,
                'data' => new OrderResource($order),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function poll(Request $request, string $orderNumber): JsonResponse
    {
        $emailOrZip = $request->query('email_or_zip') ?? $request->header('X-Verify-Email-Or-Zip');

        if ($request->user()) {
            try {
                $order = $this->orderService->getOrderForCustomer($request->user(), $orderNumber);
                return response()->json([
                    'success' => true,
                    'data' => [
                        'status' => $order->status->value,
                        'label' => $order->status->label(),
                        'tracking_number' => $order->tracking_number,
                        'carrier' => $order->carrier,
                        'timeline' => $order->timeline,
                        'updated_at' => $order->updated_at->toISOString(),
                    ],
                ]);
            } catch (Exception $e) {
                // fall through to public verification
            }
        }

        if (!$emailOrZip) {
            return response()->json([
                'success' => false,
                'message' => 'Verification credential (email_or_zip) is required to poll order status.',
            ], 403);
        }

        try {
            $order = $this->orderService->trackOrder($orderNumber, $emailOrZip);

            return response()->json([
                'success' => true,
                'data' => [
                    'status' => $order->status->value,
                    'label' => $order->status->label(),
                    'tracking_number' => $order->tracking_number,
                    'carrier' => $order->carrier,
                    'timeline' => $order->timeline,
                    'updated_at' => $order->updated_at->toISOString(),
                ],
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    public function cancel(Request $request, string $orderNumber): JsonResponse
    {
        $validated = $request->validate(['reason' => 'required|string|max:500']);
        $reason = trim((string) $validated['reason']);
        if ($reason === '') {
            return response()->json([
                'success' => false,
                'message' => 'Cancellation reason is required.',
            ], 422);
        }

        try {
            $order = $this->orderService->getOrderForCustomer($request->user(), $orderNumber);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }

        try {
            $cancelledOrder = $this->orderService->cancelOrder($order, $reason, $request->user());

            return response()->json([
                'success' => true,
                'message' => 'Order cancelled successfully and inventory was restored.',
                'data' => new OrderResource($cancelledOrder),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}

