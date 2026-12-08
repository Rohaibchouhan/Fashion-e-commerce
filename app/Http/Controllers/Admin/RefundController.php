<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Services\PaymentService;
use App\Services\ReturnService;
use Exception;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeView($request);

        $refunds = Refund::with(['order.customer', 'returnRequest', 'processedBy', 'transactions'])
            ->latest()
            ->paginate(15);

        return view('admin.refunds.index', compact('refunds'));
    }

    public function retry(Request $request, Refund $refund, PaymentService $paymentService)
    {
        $this->authorizeRetry($request);

        try {
            $paymentService->retryRefund($refund, $request->user());

            return back()->with('success', "Refund #{$refund->refund_number} retried and processed successfully.");
        } catch (Exception $e) {
            return back()->with('error', "Failed to retry refund #{$refund->refund_number}: " . $e->getMessage());
        }
    }

    public function completeManual(Request $request, Refund $refund, ReturnService $returnService)
    {
        $this->authorizeProcess($request);

        $validated = $request->validate([
            'payout_reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $returnService->completeManualRefund(
                $refund,
                $request->user(),
                $validated['payout_reference'] ?? null,
                $validated['notes'] ?? null
            );

            return back()->with('success', "Manual refund #{$refund->refund_number} marked as completed.");
        } catch (Exception $e) {
            return back()->with('error', "Failed to complete manual refund #{$refund->refund_number}: " . $e->getMessage());
        }
    }

    public function rejectManual(Request $request, Refund $refund, ReturnService $returnService)
    {
        $this->authorizeProcess($request);

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        try {
            $returnService->rejectManualRefund(
                $refund,
                $request->user(),
                $validated['rejection_reason']
            );

            return back()->with('success', "Manual refund #{$refund->refund_number} marked as rejected.");
        } catch (Exception $e) {
            return back()->with('error', "Failed to reject manual refund #{$refund->refund_number}: " . $e->getMessage());
        }
    }

    protected function authorizeView(Request $request): void
    {
        $user = $request->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasRole(['super_admin', 'admin']) && !$user->hasPermission('payments.view'))) {
            abort(403, 'Unauthorized. Administrative permission (payments.view) required.');
        }
    }

    protected function authorizeRetry(Request $request): void
    {
        $user = $request->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasRole(['super_admin', 'admin']) && !$user->hasPermission('refunds.retry'))) {
            abort(403, 'Unauthorized. Administrative permission (refunds.retry) required.');
        }
    }

    protected function authorizeProcess(Request $request): void
    {
        $user = $request->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->hasRole(['super_admin', 'admin']) && !$user->hasPermission('refunds.process'))) {
            abort(403, 'Unauthorized. Administrative permission (refunds.process) required.');
        }
    }
}

