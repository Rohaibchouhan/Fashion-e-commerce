<?php

namespace App\Events;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentOutcomeEvent implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public Payment $payment,
        public string $outcome, // 'paid' | 'failed' | 'cancelled'
        public ?string $reason = null
    ) {}
}
