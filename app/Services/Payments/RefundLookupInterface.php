<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\RefundAttempt;

interface RefundLookupInterface
{
    /**
     * Query provider for the current status of a previously dispatched refund attempt.
     *
     * @param  array<string, mixed>  $credentials
     * @return array{supported: bool, status: 'succeeded'|'failed'|'pending'|'unknown', provider_refund_id?: ?string, message: string, raw?: array}
     */
    public function lookupRefund(
        Payment $payment,
        RefundAttempt $attempt,
        array $credentials = [],
        string $environment = 'test'
    ): array;
}
