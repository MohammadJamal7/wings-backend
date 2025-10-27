<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Race extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'organizer_id',
        'type',
        'status',
        'race_date',
        'registration_deadline',
        'end_date',
        'release_point_name',
        'release_point_latitude',
        'release_point_longitude',
        'release_point_address',
        'release_point_description',
        'destination_name',
        'destination_latitude',
        'destination_longitude',
        'destination_address',
        'destination_description',
        'distance',
        'entry_fee',
        'max_participants',
        'weather_condition',
        'temperature',
        'humidity',
        'wind_speed',
        'wind_direction',
        'visibility',
        'weather_description',
        'rules',
        'prizes',
        'metadata',
        'participant_progress',
        'winner_time',
    ];

    protected $casts = [
        'race_date' => 'datetime',
        'registration_deadline' => 'datetime',
        'end_date' => 'datetime',
        'release_point_latitude' => 'decimal:8',
        'release_point_longitude' => 'decimal:8',
        'destination_latitude' => 'decimal:8',
        'destination_longitude' => 'decimal:8',
        'distance' => 'decimal:2',
        'entry_fee' => 'decimal:2',
        'temperature' => 'decimal:2',
        'humidity' => 'decimal:2',
        'wind_speed' => 'decimal:2',
        'visibility' => 'decimal:2',
        'metadata' => 'array',
        'participant_progress' => 'decimal:2',
    ];

    // Race status constants (matching Flutter enum)
    const STATUS_UPCOMING = 'upcoming';
    const STATUS_REGISTRATION_OPEN = 'registration_open';
    const STATUS_REGISTRATION_CLOSED = 'registration_closed';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_FINISHED = 'finished';
    const STATUS_CANCELLED = 'cancelled';

    // Race type constants (matching Flutter enum)
    const TYPE_CLUB = 'club';
    const TYPE_FEDERATION = 'federation';
    const TYPE_INTERNATIONAL = 'international';
    const TYPE_TRAINING = 'training';

    // Weather condition constants (matching Flutter enum)
    const WEATHER_SUNNY = 'sunny';
    const WEATHER_CLOUDY = 'cloudy';
    const WEATHER_RAINY = 'rainy';
    const WEATHER_WINDY = 'windy';
    const WEATHER_STORMY = 'stormy';

    // Relationships
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(RaceParticipant::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(RaceResult::class);
    }

    // Scopes
    public function scopeUpcoming($query)
    {
        return $query->where('status', self::STATUS_UPCOMING);
    }

    public function scopeRegistrationOpen($query)
    {
        return $query->where('status', self::STATUS_REGISTRATION_OPEN);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    public function scopeFinished($query)
    {
        return $query->where('status', self::STATUS_FINISHED);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Helper methods
    public function isUpcoming(): bool
    {
        return $this->status === self::STATUS_UPCOMING;
    }

    public function isRegistrationOpen(): bool
    {
        return $this->status === self::STATUS_REGISTRATION_OPEN;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isFinished(): bool
    {
        return $this->status === self::STATUS_FINISHED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function canRegister(): bool
    {
        return $this->isRegistrationOpen() && 
               now()->lte($this->registration_deadline) &&
               $this->participants()->count() < $this->max_participants;
    }

    public function getParticipantCount(): int
    {
        return $this->participants()->count();
    }

    public function isFull(): bool
    {
        return $this->getParticipantCount() >= $this->max_participants;
    }

    // Accessor methods for Flutter compatibility
    public function getDistanceKmAttribute(): float
    {
        return $this->distance / 1000;
    }

    public function getParticipantCountAttribute(): int
    {
        return $this->participants()->count();
    }

    public function getParticipantsCountAttribute(): int
    {
        return $this->participant_count;
    }

    public function getIsFullAttribute(): bool
    {
        return $this->isFull();
    }

    public function getIsRegistrationOpenAttribute(): bool
    {
        return $this->canRegister();
    }

    public function getIsUpcomingAttribute(): bool
    {
        return $this->isUpcoming() || $this->isRegistrationOpen();
    }

    public function getIsInProgressAttribute(): bool
    {
        return $this->isInProgress();
    }

    public function getIsFinishedAttribute(): bool
    {
        return $this->isFinished();
    }

    public function getIsCancelledAttribute(): bool
    {
        return $this->isCancelled();
    }

    public function getStartDateAttribute(): \Carbon\Carbon
    {
        return $this->race_date;
    }

    public function getLocationAttribute(): string
    {
        return $this->destination_name;
    }

    public function getRouteAttribute(): string
    {
        return "{$this->release_point_name} → {$this->destination_name}";
    }

    public function getWeatherConditionsAttribute(): ?string
    {
        return $this->weather_description;
    }

    public function getOrganizerNameAttribute(): ?string
    {
        return $this->metadata['organizerName'] ?? null;
    }

    public function getOrganizerLogoAttribute(): ?string
    {
        return $this->metadata['organizerLogo'] ?? null;
    }

    public function getParticipantPositionAttribute(): ?int
    {
        return $this->metadata['participantPosition'] ?? null;
    }

    public function getWinnerNameAttribute(): ?string
    {
        return $this->metadata['winnerName'] ?? null;
    }

    public function getStatusDisplayAttribute(): string
    {
        switch ($this->status) {
            case self::STATUS_UPCOMING:
                return 'قادم';
            case self::STATUS_REGISTRATION_OPEN:
                return 'التسجيل مفتوح';
            case self::STATUS_REGISTRATION_CLOSED:
                return 'التسجيل مغلق';
            case self::STATUS_IN_PROGRESS:
                return 'جاري';
            case self::STATUS_FINISHED:
                return 'منتهي';
            case self::STATUS_CANCELLED:
                return 'ملغي';
            default:
                return 'غير معروف';
        }
    }

    public function getTypeDisplayAttribute(): string
    {
        switch ($this->type) {
            case self::TYPE_CLUB:
                return 'سباق نادي';
            case self::TYPE_FEDERATION:
                return 'سباق اتحاد';
            case self::TYPE_INTERNATIONAL:
                return 'سباق دولي';
            case self::TYPE_TRAINING:
                return 'تدريب';
            default:
                return 'غير معروف';
        }
    }

    public function getTimeUntilRaceAttribute(): int
    {
        return $this->race_date->diffInSeconds(now());
    }

    public function getTimeUntilRegistrationDeadlineAttribute(): int
    {
        return $this->registration_deadline->diffInSeconds(now());
    }
}
