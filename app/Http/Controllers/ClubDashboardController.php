<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Club;
use App\Models\Race;
use App\Models\Pigeon;
use App\Models\RaceResult;
use App\Models\Subscription;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ClubDashboardController extends Controller
{
    /**
     * Get all dashboard statistics for a club
     */
    public function getStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        // Verify user is a club admin or owner
        if ($user->role !== 'club') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - Club access only'
            ], 403);
        }

        $clubId = $user->club_id ?? $user->id;

        try {
            $stats = [
                'memberStats' => $this->getMemberStatsData($clubId),
                'raceStats' => $this->getRaceStatsData($clubId),
                'pigeonStats' => $this->getPigeonStatsData($clubId),
                'revenueStats' => $this->getRevenueStatsData($clubId),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Dashboard statistics retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving dashboard statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get member statistics
     */
    public function getMemberStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $clubId = $user->club_id ?? $user->id;

        try {
            $memberStats = $this->getMemberStatsData($clubId);

            return response()->json([
                'success' => true,
                'data' => $memberStats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving member statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get race statistics
     */
    public function getRaceStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $clubId = $user->club_id ?? $user->id;

        try {
            $raceStats = $this->getRaceStatsData($clubId);

            return response()->json([
                'success' => true,
                'data' => $raceStats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving race statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get pigeon statistics
     */
    public function getPigeonStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $clubId = $user->club_id ?? $user->id;

        try {
            $pigeonStats = $this->getPigeonStatsData($clubId);

            return response()->json([
                'success' => true,
                'data' => $pigeonStats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving pigeon statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get revenue statistics
     */
    public function getRevenueStats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $clubId = $user->club_id ?? $user->id;

        try {
            $revenueStats = $this->getRevenueStatsData($clubId);

            return response()->json([
                'success' => true,
                'data' => $revenueStats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving revenue statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get club notifications
     */
    public function getNotifications(Request $request): JsonResponse
    {
        $user = Auth::user();
        $clubId = $user->club_id ?? $user->id;
        
        $limit = $request->get('limit', 50);
        $status = $request->get('status');
        $priority = $request->get('priority');

        try {
            $query = DB::table('club_notifications')
                ->where('club_id', $clubId)
                ->orderBy('created_at', 'desc')
                ->limit($limit);

            if ($status) {
                $query->where('status', $status);
            }

            if ($priority) {
                $query->where('priority', $priority);
            }

            $notifications = $query->get();

            return response()->json([
                'success' => true,
                'data' => $notifications,
                'unread_count' => DB::table('club_notifications')
                    ->where('club_id', $clubId)
                    ->where('status', 'unread')
                    ->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving notifications: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark notification as read
     */
    public function markNotificationRead(Request $request, $notificationId): JsonResponse
    {
        $user = Auth::user();
        $clubId = $user->club_id ?? $user->id;

        try {
            $updated = DB::table('club_notifications')
                ->where('id', $notificationId)
                ->where('club_id', $clubId)
                ->update([
                    'status' => 'read',
                    'read_at' => now(),
                ]);

            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating notification: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark all notifications as read
     */
    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $user = Auth::user();
        $clubId = $user->club_id ?? $user->id;

        try {
            DB::table('club_notifications')
                ->where('club_id', $clubId)
                ->where('status', 'unread')
                ->update([
                    'status' => 'read',
                    'read_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'All notifications marked as read'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating notifications: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete notification
     */
    public function deleteNotification(Request $request, $notificationId): JsonResponse
    {
        $user = Auth::user();
        $clubId = $user->club_id ?? $user->id;

        try {
            $deleted = DB::table('club_notifications')
                ->where('id', $notificationId)
                ->where('club_id', $clubId)
                ->delete();

            if (!$deleted) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Notification deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting notification: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get quick actions for club
     */
    public function getQuickActions(Request $request): JsonResponse
    {
        $quickActions = [
            [
                'id' => 'create_race',
                'title' => 'إنشاء سباق جديد',
                'description' => 'أضف سباقاً جديداً للنادي',
                'icon' => 'flag',
                'color' => '#4CAF50',
                'order' => 1,
                'enabled' => true,
                'action' => 'navigate',
                'route' => '/club/races/create'
            ],
            [
                'id' => 'add_member',
                'title' => 'إضافة عضو جديد',
                'description' => 'أضف عضواً جديداً للنادي',
                'icon' => 'person_add',
                'color' => '#2196F3',
                'order' => 2,
                'enabled' => true,
                'action' => 'navigate',
                'route' => '/club/members/add'
            ],
            [
                'id' => 'view_members',
                'title' => 'إدارة الأعضاء',
                'description' => 'اعرض وأدر الأعضاء',
                'icon' => 'people',
                'color' => '#FF9800',
                'order' => 3,
                'enabled' => true,
                'action' => 'navigate',
                'route' => '/club/members'
            ],
            [
                'id' => 'view_races',
                'title' => 'السباقات النشطة',
                'description' => 'اعرض السباقات النشطة',
                'icon' => 'directions_run',
                'color' => '#F44336',
                'order' => 4,
                'enabled' => true,
                'action' => 'navigate',
                'route' => '/club/races'
            ],
            [
                'id' => 'view_pigeons',
                'title' => 'إدارة الطيور',
                'description' => 'اعرض طيور النادي',
                'icon' => 'image_not_supported',
                'color' => '#9C27B0',
                'order' => 5,
                'enabled' => true,
                'action' => 'navigate',
                'route' => '/club/pigeons'
            ],
            [
                'id' => 'view_reports',
                'title' => 'التقارير',
                'description' => 'اعرض التقارير والإحصائيات',
                'icon' => 'assessment',
                'color' => '#00BCD4',
                'order' => 6,
                'enabled' => true,
                'action' => 'navigate',
                'route' => '/club/reports'
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $quickActions,
        ]);
    }

    /**
     * Helper: Get member statistics data
     */
    private function getMemberStatsData($clubId): array
    {
        $totalMembers = User::where('club_id', $clubId)->count();
        $activeMembers = User::where('club_id', $clubId)
            ->where('status', 'active')
            ->count();
        $inactiveMembers = $totalMembers - $activeMembers;
        $newMembersThisMonth = User::where('club_id', $clubId)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $pendingRequests = DB::table('user_join_requests')
            ->where('club_id', $clubId)
            ->where('status', 'pending')
            ->count();

        $membershipRenewalRate = $this->calculateMembershipRenewalRate($clubId);

        // Get members by governorate (from user profiles or metadata)
        $membersByGovernorate = $this->getMembersByGovernorate($clubId);
        
        // Get members by age group
        $membersByAge = $this->getMembersByAge($clubId);

        return [
            'totalMembers' => $totalMembers,
            'activeMembers' => $activeMembers,
            'inactiveMembers' => $inactiveMembers,
            'newMembersThisMonth' => $newMembersThisMonth,
            'pendingRequests' => $pendingRequests,
            'membershipRenewalRate' => $membershipRenewalRate,
            'membersByGovernorate' => $membersByGovernorate,
            'membersByAge' => $membersByAge,
        ];
    }

    /**
     * Helper: Get race statistics data
     */
    private function getRaceStatsData($clubId): array
    {
        $totalRaces = Race::where('organizer_id', $clubId)->count();
        $activeRaces = Race::where('organizer_id', $clubId)
            ->where('status', 'in_progress')
            ->count();
        $completedRaces = Race::where('organizer_id', $clubId)
            ->where('status', 'finished')
            ->count();
        $scheduledRaces = Race::where('organizer_id', $clubId)
            ->where('status', 'upcoming')
            ->count();
        $cancelledRaces = Race::where('organizer_id', $clubId)
            ->where('status', 'cancelled')
            ->count();

        $averageParticipation = $this->calculateAverageParticipation($clubId);
        $successRate = $this->calculateRaceSuccessRate($clubId);

        $racesByMonth = $this->getRacesByMonth($clubId);
        $racesByType = $this->getRacesByType($clubId);
        $topPerformers = $this->getTopPerformers($clubId);

        return [
            'totalRaces' => $totalRaces,
            'activeRaces' => $activeRaces,
            'completedRaces' => $completedRaces,
            'scheduledRaces' => $scheduledRaces,
            'cancelledRaces' => $cancelledRaces,
            'averageParticipation' => $averageParticipation,
            'successRate' => $successRate,
            'racesByMonth' => $racesByMonth,
            'racesByType' => $racesByType,
            'topPerformers' => $topPerformers,
        ];
    }

    /**
     * Helper: Get pigeon statistics data
     */
    private function getPigeonStatsData($clubId): array
    {
        // Get club owner IDs (club members)
        $clubMemberIds = User::where('club_id', $clubId)->pluck('id');

        $totalPigeons = Pigeon::whereIn('owner_id', $clubMemberIds)->count();
        $activePigeons = Pigeon::whereIn('owner_id', $clubMemberIds)
            ->where('status', 'active')
            ->count();
        $retiredPigeons = Pigeon::whereIn('owner_id', $clubMemberIds)
            ->where('status', 'retired')
            ->count();
        $newPigeonsThisMonth = Pigeon::whereIn('owner_id', $clubMemberIds)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $averagePerformance = $this->calculateAveragePigeonPerformance($clubMemberIds);

        $pigeonsByBreed = $this->getPigeonsByBreed($clubMemberIds);
        $pigeonsByAge = $this->getPigeonsByAge($clubMemberIds);
        $topPigeons = $this->getTopPigeons($clubMemberIds);

        return [
            'totalPigeons' => $totalPigeons,
            'activePigeons' => $activePigeons,
            'retiredPigeons' => $retiredPigeons,
            'newPigeonsThisMonth' => $newPigeonsThisMonth,
            'averagePerformance' => $averagePerformance,
            'pigeonsByBreed' => $pigeonsByBreed,
            'pigeonsByAge' => $pigeonsByAge,
            'topPigeons' => $topPigeons,
        ];
    }

    /**
     * Helper: Get revenue statistics data
     */
    private function getRevenueStatsData($clubId): array
    {
        $totalRevenue = Payment::where('club_id', $clubId)
            ->where('status', 'completed')
            ->sum('amount');

        $paidSubscriptions = Payment::where('club_id', $clubId)
            ->where('status', 'completed')
            ->where('type', 'subscription')
            ->sum('amount');

        $pendingPayments = Payment::where('club_id', $clubId)
            ->where('status', 'pending')
            ->sum('amount');

        $monthlyRevenue = Payment::where('club_id', $clubId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $yearlyRevenue = Payment::where('club_id', $clubId)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->startOfYear())
            ->sum('amount');

        $revenueByMonth = $this->getRevenueByMonth($clubId);
        $revenueByType = $this->getRevenueByType($clubId);
        $pendingPaymentsList = $this->getPendingPaymentsList($clubId);

        return [
            'totalRevenue' => (float) $totalRevenue,
            'paidSubscriptions' => (float) $paidSubscriptions,
            'pendingPayments' => (float) $pendingPayments,
            'monthlyRevenue' => (float) $monthlyRevenue,
            'yearlyRevenue' => (float) $yearlyRevenue,
            'revenueByMonth' => $revenueByMonth,
            'revenueByType' => $revenueByType,
            'pendingPaymentsList' => $pendingPaymentsList,
        ];
    }

    /**
     * Helper functions for statistics calculation
     */

    private function calculateMembershipRenewalRate($clubId): float
    {
        $totalMembers = User::where('club_id', $clubId)->count();
        if ($totalMembers == 0) return 0;

        $renewedThisYear = Subscription::whereHas('user', function ($q) use ($clubId) {
            $q->where('club_id', $clubId);
        })->where('created_at', '>=', now()->startOfYear())->count();

        return ($renewedThisYear / $totalMembers) * 100;
    }

    private function getMembersByGovernorate($clubId): array
    {
        return DB::table('users')
            ->where('club_id', $clubId)
            ->select('metadata->governorate as governorate')
            ->groupBy('metadata->governorate')
            ->selectRaw('COUNT(*) as count')
            ->pluck('count', 'governorate')
            ->toArray();
    }

    private function getMembersByAge($clubId): array
    {
        return [
            '18-25' => User::where('club_id', $clubId)
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) >= ?', [now()->year - 25])
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) <= ?', [now()->year - 18])
                ->count(),
            '26-35' => User::where('club_id', $clubId)
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) >= ?', [now()->year - 35])
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) <= ?', [now()->year - 26])
                ->count(),
            '36-45' => User::where('club_id', $clubId)
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) >= ?', [now()->year - 45])
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) <= ?', [now()->year - 36])
                ->count(),
            '46-55' => User::where('club_id', $clubId)
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) >= ?', [now()->year - 55])
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) <= ?', [now()->year - 46])
                ->count(),
            '56+' => User::where('club_id', $clubId)
                ->whereRaw('YEAR(FROM_UNIXTIME(metadata->\'$.birth_date\')) < ?', [now()->year - 56])
                ->count(),
        ];
    }

    private function calculateAverageParticipation($clubId): float
    {
        $races = Race::where('organizer_id', $clubId)
            ->where('status', 'finished')
            ->get();

        if ($races->isEmpty()) return 0;

        $totalParticipants = 0;
        $raceCount = 0;

        foreach ($races as $race) {
            $participants = DB::table('race_participants')
                ->where('race_id', $race->id)
                ->count();
            $totalParticipants += $participants;
            $raceCount++;
        }

        return $raceCount > 0 ? $totalParticipants / $raceCount : 0;
    }

    private function calculateRaceSuccessRate($clubId): float
    {
        $completedRaces = Race::where('organizer_id', $clubId)
            ->where('status', 'finished')
            ->count();

        if ($completedRaces == 0) return 0;

        $successfulRaces = Race::where('organizer_id', $clubId)
            ->where('status', 'finished')
            ->whereHas('results')
            ->count();

        return ($successfulRaces / $completedRaces) * 100;
    }

    private function getRacesByMonth($clubId): array
    {
        $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        $result = [];

        for ($i = 1; $i <= 12; $i++) {
            $count = Race::where('organizer_id', $clubId)
                ->whereMonth('created_at', $i)
                ->whereYear('created_at', now()->year)
                ->count();
            $result[$months[$i - 1]] = $count;
        }

        return $result;
    }

    private function getRacesByType($clubId): array
    {
        return Race::where('organizer_id', $clubId)
            ->select('type')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('type')
            ->pluck('count', 'type')
            ->toArray();
    }

    private function getTopPerformers($clubId): array
    {
        return DB::table('users')
            ->join('race_results', 'users.id', '=', 'race_results.racer_id')
            ->join('races', 'races.id', '=', 'race_results.race_id')
            ->where('races.organizer_id', $clubId)
            ->where('race_results.position', 1)
            ->select('users.first_name', 'users.last_name')
            ->selectRaw('COUNT(*) as wins')
            ->selectRaw('SUM(race_results.points) as points')
            ->groupBy('users.id')
            ->orderBy('wins', 'desc')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'name' => $r->first_name . ' ' . $r->last_name,
                'wins' => $r->wins,
                'points' => $r->points,
            ])
            ->toArray();
    }

    private function calculateAveragePigeonPerformance($clubMemberIds): float
    {
        $results = RaceResult::whereIn('racer_id', $clubMemberIds)->avg('position');
        return $results ? 100 - ($results / 100) : 0;
    }

    private function getPigeonsByBreed($clubMemberIds): array
    {
        return Pigeon::whereIn('owner_id', $clubMemberIds)
            ->select('breed')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('breed')
            ->pluck('count', 'breed')
            ->toArray();
    }

    private function getPigeonsByAge($clubMemberIds): array
    {
        return [
            'صغير (أقل من سنة)' => Pigeon::whereIn('owner_id', $clubMemberIds)
                ->where('birth_date', '>=', now()->subYear())
                ->count(),
            'شاب (1-3 سنوات)' => Pigeon::whereIn('owner_id', $clubMemberIds)
                ->where('birth_date', '>=', now()->subYears(3))
                ->where('birth_date', '<', now()->subYear())
                ->count(),
            'ناضج (3-6 سنوات)' => Pigeon::whereIn('owner_id', $clubMemberIds)
                ->where('birth_date', '>=', now()->subYears(6))
                ->where('birth_date', '<', now()->subYears(3))
                ->count(),
            'كبير (أكثر من 6 سنوات)' => Pigeon::whereIn('owner_id', $clubMemberIds)
                ->where('birth_date', '<', now()->subYears(6))
                ->count(),
        ];
    }

    private function getTopPigeons($clubMemberIds): array
    {
        return DB::table('pigeons')
            ->join('race_results', 'pigeons.id', '=', 'race_results.pigeon_id')
            ->whereIn('pigeons.owner_id', $clubMemberIds)
            ->select('pigeons.name', 'pigeons.owner_id')
            ->selectRaw('COUNT(*) as wins')
            ->selectRaw('AVG(race_results.speed) as speed')
            ->where('race_results.position', 1)
            ->groupBy('pigeons.id')
            ->orderBy('wins', 'desc')
            ->limit(3)
            ->get()
            ->map(fn ($r) => [
                'name' => $r->name,
                'owner' => User::find($r->owner_id)?->first_name ?? 'Unknown',
                'wins' => $r->wins,
                'speed' => round($r->speed, 1),
            ])
            ->toArray();
    }

    private function getRevenueByMonth($clubId): array
    {
        $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        $result = [];

        for ($i = 1; $i <= 12; $i++) {
            $revenue = Payment::where('club_id', $clubId)
                ->where('status', 'completed')
                ->whereMonth('created_at', $i)
                ->whereYear('created_at', now()->year)
                ->sum('amount');
            $result[$months[$i - 1]] = (float) $revenue;
        }

        return $result;
    }

    private function getRevenueByType($clubId): array
    {
        return Payment::where('club_id', $clubId)
            ->where('status', 'completed')
            ->select('type')
            ->selectRaw('SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($v) => (float) $v)
            ->toArray();
    }

    private function getPendingPaymentsList($clubId): array
    {
        return DB::table('payments')
            ->join('users', 'payments.user_id', '=', 'users.id')
            ->where('payments.club_id', $clubId)
            ->where('payments.status', 'pending')
            ->select('users.first_name', 'users.last_name', 'payments.amount', 'payments.due_date')
            ->orderBy('payments.due_date', 'asc')
            ->limit(10)
            ->get()
            ->map(fn ($p) => [
                'member' => $p->first_name . ' ' . $p->last_name,
                'amount' => (float) $p->amount,
                'dueDate' => $p->due_date,
            ])
            ->toArray();
    }
}
