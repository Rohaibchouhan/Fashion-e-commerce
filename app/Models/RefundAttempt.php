<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundAttempt extends Model
{
    protected $fillable = [
        'refund_id',
        'payment_id',
        'order_id',
        'provider',
        'environment',
        'amount',
        'currency',
        'status',
        'idempotency_key',
        'dispatch_token',
        'dispatch_started_at',
        'dispatch_lease_until',
        'reconciliation_token',
        'reconciliation_started_at',
        'reconciliation_lease_until',
        'provider_refund_id',
        'failure_code',
        'failure_message',
        'requires_manual_review',
        'sanitized_response',
        'actor_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'requires_manual_review' => 'boolean',
        'sanitized_response' => 'array',
        'dispatch_started_at' => 'datetime',
        'dispatch_lease_until' => 'datetime',
        'reconciliation_started_at' => 'datetime',
        'reconciliation_lease_until' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }
}
