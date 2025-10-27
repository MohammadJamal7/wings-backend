<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RaceParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'race_id',
        'racer_id',
        'pigeon_id',
        'pigeon_name',
        'pigeon_ring_number',
        'registration_date',
        'is_paid',
        'notes',
        'metadata',
        'payment_date',
        'payment_amount',
        'payment_method',
        'payment_reference',
        'status',
        'confirmed_at',
        'disqualified_at',
        'disqualification_reason',
        'withdrawn_at',
        'withdrawal_reason',
    ];

    protected $casts = [
        'registration_date' => 'datetime',
        'is_paid' => 'boolean',
        'metadata' => 'array',
        'payment_date' => 'datetime',
        'payment_amount' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'disqualified_at' => 'datetime',
        'withdrawn_at' => 'datetime',
    ];

    // Relationships
    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    public function racer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'racer_id');
    }

    public function pigeon(): BelongsTo
    {
        return $this->belongsTo(Pigeon::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(RaceResult::class, 'participant_id');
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

    // Helper methods
    public function isPaid(): bool
    {
        return $this->is_paid;
    }


    // Status constants
    const STATUS_REGISTERED = 'registered';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_DISQUALIFIED = 'disqualified';
    const STATUS_WITHDRAWN = 'withdrawn';

    // Status scopes
    public function scopeRegistered($query)
    {
        return $query->where('status', self::STATUS_REGISTERED);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    public function scopeDisqualified($query)
    {
        return $query->where('status', self::STATUS_DISQUALIFIED);
    }

    public function scopeWithdrawn($query)
    {
        return $query->where('status', self::STATUS_WITHDRAWN);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_REGISTERED, self::STATUS_CONFIRMED]);
    }

    // Status helper methods
    public function isRegistered(): bool
    {
        return $this->status === self::STATUS_REGISTERED;
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isDisqualified(): bool
    {
        return $this->status === self::STATUS_DISQUALIFIED;
    }

    public function isWithdrawn(): bool
    {
        return $this->status === self::STATUS_WITHDRAWN;
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_REGISTERED, self::STATUS_CONFIRMED]);
    }

    // Status change methods
    public function confirm(): void
    {
        $this->update([
            'status' => self::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);
    }

    public function disqualify(string $reason): void
    {
        $this->update([
            'status' => self::STATUS_DISQUALIFIED,
            'disqualified_at' => now(),
            'disqualification_reason' => $reason,
        ]);
    }

    public function withdraw(string $reason): void
    {
        $this->update([
            'status' => self::STATUS_WITHDRAWN,
            'withdrawn_at' => now(),
            'withdrawal_reason' => $reason,
        ]);
    }

    // Payment methods
    public function markAsPaid(string $method = null, string $reference = null): void
    {
        $this->update([
            'is_paid' => true,
            'payment_date' => now(),
            'payment_amount' => $this->race->entry_fee,
            'payment_method' => $method,
            'payment_reference' => $reference,
        ]);
    }

    public function markAsUnpaid(): void
    {
        $this->update([
            'is_paid' => false,
            'payment_date' => null,
            'payment_amount' => null,
            'payment_method' => null,
            'payment_reference' => null,
        ]);
    }

    // Accessor methods
    public function getFullNameAttribute(): string
    {
        return "{$this->pigeon_name} ({$this->pigeon_ring_number})";
    }

    public function getStatusDisplayAttribute(): string
    {
        switch ($this->status) {
            case self::STATUS_REGISTERED:
                return 'مسجل';
            case self::STATUS_CONFIRMED:
                return 'مؤكد';
            case self::STATUS_DISQUALIFIED:
                return 'مستبعد';
            case self::STATUS_WITHDRAWN:
                return 'انسحب';
            default:
                return 'غير معروف';
        }
    }

    public function getPaymentStatusAttribute(): string
    {
        return $this->is_paid ? 'مدفوع' : 'غير مدفوع';
    }

    public function getCanWithdrawAttribute(): bool
    {
        return $this->isActive() && 
               !$this->race->isInProgress() && 
               !$this->race->isFinished();
    }

    public function getCanDisqualifyAttribute(): bool
    {
        return $this->isActive() && 
               ($this->race->isInProgress() || $this->race->isFinished());
    }
}
