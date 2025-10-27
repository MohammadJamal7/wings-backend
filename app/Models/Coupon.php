<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Coupon extends Model
{
    // Coupon types
    const TYPE_PERCENTAGE = 'percentage';
    const TYPE_FIXED_AMOUNT = 'fixed_amount';

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'minimum_amount',
        'maximum_discount',
        'usage_limit',
        'usage_count',
        'usage_limit_per_user',
        'starts_at',
        'expires_at',
        'is_active',
        'applicable_categories',
        'applicable_products',
        'excluded_categories',
        'excluded_products',
        'terms_conditions',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'minimum_amount' => 'decimal:2',
        'maximum_discount' => 'decimal:2',
        'usage_limit' => 'integer',
        'usage_count' => 'integer',
        'usage_limit_per_user' => 'integer',
        'starts_at' => 'date',
        'expires_at' => 'date',
        'is_active' => 'boolean',
        'applicable_categories' => 'array',
        'applicable_products' => 'array',
        'excluded_categories' => 'array',
        'excluded_products' => 'array',
    ];

    /**
     * Scope a query to only include active coupons.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                    ->where(function ($q) {
                        $q->whereNull('starts_at')
                          ->orWhere('starts_at', '<=', now());
                    })
                    ->where(function ($q) {
                        $q->whereNull('expires_at')
                          ->orWhere('expires_at', '>=', now());
                    });
    }

    /**
     * Scope a query to only include valid coupons.
     */
    public function scopeValid($query)
    {
        return $query->active()
                    ->where(function ($q) {
                        $q->whereNull('usage_limit')
                          ->orWhereRaw('usage_count < usage_limit');
                    });
    }

    /**
     * Check if the coupon is valid.
     */
    public function getIsValidAttribute(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at > now()) {
            return false;
        }

        if ($this->expires_at && $this->expires_at < now()) {
            return false;
        }

        if ($this->usage_limit && $this->usage_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    /**
     * Check if the coupon is expired.
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at && $this->expires_at < now();
    }

    /**
     * Check if the coupon has reached usage limit.
     */
    public function getHasReachedUsageLimitAttribute(): bool
    {
        return $this->usage_limit && $this->usage_count >= $this->usage_limit;
    }

    /**
     * Calculate discount amount for given order amount.
     */
    public function calculateDiscount(float $orderAmount): float
    {
        if (!$this->is_valid) {
            return 0;
        }

        if ($this->minimum_amount && $orderAmount < $this->minimum_amount) {
            return 0;
        }

        $discount = 0;

        if ($this->type === self::TYPE_PERCENTAGE) {
            $discount = ($orderAmount * $this->value) / 100;
        } else {
            $discount = $this->value;
        }

        // Apply maximum discount limit
        if ($this->maximum_discount && $discount > $this->maximum_discount) {
            $discount = $this->maximum_discount;
        }

        return min($discount, $orderAmount);
    }

    /**
     * Increment usage count.
     */
    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }

    /**
     * Check if coupon can be applied to order.
     */
    public function canBeAppliedToOrder(float $orderAmount, array $productIds = [], array $categoryIds = []): bool
    {
        if (!$this->is_valid) {
            return false;
        }

        if ($this->minimum_amount && $orderAmount < $this->minimum_amount) {
            return false;
        }

        // Check applicable products
        if ($this->applicable_products && !empty($this->applicable_products)) {
            if (empty(array_intersect($productIds, $this->applicable_products))) {
                return false;
            }
        }

        // Check applicable categories
        if ($this->applicable_categories && !empty($this->applicable_categories)) {
            if (empty(array_intersect($categoryIds, $this->applicable_categories))) {
                return false;
            }
        }

        // Check excluded products
        if ($this->excluded_products && !empty($this->excluded_products)) {
            if (!empty(array_intersect($productIds, $this->excluded_products))) {
                return false;
            }
        }

        // Check excluded categories
        if ($this->excluded_categories && !empty($this->excluded_categories)) {
            if (!empty(array_intersect($categoryIds, $this->excluded_categories))) {
                return false;
            }
        }

        return true;
    }
}
