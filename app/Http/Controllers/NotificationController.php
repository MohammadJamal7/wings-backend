<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\NotificationSetting;
use App\Events\NotificationSent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    /**
     * Display a listing of notifications for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Notification::forUser(Auth::id())
            ->with(['sender'])
            ->recent(90); // Last 90 days

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by priority
        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        // Filter by read status
        if ($request->has('is_read')) {
            $isRead = filter_var($request->is_read, FILTER_VALIDATE_BOOLEAN);
            $query->where('status', $isRead ? Notification::STATUS_READ : Notification::STATUS_UNREAD);
        }

        // Search in title and message
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 20);
        $notifications = $query->paginate($perPage);

        return response()->json([
            'data' => $notifications->items(),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
            'unread_count' => Notification::forUser(Auth::id())->unread()->count(),
        ]);
    }

    /**
     * Store a newly created notification.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => ['required', 'string', Rule::in([
                Notification::TYPE_INFO,
                Notification::TYPE_SUCCESS,
                Notification::TYPE_WARNING,
                Notification::TYPE_ERROR,
                Notification::TYPE_RACE,
                Notification::TYPE_TRAINING,
                Notification::TYPE_DEVICE,
                Notification::TYPE_SYSTEM,
                Notification::TYPE_MARKETING,
                Notification::TYPE_FEDERATION,
                Notification::TYPE_CLUB,
                Notification::TYPE_PAYMENT,
                Notification::TYPE_SUBSCRIPTION,
            ])],
            'priority' => ['required', 'string', Rule::in([
                Notification::PRIORITY_LOW,
                Notification::PRIORITY_NORMAL,
                Notification::PRIORITY_HIGH,
                Notification::PRIORITY_URGENT,
            ])],
            'target_id' => 'nullable|string',
            'target_type' => 'nullable|string',
            'user_id' => 'required|exists:users,id',
            'sender_id' => 'nullable|exists:users,id',
            'scheduled_at' => 'nullable|date|after:now',
            'data' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        $notification = Notification::create([
            'title' => $request->title,
            'message' => $request->message,
            'type' => $request->type,
            'priority' => $request->priority,
            'target_id' => $request->target_id,
            'target_type' => $request->target_type,
            'user_id' => $request->user_id,
            'sender_id' => $request->sender_id ?? Auth::id(),
            'scheduled_at' => $request->scheduled_at,
            'data' => $request->data,
            'metadata' => $request->metadata,
            'status' => Notification::STATUS_UNREAD,
        ]);

        // Broadcast the notification in real-time
        event(new NotificationSent($notification));

        return response()->json($notification, 201);
    }

    /**
     * Display the specified notification.
     */
    public function show(Notification $notification): JsonResponse
    {
        // Check authorization
        if ($notification->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($notification->load(['sender', 'user']));
    }

    /**
     * Update the specified notification.
     */
    public function update(Request $request, Notification $notification): JsonResponse
    {
        // Check authorization
        if ($notification->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'status' => ['sometimes', 'required', 'string', Rule::in([
                Notification::STATUS_UNREAD,
                Notification::STATUS_READ,
                Notification::STATUS_ARCHIVED,
                Notification::STATUS_DISMISSED,
            ])],
            'data' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        $notification->update($request->only(['status', 'data', 'metadata']));

        return response()->json($notification);
    }

    /**
     * Remove the specified notification.
     */
    public function destroy(Notification $notification): JsonResponse
    {
        // Check authorization
        if ($notification->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notification->delete();

        return response()->json(['message' => 'Notification deleted successfully']);
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(Notification $notification): JsonResponse
    {
        // Check authorization
        if ($notification->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notification->markAsRead();

        return response()->json(['message' => 'Notification marked as read']);
    }

    /**
     * Mark notification as unread.
     */
    public function markAsUnread(Notification $notification): JsonResponse
    {
        // Check authorization
        if ($notification->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notification->markAsUnread();

        return response()->json(['message' => 'Notification marked as unread']);
    }

    /**
     * Archive notification.
     */
    public function archive(Notification $notification): JsonResponse
    {
        // Check authorization
        if ($notification->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notification->archive();

        return response()->json(['message' => 'Notification archived']);
    }

    /**
     * Dismiss notification.
     */
    public function dismiss(Notification $notification): JsonResponse
    {
        // Check authorization
        if ($notification->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $notification->dismiss();

        return response()->json(['message' => 'Notification dismissed']);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(): JsonResponse
    {
        Notification::forUser(Auth::id())
            ->unread()
            ->update([
                'status' => Notification::STATUS_READ,
                'read_at' => now(),
            ]);

        return response()->json(['message' => 'All notifications marked as read']);
    }

    /**
     * Get notification statistics.
     */
    public function statistics(): JsonResponse
    {
        $userId = Auth::id();
        
        $stats = [
            'total' => Notification::forUser($userId)->count(),
            'unread' => Notification::forUser($userId)->unread()->count(),
            'read' => Notification::forUser($userId)->read()->count(),
            'archived' => Notification::forUser($userId)->archived()->count(),
            'dismissed' => Notification::forUser($userId)->dismissed()->count(),
            'by_type' => Notification::forUser($userId)
                ->selectRaw('type, count(*) as count')
                ->groupBy('type')
                ->pluck('count', 'type'),
            'by_priority' => Notification::forUser($userId)
                ->selectRaw('priority, count(*) as count')
                ->groupBy('priority')
                ->pluck('count', 'priority'),
            'recent_unread' => Notification::forUser($userId)
                ->unread()
                ->recent(7)
                ->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Get notification settings for the authenticated user.
     */
    public function settings(): JsonResponse
    {
        $settings = NotificationSetting::getOrCreateForUser(Auth::id());
        return response()->json($settings);
    }

    /**
     * Update notification settings for the authenticated user.
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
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
            'quiet_hours_start' => 'nullable|date_format:H:i',
            'quiet_hours_end' => 'nullable|date_format:H:i',
            'quiet_days' => 'nullable|array',
            'quiet_days.*' => 'integer|between:0,6',
            'digest_frequency' => ['nullable', 'string', Rule::in([
                NotificationSetting::DIGEST_NONE,
                NotificationSetting::DIGEST_DAILY,
                NotificationSetting::DIGEST_WEEKLY,
                NotificationSetting::DIGEST_MONTHLY,
            ])],
            'digest_time' => 'nullable|date_format:H:i',
            'urgent_only' => 'boolean',
            'high_priority_only' => 'boolean',
        ]);

        $settings = NotificationSetting::getOrCreateForUser(Auth::id());
        $settings->update($request->all());

        return response()->json($settings);
    }
}
