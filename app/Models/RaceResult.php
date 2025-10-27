<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RaceResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'race_id',
        'participant_id',
        'racer_id',
        'pigeon_id',
        'position',
        'arrival_time',
        'flight_time',
        'speed',
        'distance',
        'points',
        'notes',
        'is_disqualified',
        'disqualification_reason',
    ];

    protected $casts = [
        'arrival_time' => 'datetime',
        'flight_time' => 'datetime:H:i:s',
        'speed' => 'decimal:2',
        'distance' => 'decimal:2',
        'points' => 'integer',
        'is_disqualified' => 'boolean',
    ];

    // Relationships
    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(RaceParticipant::class, 'participant_id');
    }

    public function racer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'racer_id');
    }

    public function pigeon(): BelongsTo
    {
        return $this->belongsTo(Pigeon::class);
    }

    // Scopes
    public function scopeByPosition($query)
    {
        return $query->orderBy('position', 'asc');
    }

    public function scopeCompleted($query)
    {
        return $query->where('is_disqualified', false);
    }

    public function scopeDisqualified($query)
    {
        return $query->where('is_disqualified', true);
    }

    // Helper methods
    public function isDisqualified(): bool
    {
        return $this->is_disqualified;
    }

    public function disqualify(string $reason): void
    {
        $this->update([
            'is_disqualified' => true,
            'disqualification_reason' => $reason,
        ]);
    }

    public function getSpeedKmhAttribute(): float
    {
        return ($this->speed * 60) / 1000; // Convert meters per minute to km/h
    }

    public function getDistanceKmAttribute(): float
    {
        return $this->distance / 1000; // Convert meters to km
    }

    public function getFormattedFlightTimeAttribute(): string
    {
        if (!$this->flight_time) {
            return '00:00:00';
        }
        
        $time = $this->flight_time;
        $hours = $time->format('H');
        $minutes = $time->format('i');
        $seconds = $time->format('s');
        
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }
}
