<?php

namespace App\Http\Controllers\Api\V1\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\BankTransferSubmittedEvent;
use App\Http\Controllers\Controller;
use App\Models\BankTransferProof;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentStatusHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BankTransferController extends Controller
{
    public function storeProof(Request $request, string $orderNumber): JsonResponse
    {
        $user = $request->user();
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        if ((int) $order->customer_id !== (int) $user->id) {
            return response()->json(['message' => 'Unauthorized access to order.'], 403);
        }

        $validated = $request->validate([
            'transfer_reference' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('proof_file');
        $mime = strtolower((string) ($file->getMimeType() ?: $file->getClientMimeType()));
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }

        if (! $this->hasValidFileContent($file, $mime, $ext)) {
            return response()->json([
                'message' => 'The uploaded proof file failed content verification.',
                'errors' => ['proof_file' => ['Invalid or corrupted image/PDF content.']],
            ], 422);
        }

        $latestPayment = Payment::where('order_id', $order->id)->latest('id')->first();
        $isBankOrder = strtolower((string) $order->payment_method) === 'bank transfer'
            || ($latestPayment && strtolower((string) ($latestPayment->provider ?? $latestPayment->payment_method)) === 'bank');

        if (! $isBankOrder) {
            return response()->json([
                'message' => 'Transfer proof can only be submitted for Bank Transfer orders.',
            ], 422);
        }

        $currentOrderStatus = $order->status instanceof OrderStatus ? $order->status : OrderStatus::tryFrom((string) $order->status);
        if ($currentOrderStatus === OrderStatus::CANCELLED) {
            return response()->json([
                'message' => 'Cannot submit payment proof for a cancelled order.',
            ], 422);
        }

        $currentPaymentStatus = $order->payment_status instanceof PaymentStatus ? $order->payment_status : PaymentStatus::tryFrom((string) $order->payment_status);
        if (in_array($currentPaymentStatus, [PaymentStatus::PAID, PaymentStatus::REFUNDED], true)) {
            return response()->json([
                'message' => 'This order payment is already finalized.',
            ], 422);
        }

        $directory = 'bank-proofs/' . $order->order_number;
        $filename = Str::uuid()->toString() . '.' . $ext;
        $storedPath = Storage::disk('local')->putFileAs($directory, $file, $filename);

        if (! $storedPath) {
            return response()->json([
                'message' => 'Failed to store transfer proof securely.',
            ], 500);
        }

        try {
            $proof = DB::transaction(function () use ($order, $user, $validated, $storedPath, $mime, $file) {
                $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
                $lockedPayment = Payment::where('order_id', $lockedOrder->id)->latest('id')->lockForUpdate()->first();

                $orderPayStatus = $lockedOrder->payment_status instanceof PaymentStatus
                    ? $lockedOrder->payment_status
                    : PaymentStatus::tryFrom((string) $lockedOrder->payment_status);

                if ($orderPayStatus === PaymentStatus::PAID) {
                    throw new \RuntimeException('Order payment has already been verified.');
                }

                $proof = BankTransferProof::create([
                    'order_id' => $lockedOrder->id,
                    'payment_id' => $lockedPayment?->id,
                    'user_id' => $user->id,
                    'transfer_reference' => trim((string) $validated['transfer_reference']),
                    'proof_disk' => 'local',
                    'proof_path' => $storedPath,
                    'original_mime' => $mime ?: 'application/octet-stream',
                    'file_size' => (int) $file->getSize(),
                    'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
                    'status' => 'pending_review',
                ]);

                $lockedOrder->update([
                    'payment_status' => PaymentStatus::AWAITING_VERIFICATION,
                ]);

                if ($lockedPayment) {
                    $previousStatus = $lockedPayment->status instanceof PaymentStatus
                        ? $lockedPayment->status->value
                        : (string) $lockedPayment->status;

                    $lockedPayment->update([
                        'status' => PaymentStatus::AWAITING_VERIFICATION,
                    ]);

                    PaymentStatusHistory::create([
                        'payment_id' => $lockedPayment->id,
                        'order_id' => $lockedOrder->id,
                        'previous_status' => $previousStatus,
                        'new_status' => PaymentStatus::AWAITING_VERIFICATION->value,
                        'event_type' => 'customer_proof_upload',
                        'actor_id' => $user->id,
                        'description' => 'Customer uploaded bank transfer proof #' . $proof->id . ' (Ref: ' . $proof->transfer_reference . ').',
                    ]);
                }

                event(new BankTransferSubmittedEvent($lockedOrder, $proof));

                return $proof;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($storedPath);

            return response()->json([
                'message' => $e->getMessage() ?: 'Could not record bank transfer proof.',
            ], 422);
        }

        return response()->json([
            'message' => 'Bank transfer proof submitted and awaiting administrator verification.',
            'data' => $proof,
            'payment_status' => PaymentStatus::AWAITING_VERIFICATION->value,
        ], 201);
    }

    public function showProof(Request $request, int $proofId): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $proof = BankTransferProof::findOrFail($proofId);

        if ((int) $proof->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Unauthorized access to proof file.'], 403);
        }

        $disk = Storage::disk($proof->proof_disk ?: 'local');
        if (! $disk->exists($proof->proof_path)) {
            return response()->json(['message' => 'Proof file not found.'], 404);
        }

        return $disk->response($proof->proof_path, basename($proof->proof_path), [
            'Content-Type' => $proof->original_mime ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function hasValidFileContent(UploadedFile $file, string $mime, string $ext): bool
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            return false;
        }

        if ($ext === 'pdf' || $mime === 'application/pdf') {
            $handle = fopen($realPath, 'rb');
            if (! $handle) {
                return false;
            }
            $header = fread($handle, 5);
            fclose($handle);

            return $header === '%PDF-';
        }

        $imageInfo = @getimagesize($realPath);
        if (! is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1])) {
            return false;
        }

        $allowedImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

        return in_array($imageInfo[2] ?? null, $allowedImageTypes, true);
    }
}
