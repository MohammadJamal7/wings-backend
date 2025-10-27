<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'type',
        'target_role',
        'monthly_price',
        'yearly_price',
        'currency',
        'max_racers',
        'max_races',
        'max_clubs',
        'max_members',
        'has_advanced_reports',
        'has_custom_certificates',
        'has_api_access',
        'has_email_support',
        'has_phone_support',
        'has_priority_support',
        'has_custom_branding',
        'has_bulk_operations',
        'features',
        'permissions',
        'is_active',
        'is_popular',
        'sort_order',
        'color',
        'trial_days',
        'has_trial',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'yearly_price' => 'decimal:2',
        'features' => 'array',
        'permissions' => 'array',
        'has_advanced_reports' => 'boolean',
        'has_custom_certificates' => 'boolean',
        'has_api_access' => 'boolean',
        'has_email_support' => 'boolean',
        'has_phone_support' => 'boolean',
        'has_priority_support' => 'boolean',
        'has_custom_branding' => 'boolean',
        'has_bulk_operations' => 'boolean',
        'is_active' => 'boolean',
        'is_popular' => 'boolean',
        'has_trial' => 'boolean',
    ];

    // Constants for plan types
    const TYPE_BASIC = 'basic';
    const TYPE_STANDARD = 'standard';
    const TYPE_PREMIUM = 'premium';
    const TYPE_ENTERPRISE = 'enterprise';

    // Constants for target roles
    const TARGET_RACER = 'racer';
    const TARGET_CLUB = 'club';
    const TARGET_FEDERATION = 'federation';
    const TARGET_COMPANY = 'company';

    // Relationships
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForRole($query, string $role)
    {
        return $query->where('target_role', $role);
    }

    public function scopePopular($query)
    {
        return $query->where('is_popular', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    // Accessors for Flutter compatibility
    public function getTypeDisplayAttribute(): string
    {
        return match($this->type) {
            self::TYPE_BASIC => 'أساسي',
            self::TYPE_STANDARD => 'قياسي',
            self::TYPE_PREMIUM => 'مميز',
            self::TYPE_ENTERPRISE => 'مؤسسي',
            default => $this->type,
        };
    }

    public function getTargetRoleDisplayAttribute(): string
    {
        return match($this->target_role) {
            self::TARGET_RACER => 'متسابق',
            self::TARGET_CLUB => 'نادي',
            self::TARGET_FEDERATION => 'اتحاد',
            self::TARGET_COMPANY => 'شركة',
            default => $this->target_role,
        };
    }

    public function getPriceDisplayAttribute(): string
    {
        if ($this->yearly_price > 0) {
            return number_format($this->yearly_price, 2) . ' ' . $this->currency . ' سنوياً';
        }
        return number_format($this->monthly_price, 2) . ' ' . $this->currency . ' شهرياً';
    }

    public function getIsUnlimitedAttribute(): bool
    {
        return $this->max_racers === 0 || $this->max_races === 0;
    }

    // Helper methods
    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? []);
    }

    public function hasPermission(string $permission): bool
    {
        return ($this->permissions[$permission] ?? false) === true;
    }

    public function getPriceForBillingCycle(string $cycle): float
    {
        return match($cycle) {
            'monthly' => $this->monthly_price,
            'yearly' => $this->yearly_price,
            default => $this->yearly_price,
        };
    }

    public function isSuitableForRole(string $role): bool
    {
        return $this->target_role === $role;
    }

    public function getSavingsPercentage(): float
    {
        if ($this->monthly_price <= 0 || $this->yearly_price <= 0) {
            return 0;
        }
        
        $yearlyFromMonthly = $this->monthly_price * 12;
        return (($yearlyFromMonthly - $this->yearly_price) / $yearlyFromMonthly) * 100;
    }
}