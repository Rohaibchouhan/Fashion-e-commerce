<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductReview extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_HIDDEN = 'hidden';

    protected $fillable = [
        'product_id',
        'user_id',
        'order_id',
        'rating',
        'title',
        'comment',
        'status',
        'is_verified_purchase',
        'is_approved',
        'admin_reply',
        'images',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_verified_purchase' => 'boolean',
        'is_approved' => 'boolean',
        'images' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->where('is_approved', true);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeHidden($query)
    {
        return $query->where('status', self::STATUS_HIDDEN);
    }

    protected static function booted(): void
    {
        static::saving(function (ProductReview $review) {
            if ($review->isDirty('status')) {
                $review->is_approved = ($review->status === self::STATUS_APPROVED);
            } elseif ($review->isDirty('is_approved')) {
                $review->status = $review->is_approved ? self::STATUS_APPROVED : self::STATUS_PENDING;
            }

            if (!$review->status) {
                $review->status = $review->is_approved ? self::STATUS_APPROVED : self::STATUS_PENDING;
            }
        });

        static::saved(function (ProductReview $review) {
            $review->product?->updateReviewStats();
        });

        static::deleted(function (ProductReview $review) {
            $review->product?->updateReviewStats();
        });

        static::restored(function (ProductReview $review) {
            $review->product?->updateReviewStats();
        });
    }

    public function updateProductStats(): void
    {
        $this->product?->updateReviewStats();
    }
}
