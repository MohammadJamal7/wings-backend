<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Events\NotificationSent;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'message',
        'type',
        'priority',
        'status',
        'target_id',
        'target_type',
        'user_id',
        'sender_id',
        'scheduled_at',
        'sent_at',
        'read_at',
        'dismissed_at',
        'data',
        'metadata',
        'push_sent',
        'push_token',
        'push_sent_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
        'dismissed_at' => 'datetime',
        'push_sent_at' => 'datetime',
        'data' => 'array',
        'metadata' => 'array',
        'push_sent' => 'boolean',
    ];

    protected $appends = [
        'is_read',
        'is_unread',
        'is_high_priority',
        'is_urgent',
        'type_display',
        'priority_display',
        'status_display',
        'time_ago',
        'formatted_created_at',
    ];

    // Notification type constants (matching Flutter enum)
    const TYPE_INFO = 'info';
    const TYPE_SUCCESS = 'success';
    const TYPE_WARNING = 'warning';
    const TYPE_ERROR = 'error';
    const TYPE_RACE = 'race';
    const TYPE_TRAINING = 'training';
    const TYPE_DEVICE = 'device';
    const TYPE_SYSTEM = 'system';
    const TYPE_MARKETING = 'marketing';
    const TYPE_FEDERATION = 'federation';
    const TYPE_CLUB = 'club';
    const TYPE_PAYMENT = 'payment';
    const TYPE_SUBSCRIPTION = 'subscription';

    // Priority constants (matching Flutter enum)
    const PRIORITY_LOW = 'low';
    const PRIORITY_NORMAL = 'normal';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    // Status constants (matching Flutter enum)
    const STATUS_UNREAD = 'unread';
    const STATUS_READ = 'read';
    const STATUS_ARCHIVED = 'archived';
    const STATUS_DISMISSED = 'dismissed';

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->where('status', self::STATUS_UNREAD);
    }

    public function scopeRead($query)
    {
        return $query->where('status', self::STATUS_READ);
    }

    public function scopeArchived($query)
    {
        return $query->where('status', self::STATUS_ARCHIVED);
    }

    public function scopeDismissed($query)
    {
        return $query->where('status', self::STATUS_DISMISSED);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeHighPriority($query)
    {
        return $query->whereIn('priority', [self::PRIORITY_HIGH, self::PRIORITY_URGENT]);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeScheduled($query)
    {
        return $query->whereNotNull('scheduled_at')->where('scheduled_at', '>', now());
    }

    public function scopeSent($query)
    {
        return $query->whereNotNull('sent_at');
    }

    // Helper methods
    public function isUnread(): bool
    {
        return $this->status === self::STATUS_UNREAD;
    }

    public function isRead(): bool
    {
        return $this->status === self::STATUS_READ;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function isDismissed(): bool
    {
        return $this->status === self::STATUS_DISMISSED;
    }

    public function isHighPriority(): bool
    {
        return in_array($this->priority, [self::PRIORITY_HIGH, self::PRIORITY_URGENT]);
    }

    public function isUrgent(): bool
    {
        return $this->priority === self::PRIORITY_URGENT;
    }

    public function markAsRead(): void
    {
        $this->update([
            'status' => self::STATUS_READ,
            'read_at' => now(),
        ]);
    }

    public function markAsUnread(): void
    {
        $this->update([
            'status' => self::STATUS_UNREAD,
            'read_at' => null,
        ]);
    }

    public function archive(): void
    {
        $this->update(['status' => self::STATUS_ARCHIVED]);
    }

    public function dismiss(): void
    {
        $this->update([
            'status' => self::STATUS_DISMISSED,
            'dismissed_at' => now(),
        ]);
    }

    public function markAsSent(): void
    {
        $this->update(['sent_at' => now()]);
    }

    public function markPushAsSent(): void
    {
        $this->update([
            'push_sent' => true,
            'push_sent_at' => now(),
        ]);
    }

    // Accessor methods for Flutter compatibility
    public function getIsReadAttribute(): bool
    {
        return $this->isRead();
    }

    public function getIsUnreadAttribute(): bool
    {
        return $this->isUnread();
    }

    public function getIsHighPriorityAttribute(): bool
    {
        return $this->isHighPriority();
    }

    public function getIsUrgentAttribute(): bool
    {
        return $this->isUrgent();
    }

    public function getTypeDisplayAttribute(): string
    {
        switch ($this->type) {
            case self::TYPE_INFO:
                return 'معلومات';
            case self::TYPE_SUCCESS:
                return 'نجاح';
            case self::TYPE_WARNING:
                return 'تحذير';
            case self::TYPE_ERROR:
                return 'خطأ';
            case self::TYPE_RACE:
                return 'سباق';
            case self::TYPE_TRAINING:
                return 'تدريب';
            case self::TYPE_DEVICE:
                return 'جهاز';
            case self::TYPE_SYSTEM:
                return 'نظام';
            case self::TYPE_MARKETING:
                return 'تسويق';
            case self::TYPE_FEDERATION:
                return 'اتحاد';
            case self::TYPE_CLUB:
                return 'نادي';
            case self::TYPE_PAYMENT:
                return 'دفع';
            case self::TYPE_SUBSCRIPTION:
                return 'اشتراك';
            default:
                return 'غير معروف';
        }
    }

    public function getPriorityDisplayAttribute(): string
    {
        switch ($this->priority) {
            case self::PRIORITY_LOW:
                return 'منخفضة';
            case self::PRIORITY_NORMAL:
                return 'عادية';
            case self::PRIORITY_HIGH:
                return 'عالية';
            case self::PRIORITY_URGENT:
                return 'عاجلة';
            default:
                return 'غير معروف';
        }
    }

    public function getStatusDisplayAttribute(): string
    {
        switch ($this->status) {
            case self::STATUS_UNREAD:
                return 'غير مقروء';
            case self::STATUS_READ:
                return 'مقروء';
            case self::STATUS_ARCHIVED:
                return 'مؤرشف';
            case self::STATUS_DISMISSED:
                return 'مرفوض';
            default:
                return 'غير معروف';
        }
    }

    public function getTimeAgoAttribute(): string
    {
        return $this->created_at->diffForHumans();
    }

    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at->format('Y-m-d H:i:s');
    }

    // Static methods for creating notifications
    public static function createForUser($userId, $title, $message, $type = self::TYPE_INFO, $priority = self::PRIORITY_NORMAL, $data = null): self
    {
        $notification = self::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'priority' => $priority,
            'data' => $data,
            'status' => self::STATUS_UNREAD,
        ]);

        // Broadcast the notification in real-time
        event(new NotificationSent($notification));

        return $notification;
    }

    public static function createRaceNotification($userId, $raceId, $title, $message, $priority = self::PRIORITY_NORMAL): self
    {
        $notification = self::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => self::TYPE_RACE,
            'priority' => $priority,
            'target_id' => $raceId,
            'target_type' => 'race',
            'status' => self::STATUS_UNREAD,
        ]);

        // Broadcast the notification in real-time
        event(new NotificationSent($notification));

        return $notification;
    }

    public static function createTrainingNotification($userId, $trainingId, $title, $message, $priority = self::PRIORITY_NORMAL): self
    {
        $notification = self::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => self::TYPE_TRAINING,
            'priority' => $priority,
            'target_id' => $trainingId,
            'target_type' => 'training',
            'status' => self::STATUS_UNREAD,
        ]);

        // Broadcast the notification in real-time
        event(new NotificationSent($notification));

        return $notification;
    }

    public static function createDeviceNotification($userId, $deviceId, $title, $message, $priority = self::PRIORITY_NORMAL): self
    {
        $notification = self::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => self::TYPE_DEVICE,
            'priority' => $priority,
            'target_id' => $deviceId,
            'target_type' => 'device',
            'status' => self::STATUS_UNREAD,
        ]);

        // Broadcast the notification in real-time
        event(new NotificationSent($notification));

        return $notification;
    }
}