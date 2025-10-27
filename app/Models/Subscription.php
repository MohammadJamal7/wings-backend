<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_id',
        'user_id',
        'user_type',
        'user_name',
        'plan_id',
        'status',
        'type',
        'start_date',
        'end_date',
        'last_payment_date',
        'next_payment_date',
        'cancelled_at',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'currency',
        'auto_renewal',
        'grace_period_days',
        'features',
        'metadata',
        'billing_cycle',
        'billing_interval',
        'is_trial',
        'trial_end_date',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'last_payment_date' => 'datetime',
        'next_payment_date' => 'datetime',
        'cancelled_at' => 'datetime',
        'trial_end_date' => 'datetime',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'auto_renewal' => 'boolean',
        'is_trial' => 'boolean',
        'features' => 'array',
        'metadata' => 'array',
    ];

    // Constants for subscription status
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_EXPIRED = 'expired';
    const STATUS_SUSPENDED = 'suspended';
    const STATUS_TRIAL = 'trial';
    const STATUS_CANCELLED = 'cancelled';

    // Constants for subscription type
    const TYPE_REGULAR = 'regular';
    const TYPE_PREMIUM = 'premium';
    const TYPE_VIP = 'vip';
    const TYPE_STUDENT = 'student';
    const TYPE_SENIOR = 'senior';

    // Constants for user types
    const USER_TYPE_RACER = 'racer';
    const USER_TYPE_CLUB = 'club';
    const USER_TYPE_FEDERATION = 'federation';
    const USER_TYPE_COMPANY = 'company';

    // Relationships
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'subscription_id', 'subscription_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'subscription_id', 'subscription_id');
    }

    public function raceFees(): HasMany
    {
        return $this->hasMany(RaceFee::class, 'racer_id', 'user_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeExpired($query)
    {
        return $query->where('status', self::STATUS_EXPIRED);
    }

    public function scopeExpiringSoon($query, int $days = 30)
    {
        return $query->where('end_date', '<=', Carbon::now()->addDays($days))
                    ->where('end_date', '>', Carbon::now())
                    ->where('status', self::STATUS_ACTIVE);
    }

    public function scopeForUser($query, string $userId, string $userType = null)
    {
        $query = $query->where('user_id', $userId);
        if ($userType) {
            $query->where('user_type', $userType);
        }
        return $query;
    }

    public function scopeTrial($query)
    {
        return $query->where('is_trial', true);
    }

    // Accessors for Flutter compatibility
    public function getStatusDisplayAttribute(): string
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'نشط',
            self::STATUS_INACTIVE => 'غير نشط',
            self::STATUS_EXPIRED => 'منتهي',
            self::STATUS_SUSPENDED => 'معلق',
            self::STATUS_TRIAL => 'تجريبي',
            self::STATUS_CANCELLED => 'ملغي',
            default => $this->status,
        };
    }

    public function getTypeDisplayAttribute(): string
    {
        return match($this->type) {
            self::TYPE_REGULAR => 'عادي',
            self::TYPE_PREMIUM => 'مميز',
            self::TYPE_VIP => 'كبار الشخصيات',
            self::TYPE_STUDENT => 'طلاب',
            self::TYPE_SENIOR => 'كبار السن',
            default => $this->type,
        };
    }

    public function getUserTypeDisplayAttribute(): string
    {
        return match($this->user_type) {
            self::USER_TYPE_RACER => 'متسابق',
            self::USER_TYPE_CLUB => 'نادي',
            self::USER_TYPE_FEDERATION => 'اتحاد',
            self::USER_TYPE_COMPANY => 'شركة',
            default => $this->user_type,
        };
    }

    public function getDaysRemainingAttribute(): int
    {
        $now = Carbon::now();
        if ($now->isAfter($this->end_date)) {
            return 0;
        }
        return $this->end_date->diffInDays($now);
    }

    public function getPaymentPercentageAttribute(): float
    {
        if ($this->total_amount == 0) {
            return 0;
        }
        return ($this->paid_amount / $this->total_amount) * 100;
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->days_remaining <= 30 && $this->days_remaining > 0;
    }

    public function getIsExpiredAttribute(): bool
    {
        return Carbon::now()->isAfter($this->end_date);
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === self::STATUS_ACTIVE && !$this->is_expired;
    }

    public function getIsPremiumAttribute(): bool
    {
        return in_array($this->type, [self::TYPE_PREMIUM, self::TYPE_VIP]);
    }

    public function getTierNameAttribute(): string
    {
        return match($this->plan->type ?? '') {
            SubscriptionPlan::TYPE_BASIC => 'مجاني',
            SubscriptionPlan::TYPE_STANDARD => 'فضي',
            SubscriptionPlan::TYPE_PREMIUM => 'ذهبي',
            SubscriptionPlan::TYPE_ENTERPRISE => 'مؤسسي',
            default => 'غير محدد',
        };
    }

    // Helper methods
    public function canAccessFeature(string $feature): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // Check if feature is in active features
        if (in_array($feature, $this->features ?? [])) {
            return true;
        }

        // Check plan features
        return $this->plan?->hasFeature($feature) ?? false;
    }

    public function canAccessPermission(string $permission): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // Check subscription permissions
        if (($this->metadata[$permission] ?? false) === true) {
            return true;
        }

        // Check plan permissions
        return $this->plan?->hasPermission($permission) ?? false;
    }

    public function isWithinLimits(string $limitType, int $currentCount): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $limit = match($limitType) {
            'racers' => $this->plan->max_racers,
            'races' => $this->plan->max_races,
            'clubs' => $this->plan->max_clubs,
            'members' => $this->plan->max_members,
            default => 0,
        };

        return $limit === 0 || $currentCount < $limit;
    }

    public function extend(int $days): void
    {
        $this->end_date = $this->end_date->addDays($days);
        $this->save();
    }

    public function cancel(): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->cancelled_at = Carbon::now();
        $this->auto_renewal = false;
        $this->save();
    }

    public function suspend(): void
    {
        $this->status = self::STATUS_SUSPENDED;
        $this->save();
    }

    public function activate(): void
    {
        $this->status = self::STATUS_ACTIVE;
        $this->save();
    }

    public function expire(): void
    {
        $this->status = self::STATUS_EXPIRED;
        $this->save();
    }

    public function renew(int $months = 12): void
    {
        $this->start_date = Carbon::now();
        $this->end_date = Carbon::now()->addMonths($months);
        $this->status = self::STATUS_ACTIVE;
        $this->save();
    }

    public function addPayment(float $amount, string $paymentId): void
    {
        $this->paid_amount += $amount;
        $this->remaining_amount = max(0, $this->total_amount - $this->paid_amount);
        $this->last_payment_date = Carbon::now();
        $this->save();
    }

    public function getNextBillingDate(): Carbon
    {
        if ($this->billing_cycle === 'monthly') {
            return $this->next_payment_date ?? $this->end_date->copy()->subMonth();
        }
        return $this->next_payment_date ?? $this->end_date->copy()->subYear();
    }

    public function calculateNextBillingAmount(): float
    {
        return $this->plan->getPriceForBillingCycle($this->billing_cycle);
    }
}