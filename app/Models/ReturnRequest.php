<?php

namespace App\Models;

use App\Enums\ReturnStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReturnRequest extends Model
{
    use HasFactory;

    protected $table = 'returns';

    protected $fillable = [
        'rma_number',
        'order_id',
        'user_id',
        'status',
        'rejection_reason',
        'resolution',
        'exchange_details',
        'refund_amount',
        'tracking_number',
        'label_url',
        'admin_notes',
        'inspected_at',
        'inspection_passed',
        'restocked',
    ];

    protected $casts = [
        'status' => ReturnStatus::class,
        'refund_amount' => 'decimal:2',
        'inspected_at' => 'datetime',
        'inspection_passed' => 'boolean',
        'restocked' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReturnItem::class, 'return_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'return_id');
    }

    public function exchange(): HasOne
    {
        return $this->hasOne(Exchange::class, 'return_id');
    }

    public function getTimelineAttribute(): array
    {
        $currentVal = $this->status instanceof ReturnStatus ? $this->status->value : (string) $this->status;
        $updatedIso = $this->updated_at ? $this->updated_at->toISOString() : '';

        if ($currentVal === ReturnStatus::REJECTED->value) {
            return [
                [
                    'status' => ReturnStatus::REQUESTED->value,
                    'label' => ReturnStatus::REQUESTED->label(),
                    'date' => $this->created_at ? $this->created_at->toISOString() : $updatedIso,
                    'completed' => true,
                    'current' => false,
                ],
                [
                    'status' => ReturnStatus::REJECTED->value,
                    'label' => ReturnStatus::REJECTED->label(),
                    'date' => $updatedIso,
                    'completed' => true,
                    'current' => true,
                ],
            ];
        }

        $isExchange = $this->resolution === 'exchange';
        $allStages = [
            ReturnStatus::REQUESTED->value => ReturnStatus::REQUESTED->label(),
            ReturnStatus::APPROVED->value => ReturnStatus::APPROVED->label(),
            ReturnStatus::PICKUP_SCHEDULED->value => 'In Transit / Pickup',
            ReturnStatus::INSPECTED->value => ReturnStatus::INSPECTED->label(),
            $isExchange ? ReturnStatus::EXCHANGE_PROCESSING->value : ReturnStatus::REFUNDED->value => $isExchange
                ? ReturnStatus::EXCHANGE_PROCESSING->label()
                : ReturnStatus::REFUNDED->label(),
        ];

        $effectiveStage = match ($currentVal) {
            ReturnStatus::UNDER_REVIEW->value => ReturnStatus::REQUESTED->value,
            ReturnStatus::IN_TRANSIT->value,
            ReturnStatus::RECEIVED->value => ReturnStatus::PICKUP_SCHEDULED->value,
            ReturnStatus::REFUND_PROCESSING->value => ReturnStatus::INSPECTED->value,
            ReturnStatus::COMPLETED->value => $isExchange
                ? ReturnStatus::EXCHANGE_PROCESSING->value
                : ReturnStatus::REFUNDED->value,
            default => $currentVal,
        };

        $keys = array_keys($allStages);
        $currIdx = array_search($effectiveStage, $keys, true);

        $timeline = [];
        foreach ($allStages as $k => $label) {
            $stageIdx = array_search($k, $keys, true);
            $completed = ($currIdx !== false && $stageIdx <= $currIdx);
            $isCurrent = ($k === $effectiveStage);

            $timeline[] = [
                'status' => $k,
                'label' => $label,
                'date' => $completed ? $updatedIso : '',
                'completed' => $completed,
                'current' => $isCurrent,
            ];
        }

        return $timeline;
    }
}

