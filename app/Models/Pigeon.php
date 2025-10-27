<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pigeon extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'ring_number',
        'owner_id',
        'club_id',
        'gender',
        'status',
        'breed',
        'color',
        'birth_date',
        'father_id',
        'mother_id',
        'image',
        'notes',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'birth_date' => 'date',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The pigeon gender options.
     */
    public const GENDER_MALE = 'male';
    public const GENDER_FEMALE = 'female';

    /**
     * The pigeon status options.
     */
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_INJURED = 'injured';
    public const STATUS_RETIRED = 'retired';
    public const STATUS_DECEASED = 'deceased';
    public const STATUS_SOLD = 'sold';

    /**
     * The pigeon breed options.
     */
    public const BREED_RACING_HOMER = 'racing_homer';
    public const BREED_HOMING_PIGEON = 'homing_pigeon';
    public const BREED_CARRIER_PIGEON = 'carrier_pigeon';
    public const BREED_FANCY_PIGEON = 'fancy_pigeon';
    public const BREED_OTHER = 'other';

    /**
     * Get all available genders.
     *
     * @return array<string>
     */
    public static function getGenders(): array
    {
        return [
            self::GENDER_MALE,
            self::GENDER_FEMALE,
        ];
    }

    /**
     * Get all available statuses.
     *
     * @return array<string>
     */
    public static function getStatuses(): array
    {
        return [
            self::STATUS_ACTIVE,
            self::STATUS_INACTIVE,
            self::STATUS_INJURED,
            self::STATUS_RETIRED,
            self::STATUS_DECEASED,
            self::STATUS_SOLD,
        ];
    }

    /**
     * Get all available breeds.
     *
     * @return array<string>
     */
    public static function getBreeds(): array
    {
        return [
            self::BREED_RACING_HOMER,
            self::BREED_HOMING_PIGEON,
            self::BREED_CARRIER_PIGEON,
            self::BREED_FANCY_PIGEON,
            self::BREED_OTHER,
        ];
    }

    /**
     * Get the owner that owns the pigeon.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get the club that the pigeon belongs to.
     */
    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'club_id');
    }

    /**
     * Get the father pigeon.
     */
    public function father(): BelongsTo
    {
        return $this->belongsTo(Pigeon::class, 'father_id');
    }

    /**
     * Get the mother pigeon.
     */
    public function mother(): BelongsTo
    {
        return $this->belongsTo(Pigeon::class, 'mother_id');
    }

    /**
     * Get the pigeon's offspring (children).
     */
    public function children(): HasMany
    {
        return $this->hasMany(Pigeon::class, 'father_id')
                    ->orWhere('mother_id', $this->id);
    }

    /**
     * Get the pigeon's race results.
     * TODO: Implement when RaceResult model is created
     */
    // public function raceResults(): HasMany
    // {
    //     return $this->hasMany(RaceResult::class, 'pigeon_id');
    // }

    /**
     * Get the pigeon's training results.
     * TODO: Implement when TrainingResult model is created
     */
    // public function trainingResults(): HasMany
    // {
    //     return $this->hasMany(TrainingResult::class, 'pigeon_id');
    // }

    /**
     * Calculate the pigeon's age in years.
     *
     * @return int
     */
    public function getAgeInYearsAttribute(): int
    {
        if (!$this->birth_date) {
            return 0;
        }

        return $this->birth_date->diffInYears(now());
    }

    /**
     * Calculate the pigeon's age in months.
     *
     * @return int
     */
    public function getAgeInMonthsAttribute(): int
    {
        if (!$this->birth_date) {
            return 0;
        }

        return $this->birth_date->diffInMonths(now());
    }

    /**
     * Check if the pigeon is active.
     *
     * @return bool
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if the pigeon can participate in races.
     *
     * @return bool
     */
    public function getCanRaceAttribute(): bool
    {
        return $this->is_active && $this->age_in_months >= 6;
    }

    /**
     * Get the pigeon's full name with ring number.
     *
     * @return string
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->name} ({$this->ring_number})";
    }

    /**
     * Scope a query to only include active pigeons.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include pigeons by owner.
     */
    public function scopeByOwner($query, $ownerId)
    {
        return $query->where('owner_id', $ownerId);
    }

    /**
     * Scope a query to only include pigeons by club.
     */
    public function scopeByClub($query, $clubId)
    {
        return $query->where('club_id', $clubId);
    }

    /**
     * Scope a query to search pigeons by name or ring number.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('ring_number', 'like', "%{$search}%");
        });
    }
}
