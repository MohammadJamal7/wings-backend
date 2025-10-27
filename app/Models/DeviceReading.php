<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'reading_type', // gps_location, battery_level, signal_strength, temperature
        'value',
        'unit',
        'latitude',
        'longitude',
        'altitude',
        'speed',
        'accuracy',
        'metadata',
        'recorded_at',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'altitude' => 'decimal:2',
        'speed' => 'decimal:2',
        'accuracy' => 'decimal:2',
        'metadata' => 'array',
        'recorded_at' => 'datetime',
    ];

    /**
     * Get the device that this reading belongs to
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * Scope for readings by type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('reading_type', $type);
    }

    /**
     * Scope for recent readings
     */
    public function scopeRecent($query, $hours = 24)
    {
        return $query->where('recorded_at', '>=', now()->subHours($hours));
    }

    /**
     * Scope for GPS readings
     */
    public function scopeGpsReadings($query)
    {
        return $query->where('reading_type', 'gps_location')
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude');
    }
}