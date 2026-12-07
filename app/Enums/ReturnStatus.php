<?php

namespace App\Enums;

enum ReturnStatus: string
{
    case REQUESTED = 'requested';
    case UNDER_REVIEW = 'under_review';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case PICKUP_SCHEDULED = 'pickup_scheduled';
    case IN_TRANSIT = 'in_transit';
    case RECEIVED = 'received';
    case INSPECTED = 'inspected';
    case REFUND_PROCESSING = 'refund_processing';
    case REFUNDED = 'refunded';
    case EXCHANGE_PROCESSING = 'exchange_processing';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::REQUESTED => 'Return Requested',
            self::UNDER_REVIEW => 'Under Review',
            self::APPROVED => 'Return Approved',
            self::REJECTED => 'Return Rejected',
            self::PICKUP_SCHEDULED => 'Pickup Scheduled',
            self::IN_TRANSIT => 'Return In Transit',
            self::RECEIVED => 'Received at Warehouse',
            self::INSPECTED => 'Quality Inspection Completed',
            self::REFUND_PROCESSING => 'Refund Processing',
            self::REFUNDED => 'Refunded',
            self::EXCHANGE_PROCESSING => 'Exchange Order Processing',
            self::COMPLETED => 'Return Completed',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Canonical allowed forward transitions for a return request.
     *
     * @return array<int, self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::REQUESTED => [self::UNDER_REVIEW, self::APPROVED, self::REJECTED],
            self::UNDER_REVIEW => [self::APPROVED, self::REJECTED],
            self::APPROVED => [self::PICKUP_SCHEDULED, self::IN_TRANSIT, self::RECEIVED, self::INSPECTED, self::REJECTED],
            self::PICKUP_SCHEDULED => [self::IN_TRANSIT, self::RECEIVED, self::INSPECTED],
            self::IN_TRANSIT => [self::RECEIVED, self::INSPECTED],
            self::RECEIVED => [self::INSPECTED],
            self::INSPECTED => [self::REFUND_PROCESSING, self::REFUNDED, self::EXCHANGE_PROCESSING, self::COMPLETED],
            self::REFUND_PROCESSING => [self::REFUNDED, self::COMPLETED],
            self::EXCHANGE_PROCESSING => [self::COMPLETED],
            self::REFUNDED => [self::COMPLETED],
            self::REJECTED, self::COMPLETED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedNextStatuses(), true);
    }
}

