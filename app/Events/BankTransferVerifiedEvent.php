<?php

namespace App\Events;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BankTransferVerifiedEvent implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public Payment $payment,
        public string $outcome,
        public ?int $proofId = null,
        public ?string $reason = null,
        public bool $stockCommitted = true
    ) {}
}
