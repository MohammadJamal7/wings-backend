<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NotificationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'race_notifications',
        'training_notifications',
        'device_notifications',
        'system_notifications',
        'marketing_notifications',
        'federation_notifications',
        'club_notifications',
        'payment_notifications',
        'subscription_notifications',
        'push_enabled',
        'email_enabled',
        'sms_enabled',
        'in_app_enabled',
        'quiet_hours_start',
        'quiet_hours_end',
        'quiet_days',
        'digest_frequency',
        'digest_time',
        'urgent_only',
        'high_priority_only',
    ];

    protected $casts = [
        'race_notifications' => 'boolean',
        'training_notifications' => 'boolean',
        'device_notifications' => 'boolean',
        'system_notifications' => 'boolean',
        'marketing_notifications' => 'boolean',
        'federation_notifications' => 'boolean',
        'club_notifications' => 'boolean',
        'payment_notifications' => 'boolean',
        'subscription_notifications' => 'boolean',
        'push_enabled' => 'boolean',
        'email_enabled' => 'boolean',
        'sms_enabled' => 'boolean',
        'in_app_enabled' => 'boolean',
        'urgent_only' => 'boolean',
        'high_priority_only' => 'boolean',
        'quiet_hours_start' => 'datetime:H:i',
        'quiet_hours_end' => 'datetime:H:i',
        'quiet_days' => 'array',
        'digest_time' => 'datetime:H:i',
    ];

    // Digest frequency constants
    const DIGEST_NONE = 'none';
    const DIGEST_DAILY = 'daily';
    const DIGEST_WEEKLY = 'weekly';
    const DIGEST_MONTHLY = 'monthly';

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Helper methods
    public function isNotificationTypeEnabled($type): bool
    {
        switch ($type) {
            case Notification::TYPE_RACE:
                return $this->race_notifications;
            case Notification::TYPE_TRAINING:
                return $this->training_notifications;
            case Notification::TYPE_DEVICE:
                return $this->device_notifications;
            case Notification::TYPE_SYSTEM:
                return $this->system_notifications;
            case Notification::TYPE_MARKETING:
                return $this->marketing_notifications;
            case Notification::TYPE_FEDERATION:
                return $this->federation_notifications;
            case Notification::TYPE_CLUB:
                return $this->club_notifications;
            case Notification::TYPE_PAYMENT:
                return $this->payment_notifications;
            case Notification::TYPE_SUBSCRIPTION:
                return $this->subscription_notifications;
            default:
                return true; // Default to enabled for unknown types
        }
    }

    public function isDeliveryMethodEnabled($method): bool
    {
        switch ($method) {
            case 'push':
                return $this->push_enabled;
            case 'email':
                return $this->email_enabled;
            case 'sms':
                return $this->sms_enabled;
            case 'in_app':
                return $this->in_app_enabled;
            default:
                return false;
        }
    }

    public function isInQuietHours(): bool
    {
        if (!$this->quiet_hours_start || !$this->quiet_hours_end) {
            return false;
        }

        $now = now();
        $currentTime = $now->format('H:i');
        $currentDay = $now->dayOfWeek;

        // Check if today is a quiet day
        if ($this->quiet_days && in_array($currentDay, $this->quiet_days)) {
            return true;
        }

        // Check if current time is within quiet hours
        $startTime = $this->quiet_hours_start->format('H:i');
        $endTime = $this->quiet_hours_end->format('H:i');

        if ($startTime <= $endTime) {
            // Same day quiet hours (e.g., 22:00 to 08:00)
            return $currentTime >= $startTime && $currentTime <= $endTime;
        } else {
            // Overnight quiet hours (e.g., 22:00 to 08:00)
            return $currentTime >= $startTime || $currentTime <= $endTime;
        }
    }

    public function shouldReceiveNotification($notification): bool
    {
        // Check if notification type is enabled
        if (!$this->isNotificationTypeEnabled($notification->type)) {
            return false;
        }

        // Check priority filters
        if ($this->urgent_only && !$notification->isUrgent()) {
            return false;
        }

        if ($this->high_priority_only && !$notification->isHighPriority()) {
            return false;
        }

        // Check quiet hours
        if ($this->isInQuietHours() && !$notification->isUrgent()) {
            return false;
        }

        return true;
    }

    public function getDigestFrequencyDisplayAttribute(): string
    {
        switch ($this->digest_frequency) {
            case self::DIGEST_NONE:
                return 'لا يوجد';
            case self::DIGEST_DAILY:
                return 'يومي';
            case self::DIGEST_WEEKLY:
                return 'أسبوعي';
            case self::DIGEST_MONTHLY:
                return 'شهري';
            default:
                return 'غير معروف';
        }
    }

    public function getQuietDaysDisplayAttribute(): string
    {
        if (!$this->quiet_days || empty($this->quiet_days)) {
            return 'لا يوجد أيام هادئة';
        }

        $dayNames = [
            0 => 'الأحد',
            1 => 'الإثنين',
            2 => 'الثلاثاء',
            3 => 'الأربعاء',
            4 => 'الخميس',
            5 => 'الجمعة',
            6 => 'السبت',
        ];

        $selectedDays = array_map(function ($day) use ($dayNames) {
            return $dayNames[$day] ?? 'غير معروف';
        }, $this->quiet_days);

        return implode(', ', $selectedDays);
    }

    // Static methods
    public static function getDefaultSettings(): array
    {
        return [
            'race_notifications' => true,
            'training_notifications' => true,
            'device_notifications' => true,
            'system_notifications' => true,
            'marketing_notifications' => false,
            'federation_notifications' => true,
            'club_notifications' => true,
            'payment_notifications' => true,
            'subscription_notifications' => true,
            'push_enabled' => true,
            'email_enabled' => true,
            'sms_enabled' => false,
            'in_app_enabled' => true,
            'digest_frequency' => self::DIGEST_DAILY,
            'digest_time' => '09:00',
            'urgent_only' => false,
            'high_priority_only' => false,
        ];
    }

    public static function createForUser($userId): self
    {
        return self::create(array_merge(
            ['user_id' => $userId],
            self::getDefaultSettings()
        ));
    }

    public static function getOrCreateForUser($userId): self
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            array_merge(['user_id' => $userId], self::getDefaultSettings())
        );
    }
}