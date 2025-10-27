<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TrainingResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_id',
        'pigeon_id',
        'pigeon_name',
        'pigeon_ring_number',
        'status',
        'arrival_time',
        'release_time',
        'speed',
        'position',
        'notes',
        'media_urls',
        'metadata',
    ];

    protected $casts = [
        'arrival_time' => 'datetime',
        'release_time' => 'datetime',
        'speed' => 'decimal:2',
        'position' => 'integer',
        'media_urls' => 'array',
        'metadata' => 'array',
    ];

    protected $appends = [
        'flight_duration_minutes',
        'flight_duration_seconds',
        'formatted_speed',
        'formatted_flight_duration',
        'status_display',
        'distance_km',
    ];

    // Arrival status constants (matching Flutter enum)
    const STATUS_ARRIVED = 'arrived';
    const STATUS_MISSING = 'missing';
    const STATUS_LATE = 'late';
    const STATUS_INJURED = 'injured';
    const STATUS_DISQUALIFIED = 'disqualified';

    // Relationships
    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function pigeon(): BelongsTo
    {
        return $this->belongsTo(Pigeon::class);
    }

    // Scopes
    public function scopeArrived($query)
    {
        return $query->where('status', self::STATUS_ARRIVED);
    }

    public function scopeMissing($query)
    {
        return $query->where('status', self::STATUS_MISSING);
    }

    public function scopeLate($query)
    {
        return $query->where('status', self::STATUS_LATE);
    }

    public function scopeInjured($query)
    {
        return $query->where('status', self::STATUS_INJURED);
    }

    public function scopeDisqualified($query)
    {
        return $query->where('status', self::STATUS_DISQUALIFIED);
    }

    public function scopeByPosition($query)
    {
        return $query->orderBy('position', 'asc');
    }

    public function scopeBySpeed($query)
    {
        return $query->orderBy('speed', 'desc');
    }

    public function scopeByArrivalTime($query)
    {
        return $query->orderBy('arrival_time', 'asc');
    }

    // Helper methods
    public function hasArrived(): bool
    {
        return $this->status === self::STATUS_ARRIVED;
    }

    public function isMissing(): bool
    {
        return $this->status === self::STATUS_MISSING;
    }

    public function isLate(): bool
    {
        return $this->status === self::STATUS_LATE;
    }

    public function isInjured(): bool
    {
        return $this->status === self::STATUS_INJURED;
    }

    public function isDisqualified(): bool
    {
        return $this->status === self::STATUS_DISQUALIFIED;
    }

    // Accessor methods for Flutter compatibility
    public function getFlightDurationMinutesAttribute(): ?int
    {
        if ($this->arrival_time && $this->release_time) {
            return $this->arrival_time->diffInMinutes($this->release_time);
        }
        return null;
    }

    public function getFlightDurationSecondsAttribute(): ?int
    {
        if ($this->arrival_time && $this->release_time) {
            return $this->arrival_time->diffInSeconds($this->release_time);
        }
        return null;
    }

    public function getFormattedSpeedAttribute(): string
    {
        if ($this->speed !== null) {
            return number_format($this->speed, 2) . ' كم/س';
        }
        return '--';
    }

    public function getFormattedFlightDurationAttribute(): string
    {
        $duration = $this->flight_duration_minutes;
        if ($duration !== null) {
            $hours = intval($duration / 60);
            $minutes = $duration % 60;
            if ($hours > 0) {
                return "{$hours}س {$minutes}د";
            } else {
                return "{$minutes}د";
            }
        }
        return '--';
    }

    public function getStatusDisplayAttribute(): string
    {
        switch ($this->status) {
            case self::STATUS_ARRIVED:
                return 'وصل';
            case self::STATUS_MISSING:
                return 'مفقود';
            case self::STATUS_LATE:
                return 'متأخر';
            case self::STATUS_INJURED:
                return 'مصاب';
            case self::STATUS_DISQUALIFIED:
                return 'مستبعد';
            default:
                return 'غير معروف';
        }
    }

    public function getDistanceKmAttribute(): float
    {
        return $this->training->distance / 1000;
    }

    // Calculate speed in km/h if arrival and release times are available
    public function calculateSpeed(): ?float
    {
        if ($this->arrival_time && $this->release_time && $this->training) {
            $flightTimeHours = $this->arrival_time->diffInSeconds($this->release_time) / 3600;
            if ($flightTimeHours > 0) {
                $distanceKm = $this->training->distance / 1000;
                return $distanceKm / $flightTimeHours;
            }
        }
        return null;
    }

    // Auto-calculate speed when arrival time is set
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($result) {
            if ($result->arrival_time && $result->release_time && !$result->speed) {
                $result->speed = $result->calculateSpeed();
            }
        });
    }
}