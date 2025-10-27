<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Club extends Model
{
    protected $fillable = [
        'name',
        'location',
        'description',
        'status',
        'contact_email',
        'contact_phone',
        'address',
        'city',
        'country',
        'established_date',
        'president',
        'metadata',
        'created_by',
        // Subscription fields
        'subscription_plan',
        'subscription_status',
        'subscription_amount',
        'subscription_start_date',
        'subscription_expires_at',
        // Statistics fields
        'members_count',
        'active_members',
        'total_races',
        'races_count',
        'total_pigeons',
        // Device fields
        'master_devices_count',
        'clocks_count',
        'total_devices',
        // Pigeon statistics
        'participating_pigeons',
        'avg_pigeons_per_race',
        'min_pigeons_per_race',
        'max_pigeons_per_race',
        'total_participants',
        // JSON fields
        'achievements',
        'recent_activities',
    ];

    protected $casts = [
        'metadata' => 'array',
        'achievements' => 'array',
        'recent_activities' => 'array',
        'established_date' => 'date',
        'subscription_start_date' => 'date',
        'subscription_expires_at' => 'date',
        'subscription_amount' => 'decimal:2',
    ];

    /**
     * Get the pigeons that belong to this club.
     */
    public function pigeons(): HasMany
    {
        return $this->hasMany(Pigeon::class);
    }

    /**
     * Get the federation that this club belongs to.
     */
    public function federation(): BelongsTo
    {
        return $this->belongsTo(Federation::class);
    }

    /**
     * Get the members of this club.
     * Note: This assumes users have a club_id field. 
     * If the relationship is different, adjust accordingly.
     */
    public function members(): HasMany
    {
        return $this->hasMany(User::class, 'club_id');
    }
}
