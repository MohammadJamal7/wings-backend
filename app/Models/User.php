<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * @method \Illuminate\Database\Eloquent\Relations\BelongsToMany federations()
     * @method \Illuminate\Database\Eloquent\Relations\BelongsTo federation()
     * @method \Illuminate\Database\Eloquent\Relations\BelongsTo club()
     * @method \Illuminate\Database\Eloquent\Relations\HasMany subscriptions()
     * @method \Illuminate\Database\Eloquent\Relations\HasOne activeSubscription()
     */

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'phone_number',
        'avatar',
        'role',
        'status',
        'subscription_type',
        'club_id',
        'federation_id',
        'metadata',
        // Company profile fields
        'address',
        'website',
        'tax_number',
        'commercial_register',
        'founded_year',
        'employees_count',
        'description',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'metadata' => 'array',
        ];
    }

    /**
     * Create a remember token for the user
     */
    public function createRememberToken()
    {
        $token = \Illuminate\Support\Str::random(60);
        $this->remember_token = $token;
        $this->save();
        return $token;
    }

    /**
     * Clear the remember token for the user
     */
    public function clearRememberToken()
    {
        $this->remember_token = null;
        $this->save();
    }

    /**
     * Get the club that the user belongs to
     */
    public function club()
    {
        return $this->belongsTo(Club::class, 'club_id');
    }

    /**
     * Get the federation that the user belongs to
     */
    public function federation()
    {
        return $this->belongsTo(Federation::class, 'federation_id');
    }

    /**
     * Get all federations the user manages (many-to-many)
     */
    public function federations()
    {
        return $this->belongsToMany(Federation::class, 'federation_user', 'user_id', 'federation_id');
    }

    /**
     * Get the user's subscriptions
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'user_id');
    }

    /**
     * Get the user's active subscription
     */
    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class, 'user_id')->where('status', 'active');
    }
}
