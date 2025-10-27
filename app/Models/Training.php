<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Training extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'type',
        'status',
        'scheduled_date',
        'release_point_name',
        'release_point_latitude',
        'release_point_longitude',
        'release_point_description',
        'destination_name',
        'destination_latitude',
        'destination_longitude',
        'destination_description',
        'distance',
        'expected_duration',
        'notes',
        'media_urls',
        'metadata',
        'user_id',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'release_point_latitude' => 'decimal:8',
        'release_point_longitude' => 'decimal:8',
        'destination_latitude' => 'decimal:8',
        'destination_longitude' => 'decimal:8',
        'distance' => 'decimal:2',
        'expected_duration' => 'integer',
        'media_urls' => 'array',
        'metadata' => 'array',
    ];

    protected $appends = [
        'distance_km',
        'release_point',
        'destination',
        'participating_pigeon_ids',
        'type_display',
        'status_display',
        'is_completed',
        'can_edit',
        'time_until_training',
        'is_upcoming',
        'is_past',
    ];

    // Training type constants (matching Flutter enum)
    const TYPE_SHORT = 'short';
    const TYPE_MEDIUM = 'medium';
    const TYPE_LONG = 'long';
    const TYPE_ENDURANCE = 'endurance';
    const TYPE_SPEED = 'speed';

    // Training status constants (matching Flutter enum)
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(TrainingResult::class);
    }

    // Scopes
    public function scopeScheduled($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('scheduled_date', '>', now());
    }

    public function scopePast($query)
    {
        return $query->where('scheduled_date', '<', now());
    }

    // Helper methods
    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function canEdit(): bool
    {
        return $this->isScheduled();
    }

    // Accessor methods for Flutter compatibility
    public function getDistanceKmAttribute(): float
    {
        return $this->distance / 1000;
    }

    public function getReleasePointAttribute(): array
    {
        return [
            'name' => $this->release_point_name,
            'latitude' => $this->release_point_latitude,
            'longitude' => $this->release_point_longitude,
            'description' => $this->release_point_description,
        ];
    }

    public function getDestinationAttribute(): array
    {
        return [
            'name' => $this->destination_name,
            'latitude' => $this->destination_latitude,
            'longitude' => $this->destination_longitude,
            'description' => $this->destination_description,
        ];
    }

    public function getParticipatingPigeonIdsAttribute(): array
    {
        return $this->results()->pluck('pigeon_id')->toArray();
    }

    public function getTypeDisplayAttribute(): string
    {
        switch ($this->type) {
            case self::TYPE_SHORT:
                return 'قصير';
            case self::TYPE_MEDIUM:
                return 'متوسط';
            case self::TYPE_LONG:
                return 'طويل';
            case self::TYPE_ENDURANCE:
                return 'تحمل';
            case self::TYPE_SPEED:
                return 'سرعة';
            default:
                return 'غير معروف';
        }
    }

    public function getStatusDisplayAttribute(): string
    {
        switch ($this->status) {
            case self::STATUS_SCHEDULED:
                return 'مجدول';
            case self::STATUS_IN_PROGRESS:
                return 'جاري';
            case self::STATUS_COMPLETED:
                return 'مكتمل';
            case self::STATUS_CANCELLED:
                return 'ملغي';
            default:
                return 'غير معروف';
        }
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->isCompleted();
    }

    public function getCanEditAttribute(): bool
    {
        return $this->canEdit();
    }

    public function getTimeUntilTrainingAttribute(): int
    {
        return $this->scheduled_date->diffInSeconds(now());
    }

    public function getIsUpcomingAttribute(): bool
    {
        return $this->scheduled_date->isFuture();
    }

    public function getIsPastAttribute(): bool
    {
        return $this->scheduled_date->isPast();
    }

    // Statistics methods
    public function getTotalParticipants(): int
    {
        return $this->results()->count();
    }

    public function getArrivedCount(): int
    {
        return $this->results()->where('status', TrainingResult::STATUS_ARRIVED)->count();
    }

    public function getMissingCount(): int
    {
        return $this->results()->where('status', TrainingResult::STATUS_MISSING)->count();
    }

    public function getArrivalRate(): float
    {
        $total = $this->getTotalParticipants();
        if ($total === 0) return 0.0;
        return ($this->getArrivedCount() / $total) * 100;
    }

    public function getAverageSpeed(): ?float
    {
        $arrivedResults = $this->results()
            ->where('status', TrainingResult::STATUS_ARRIVED)
            ->whereNotNull('speed')
            ->get();
        
        if ($arrivedResults->isEmpty()) return null;
        
        return $arrivedResults->avg('speed');
    }

    public function getFastestPigeon(): ?TrainingResult
    {
        return $this->results()
            ->where('status', TrainingResult::STATUS_ARRIVED)
            ->whereNotNull('speed')
            ->orderBy('speed', 'desc')
            ->first();
    }
}