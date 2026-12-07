<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'payment_method',
        'provider',
        'transaction_id',
        'idempotency_key',
        'provider_checkout_id',
        'provider_payment_id',
        'amount',
        'currency',
        'status',
        'is_test',
        'environment',
        'gateway_response',
        'failure_reason',
        'cod_collection_status',
        'cod_collected_at',
        'cod_collected_by',
        'cod_notes',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'status' => PaymentStatus::class,
        'is_test' => 'boolean',
        'gateway_response' => 'array',
        'cod_collected_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(PaymentStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function webhookEvents(): HasMany
    {
        return $this->hasMany(PaymentWebhookEvent::class)->orderByDesc('created_at');
    }

    public function codCollector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cod_collected_by');
    }

    public function bankTransferProofs(): HasMany
    {
        return $this->hasMany(BankTransferProof::class)->orderByDesc('created_at');
    }

    public function getRefundedAmountAttribute(): float
    {
        return (float) $this->transactions()
            ->where('type', 'refund')
            ->where('status', 'success')
            ->sum('amount');
    }

    public function getRemainingRefundableAmountAttribute(): float
    {
        return max(0.00, round((float) $this->amount - $this->refunded_amount, 2));
    }
}

