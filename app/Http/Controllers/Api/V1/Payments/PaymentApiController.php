<?php

namespace App\Http\Controllers\Api\V1\Payments;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\PaymentService;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentTransactionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentApiController extends Controller
{
    public function __construct(
        protected PaymentManager $paymentManager,
        protected PaymentService $paymentService,
        protected PaymentTransactionService $transactionService
    ) {}

    /**
     * Public-safe list of enabled payment methods & active environment indicator.
     * Never exposes secret keys or webhook secrets.
     */
    public function methods(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'environment' => $this->paymentManager->getGlobalEnvironment(),
                'methods' => $this->paymentManager->getEnabledPublicMethods(),
            ],
        ]);
    }

    /**
     * Server-side verification/capture when customer returns from Stripe or PayPal.
     * Never trusts frontend status query parameters alone.
     */
    public function verifyReturn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => 'required|string|exists:orders,order_number',
            'provider' => 'required|string|in:stripe,paypal',
            'session_id' => 'nullable|string',
            'token' => 'nullable|string',
            'paypal_order_id' => 'nullable|string',
        ]);

        $order = Order::where('order_number', $validated['order_number'])->firstOrFail();

        try {
            $payment = $this->paymentService->verifyReturnAndCapture(
                $order,
                $validated['provider'],
                $validated
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment verified and confirmed.',
                'data' => [
                    'order' => new OrderResource($order->fresh(['items', 'statusHistories'])),
                    'payment' => [
                        'id' => $payment->id,
                        'provider' => $payment->provider,
                        'status' => $payment->status->value,
                        'transaction_id' => $payment->transaction_id,
                        'is_test' => (bool) $payment->is_test,
                    ],
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [
                    'order_number' => $order->order_number,
                    'payment_status' => $order->fresh()->payment_status->value,
                ],
            ], 422);
        }
    }

    /**
     * Record customer cancellation from provider checkout (never marks paid).
     */
    public function cancel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => 'required|string|exists:orders,order_number',
            'provider' => 'nullable|string',
        ]);

        $order = Order::where('order_number', $validated['order_number'])->firstOrFail();
        $payment = $order->latestPayment;

        if ($payment && $payment->status === PaymentStatus::PENDING) {
            $this->transactionService->markPaymentFailedOrCancelled(
                $payment,
                PaymentStatus::CANCELLED,
                'Customer cancelled payment at provider checkout.',
                ['cancelled_via' => 'return_url'],
                'customer_cancelled'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment cancellation recorded.',
            'data' => [
                'order_number' => $order->order_number,
                'payment_status' => $order->fresh()->payment_status->value,
            ],
        ]);
    }
}
