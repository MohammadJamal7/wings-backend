<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'serial_number',
        'name',
        'type', // master_device, racer_watch, electronic_ring
        'status', // active, inactive, error, maintenance
        'connection_status', // connected, disconnected, syncing
        'battery_level',
        'firmware_version',
        'ip_address',
        'mac_address',
        'last_sync_at',
        'settings',
        'is_active',
    ];

    protected $casts = [
        'last_sync_at' => 'datetime',
        'settings' => 'array',
        'is_active' => 'boolean',
        'battery_level' => 'integer',
    ];

    /**
     * Get the user that owns the device
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the device readings for this device
     */
    public function readings(): HasMany
    {
        return $this->hasMany(DeviceReading::class);
    }

    /**
     * Scope for active devices
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for devices by type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for connected devices
     */
    public function scopeConnected($query)
    {
        return $query->where('connection_status', 'connected');
    }

    /**
     * Check if device needs maintenance
     */
    public function needsMaintenance(): bool
    {
        if ($this->battery_level < 20) {
            return true;
        }

        if ($this->last_sync_at && $this->last_sync_at->diffInDays(now()) > 7) {
            return true;
        }

        return $this->status === 'error' || $this->status === 'maintenance';
    }

    /**
     * Check if device is connected
     */
    public function isConnected(): bool
    {
        return $this->connection_status === 'connected';
    }
}