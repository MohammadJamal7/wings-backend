<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class RaceFee extends Model
{
    use HasFactory;

    protected $fillable = [
        'fee_id',
        'race_id',
        'race_name',
        'racer_id',
        'racer_name',
        'pigeon_count',
        'fee_per_pigeon',
        'total_amount',
        'discount_amount',
        'final_amount',
        'fee_type',
        'is_paid',
        'paid_date',
        'payment_id',
        'race_date',
        'due_date',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'pigeon_count' => 'integer',
        'fee_per_pigeon' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'is_paid' => 'boolean',
        'paid_date' => 'datetime',
        'race_date' => 'datetime',
        'due_date' => 'datetime',
        'metadata' => 'array',
    ];

    // Constants for fee types
    const TYPE_PARTICIPATION = 'participation';
    const TYPE_REGISTRATION = 'registration';
    const TYPE_CERTIFICATE = 'certificate';
    const TYPE_LATE = 'late';
    const TYPE_PENALTY = 'penalty';

    // Relationships
    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class, 'race_id', 'id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'payment_id');
    }

    // Scopes
    public function scopePaid($query)
    {
        return $query->where('is_paid', true);
    }

    public function scopeUnpaid($query)
    {
        return $query->where('is_paid', false);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', Carbon::now())
                    ->where('is_paid', false);
    }

    public function scopeForRace($query, string $raceId)
    {
        return $query->where('race_id', $raceId);
    }

    public function scopeForRacer($query, string $racerId)
    {
        return $query->where('racer_id', $racerId);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('fee_type', $type);
    }

    // Accessors for Flutter compatibility
    public function getFeeTypeDisplayAttribute(): string
    {
        return match($this->fee_type) {
            self::TYPE_PARTICIPATION => 'مشاركة',
            self::TYPE_REGISTRATION => 'تسجيل',
            self::TYPE_CERTIFICATE => 'شهادة',
            self::TYPE_LATE => 'تأخير',
            self::TYPE_PENALTY => 'غرامة',
            default => $this->fee_type,
        };
    }

    public function getDaysUntilDueAttribute(): int
    {
        $now = Carbon::now();
        if ($now->isAfter($this->due_date)) {
            return 0;
        }
        return $this->due_date->diffInDays($now);
    }

    public function getIsOverdueAttribute(): bool
    {
        return Carbon::now()->isAfter($this->due_date) && !$this->is_paid;
    }

    public function getOverdueDaysAttribute(): int
    {
        if (!$this->is_overdue) {
            return 0;
        }
        return Carbon::now()->diffInDays($this->due_date);
    }

    public function getFinalAmountDisplayAttribute(): string
    {
        return number_format($this->final_amount, 2) . ' ريال';
    }

    public function getFeePerPigeonDisplayAttribute(): string
    {
        return number_format($this->fee_per_pigeon, 2) . ' ريال';
    }

    public function getTotalAmountDisplayAttribute(): string
    {
        return number_format($this->total_amount, 2) . ' ريال';
    }

    public function getDiscountAmountDisplayAttribute(): string
    {
        return number_format($this->discount_amount, 2) . ' ريال';
    }

    public function getDiscountPercentageAttribute(): float
    {
        if ($this->total_amount == 0) {
            return 0;
        }
        return ($this->discount_amount / $this->total_amount) * 100;
    }

    // Helper methods
    public function markAsPaid(string $paymentId = null): void
    {
        $this->is_paid = true;
        $this->paid_date = Carbon::now();
        if ($paymentId) {
            $this->payment_id = $paymentId;
        }
        $this->save();
    }

    public function markAsUnpaid(): void
    {
        $this->is_paid = false;
        $this->paid_date = null;
        $this->payment_id = null;
        $this->save();
    }

    public function calculateTotal(): float
    {
        return ($this->pigeon_count * $this->fee_per_pigeon) - $this->discount_amount;
    }

    public function updateTotal(): void
    {
        $this->total_amount = $this->pigeon_count * $this->fee_per_pigeon;
        $this->final_amount = $this->calculateTotal();
        $this->save();
    }

    public function applyDiscount(float $discountAmount): void
    {
        $this->discount_amount = $discountAmount;
        $this->final_amount = $this->calculateTotal();
        $this->save();
    }

    public function applyDiscountPercentage(float $percentage): void
    {
        $this->discount_amount = $this->total_amount * ($percentage / 100);
        $this->final_amount = $this->calculateTotal();
        $this->save();
    }

    public function isOverdue(): bool
    {
        return $this->is_overdue;
    }

    public function canBePaid(): bool
    {
        return !$this->is_paid;
    }

    public function getPaymentStatusColor(): string
    {
        if ($this->is_paid) {
            return 'green';
        }
        if ($this->is_overdue) {
            return 'red';
        }
        return 'yellow';
    }

    public function getPaymentStatusIcon(): string
    {
        if ($this->is_paid) {
            return '✅';
        }
        if ($this->is_overdue) {
            return '⚠️';
        }
        return '⏳';
    }

    public function getFeeTypeIcon(): string
    {
        return match($this->fee_type) {
            self::TYPE_PARTICIPATION => '🏁',
            self::TYPE_REGISTRATION => '📝',
            self::TYPE_CERTIFICATE => '🏆',
            self::TYPE_LATE => '⏰',
            self::TYPE_PENALTY => '⚠️',
            default => '💰',
        };
    }
}