<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Club;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Controller for managing club members
 */
class ClubMemberController extends Controller
{
    /**
     * Get all members of the authenticated user's club
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            // Build query
            $query = User::where('club_id', $club->id)
                ->where('role', 'racer')
                ->with(['pigeons', 'races', 'subscriptions']);

            // Search
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('membership_number', 'like', "%{$search}%");
                });
            }

            // Filter by status
            if ($request->has('status') && !empty($request->status)) {
                $query->where('status', $request->status);
            }

            // Filter by membership type
            if ($request->has('membership_type') && !empty($request->membership_type)) {
                $query->where('membership_type', $request->membership_type);
            }

            // Filter by payment status
            if ($request->has('payment_status') && !empty($request->payment_status)) {
                $query->where('payment_status', $request->payment_status);
            }

            // Filter by governorate
            if ($request->has('governorate') && !empty($request->governorate)) {
                $query->where('governorate', $request->governorate);
            }

            // Sort
            $sortBy = $request->get('sort_by', 'name');
            $sortOrder = $request->get('sort_order', 'asc');
            $query->orderBy($sortBy, $sortOrder);

            // Paginate
            $limit = min($request->get('limit', 50), 100);
            $members = $query->paginate($limit);

            return response()->json([
                'success' => true,
                'data' => $members->items(),
                'pagination' => [
                    'total' => $members->total(),
                    'per_page' => $members->perPage(),
                    'current_page' => $members->currentPage(),
                    'last_page' => $members->lastPage(),
                    'from' => $members->firstItem(),
                    'to' => $members->lastItem(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب الأعضاء',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific member
     */
    public function show(string $memberId): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            $member = User::where('id', $memberId)
                ->where('club_id', $club->id)
                ->where('role', 'racer')
                ->with(['pigeons', 'races', 'subscriptions', 'devices'])
                ->firstOrFail();

            // Calculate member statistics
            $stats = [
                'total_races' => $member->races()->count(),
                'won_races' => $member->races()
                    ->whereHas('results', function ($q) use ($member) {
                        $q->where('user_id', $member->id)->where('position', 1);
                    })->count(),
                'active_pigeons' => $member->pigeons()->where('status', 'active')->count(),
                'total_pigeons' => $member->pigeons()->count(),
                'membership_days' => $member->created_at ? now()->diffInDays($member->created_at) : 0,
                'performance_score' => $this->calculatePerformanceScore($member),
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'phone' => $member->phone,
                    'membership_number' => $member->membership_number,
                    'status' => $member->status,
                    'membership_type' => $member->membership_type,
                    'payment_status' => $member->payment_status,
                    'join_date' => $member->created_at,
                    'membership_expiry_date' => $member->membership_expiry_date,
                    'governorate' => $member->governorate,
                    'city' => $member->city,
                    'address' => $member->address,
                    'national_id' => $member->national_id,
                    'birth_date' => $member->birth_date,
                    'profile_image_url' => $member->profile_image_url,
                    'emergency_contact' => $member->emergency_contact,
                    'emergency_phone' => $member->emergency_phone,
                    'statistics' => $stats,
                    'pigeons' => $member->pigeons()->select('id', 'name', 'breed', 'age', 'status')->get(),
                    'recent_races' => $member->races()
                        ->latest('date')
                        ->take(5)
                        ->select('id', 'name', 'date', 'status')
                        ->get(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب بيانات العضو',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new club member
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            // Validation
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'phone' => 'required|string|unique:users,phone',
                'password' => 'required|string|min:8',
                'membership_type' => 'required|in:basic,standard,premium',
                'governorate' => 'nullable|string',
                'city' => 'nullable|string',
                'national_id' => 'nullable|string|unique:users,national_id',
                'birth_date' => 'nullable|date',
                'address' => 'nullable|string',
                'emergency_contact' => 'nullable|string',
                'emergency_phone' => 'nullable|string',
            ]);

            // Create user
            $membership_number = 'MEM-' . strtoupper($club->code ?? 'CLUB') . '-' . str_pad(
                User::where('club_id', $club->id)->count() + 1,
                5,
                '0',
                STR_PAD_LEFT
            );

            $member = new User();
            $member->fill($validated);
            $member->club_id = $club->id;
            $member->role = 'racer';
            $member->membership_number = $membership_number;
            $member->status = 'active';
            $member->payment_status = 'pending';
            $member->password = bcrypt($validated['password']);
            $member->save();

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة العضو بنجاح',
                'data' => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'membership_number' => $member->membership_number,
                ]
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في إضافة العضو',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a club member
     */
    public function update(Request $request, string $memberId): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            $member = User::where('id', $memberId)
                ->where('club_id', $club->id)
                ->where('role', 'racer')
                ->firstOrFail();

            // Validation
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:users,email,' . $memberId,
                'phone' => 'sometimes|string|unique:users,phone,' . $memberId,
                'membership_type' => 'sometimes|in:basic,standard,premium',
                'governorate' => 'nullable|string',
                'city' => 'nullable|string',
                'national_id' => 'nullable|string|unique:users,national_id,' . $memberId,
                'birth_date' => 'nullable|date',
                'address' => 'nullable|string',
                'emergency_contact' => 'nullable|string',
                'emergency_phone' => 'nullable|string',
                'membership_expiry_date' => 'nullable|date',
            ]);

            $member->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث بيانات العضو بنجاح',
                'data' => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في تحديث بيانات العضو',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a club member
     */
    public function destroy(string $memberId): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            $member = User::where('id', $memberId)
                ->where('club_id', $club->id)
                ->where('role', 'racer')
                ->firstOrFail();

            // Soft delete or mark as inactive
            $member->status = 'inactive';
            $member->save();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف العضو بنجاح'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في حذف العضو',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Change member status (active/inactive/suspended)
     */
    public function changeStatus(Request $request, string $memberId): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            $validated = $request->validate([
                'status' => 'required|in:active,inactive,suspended',
                'suspension_reason' => 'required_if:status,suspended|string',
            ]);

            $member = User::where('id', $memberId)
                ->where('club_id', $club->id)
                ->where('role', 'racer')
                ->firstOrFail();

            $member->status = $validated['status'];
            if ($validated['status'] === 'suspended') {
                $member->suspension_reason = $validated['suspension_reason'] ?? null;
                $member->suspension_date = now();
            }
            $member->save();

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث حالة العضو بنجاح',
                'data' => [
                    'id' => $member->id,
                    'status' => $member->status,
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في تحديث حالة العضو',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update member payment status
     */
    public function updatePaymentStatus(Request $request, string $memberId): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            $validated = $request->validate([
                'payment_status' => 'required|in:pending,paid,overdue,failed',
            ]);

            $member = User::where('id', $memberId)
                ->where('club_id', $club->id)
                ->where('role', 'racer')
                ->firstOrFail();

            $member->payment_status = $validated['payment_status'];
            $member->save();

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث حالة الدفع بنجاح',
                'data' => [
                    'id' => $member->id,
                    'payment_status' => $member->payment_status,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في تحديث حالة الدفع',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get member statistics
     */
    public function getStatistics(string $memberId): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            $member = User::where('id', $memberId)
                ->where('club_id', $club->id)
                ->where('role', 'racer')
                ->firstOrFail();

            $stats = [
                'total_races' => $member->races()->count(),
                'won_races' => $member->races()
                    ->whereHas('results', function ($q) use ($member) {
                        $q->where('user_id', $member->id)->where('position', 1);
                    })->count(),
                'active_pigeons' => $member->pigeons()->where('status', 'active')->count(),
                'total_pigeons' => $member->pigeons()->count(),
                'membership_days' => $member->created_at ? now()->diffInDays($member->created_at) : 0,
                'performance_score' => $this->calculatePerformanceScore($member),
                'average_race_position' => $this->calculateAverageRacePosition($member),
                'total_distance_km' => $member->races()->sum('distance') ?? 0,
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب إحصائيات العضو',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get club members overview (summary stats)
     */
    public function getOverview(): JsonResponse
    {
        try {
            $club = Auth::user()->club;

            if (!$club) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا ينتمي المستخدم إلى أي نادي'
                ], 404);
            }

            $totalMembers = User::where('club_id', $club->id)->where('role', 'racer')->count();
            $activeMembers = User::where('club_id', $club->id)
                ->where('role', 'racer')
                ->where('status', 'active')
                ->count();
            $paidMembers = User::where('club_id', $club->id)
                ->where('role', 'racer')
                ->where('payment_status', 'paid')
                ->count();
            $suspendedMembers = User::where('club_id', $club->id)
                ->where('role', 'racer')
                ->where('status', 'suspended')
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_members' => $totalMembers,
                    'active_members' => $activeMembers,
                    'inactive_members' => $totalMembers - $activeMembers,
                    'paid_members' => $paidMembers,
                    'unpaid_members' => $totalMembers - $paidMembers,
                    'suspended_members' => $suspendedMembers,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في جلب ملخص الأعضاء',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate performance score for a member
     */
    private function calculatePerformanceScore(User $member): float
    {
        $totalRaces = $member->races()->count();
        if ($totalRaces === 0) return 0.0;

        $wonRaces = $member->races()
            ->whereHas('results', function ($q) use ($member) {
                $q->where('user_id', $member->id)->where('position', 1);
            })->count();

        $winRate = ($wonRaces / $totalRaces) * 100;
        $avgPosition = $this->calculateAverageRacePosition($member);

        // Formula: (win_rate * 0.6 + (1 - avg_position/50) * 0.4) * 100
        $score = ($winRate * 0.6) + ((1 - ($avgPosition / 50)) * 40);
        return round(max(0, min(100, $score)), 2);
    }

    /**
     * Calculate average race position for a member
     */
    private function calculateAverageRacePosition(User $member): float
    {
        $positions = $member->races()
            ->join('race_results', 'races.id', '=', 'race_results.race_id')
            ->where('race_results.user_id', $member->id)
            ->pluck('race_results.position')
            ->avg();

        return $positions ?? 0;
    }
}
