<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Pigeon;
use App\Models\Race;
use App\Models\Training;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'nullable|string|in:racer,club,federation,company',
            'phone_number' => 'nullable|string|max:20',
            'avatar' => 'nullable|string',
            'status' => 'nullable|string|in:active,inactive,suspended,pending',
            'subscription_type' => 'nullable|string',
            'club_id' => 'nullable|string',
            'federation_id' => 'nullable|string',
            'metadata' => 'nullable|array',
        ]);

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role ?? 'racer',
            'phone_number' => $request->phone_number,
            'avatar' => $request->avatar,
            'status' => $request->status ?? 'active',
            'subscription_type' => $request->subscription_type,
            'club_id' => $request->club_id,
            'federation_id' => $request->federation_id,
            'metadata' => $request->metadata ? json_encode($request->metadata) : null,
        ]);

        // Automatically assign free plan to new users
        $this->assignFreePlanToUser($user);

        // Generate both API token and remember token
        $apiToken = $user->createToken('auth_token')->plainTextToken;
        $rememberToken = $user->createRememberToken();

        return response()->json([
            'access_token' => $apiToken,
            'remember_token' => $rememberToken,
            'token_type' => 'Bearer',
            'user' => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        // Generate both API token and remember token
        $apiToken = $user->createToken('auth_token')->plainTextToken;
        $rememberToken = $user->createRememberToken();

        return response()->json([
            'access_token' => $apiToken,
            'remember_token' => $rememberToken,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        
        if ($user) {
            // Revoke the current access token
            $user->currentAccessToken()->delete();
            
            // Clear the remember token
            $user->clearRememberToken();
        }

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function refresh(Request $request)
    {
        // TODO: Implement token refresh logic (optional)
    }

    /**
     * Validate a remember token and return user data
     */
    public function validateRememberToken(Request $request)
    {
        $request->validate([
            'remember_token' => 'required|string',
        ]);

        $user = User::where('remember_token', $request->remember_token)->first();

        if (!$user) {
            return response()->json(['message' => 'Invalid remember token'], 401);
        }

        // Generate new API token for the user
        $apiToken = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $apiToken,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    public function forgotPassword(Request $request)
    {
        // TODO: Implement forgot password logic
    }

    public function resetPassword(Request $request)
    {
        // TODO: Implement reset password logic
    }

    public function verifyEmail(Request $request)
    {
        // TODO: Implement email verification logic
    }

    /**
     * Get user statistics for profile page
     */
    public function getUserStatistics(Request $request)
    {
        $user = Auth::user();
        
        // Get statistics from related models
        $totalPigeons = Pigeon::where('owner_id', $user->id)->count();
        
        // Get race statistics (assuming user participates in races)
        $totalRaces = Race::whereHas('participants', function($query) use ($user) {
            $query->where('racer_id', $user->id);
        })->count();
        
        $totalWins = Race::whereHas('participants', function($query) use ($user) {
            $query->where('racer_id', $user->id);
        })->whereHas('results', function($query) use ($user) {
            $query->where('racer_id', $user->id)->where('position', 1);
        })->count();
        
        // Get training statistics
        $totalTrainings = Training::where('user_id', $user->id)->count();
        
        // Calculate win rate
        $winRate = $totalRaces > 0 ? ($totalWins / $totalRaces) * 100 : 0;
        
        // Mock additional statistics (these would come from actual race results)
        $averageSpeed = 45.5; // km/h
        $totalDistance = 1250.0; // km
        $currentRanking = 15; // position in leaderboard
        $totalPoints = 1250; // points earned
        
        return response()->json([
            'total_pigeons' => $totalPigeons,
            'total_races' => $totalRaces,
            'total_wins' => $totalWins,
            'total_trainings' => $totalTrainings,
            'win_rate' => round($winRate, 2),
            'average_speed' => $averageSpeed,
            'total_distance' => $totalDistance,
            'last_race_date' => null, // Would get from last race
            'current_ranking' => $currentRanking,
            'total_points' => $totalPoints,
        ]);
    }

    /**
     * Get user achievements
     */
    public function getUserAchievements(Request $request)
    {
        $user = Auth::user();
        
        // Mock achievements (these would come from actual achievement system)
        $achievements = [
            [
                'id' => '1',
                'title' => 'أول انتصار',
                'description' => 'فوز في أول سباق',
                'icon' => 'emoji_events',
                'color' => '#FF9800',
                'achieved_at' => now()->subDays(30)->toISOString(),
                'metadata' => null,
            ],
            [
                'id' => '2',
                'title' => 'متسابق نشط',
                'description' => 'مشاركة في 10 سباقات',
                'icon' => 'sports',
                'color' => '#4CAF50',
                'achieved_at' => now()->subDays(15)->toISOString(),
                'metadata' => null,
            ],
            [
                'id' => '3',
                'title' => 'مدرب محترف',
                'description' => 'إكمال 50 تدريب',
                'icon' => 'school',
                'color' => '#2196F3',
                'achieved_at' => now()->subDays(7)->toISOString(),
                'metadata' => null,
            ],
        ];
        
        return response()->json($achievements);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name' => 'sometimes|string|max:255',
            'phone_number' => 'sometimes|string|max:20',
            'avatar' => 'sometimes|string',
            'club_id' => 'sometimes|nullable|exists:clubs,id',
            'metadata' => 'sometimes|array',
        ]);

        $user->update($request->only([
            'first_name',
            'last_name', 
            'phone_number',
            'avatar',
            'club_id',
            'metadata'
        ]));

        // Load the updated user with club information
        $user->load('club');

        return response()->json($user);
    }

    /**
     * Get all clubs for dropdown selection
     */
    public function getClubs()
    {
        $clubs = \App\Models\Club::where('status', 'active')
            ->select('id', 'name', 'location')
            ->orderBy('name')
            ->get();

        return response()->json($clubs);
    }

    /**
     * Upload user avatar
     */
    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = Auth::user();
        
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = 'avatars/' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            
            $path = $file->storeAs('public', $filename);
            $avatarUrl = Storage::url($filename);
            
            $user->update(['avatar' => $avatarUrl]);
            
            return response()->json([
                'avatar_url' => $avatarUrl,
                'message' => 'Avatar uploaded successfully'
            ]);
        }

        return response()->json(['message' => 'No file uploaded'], 400);
    }

    /**
     * Change user password
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 400);
        }

        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        return response()->json(['message' => 'Password changed successfully']);
    }

    /**
     * Delete user account
     */
    public function deleteAccount(Request $request)
    {
        $request->validate([
            'password' => 'required',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Password is incorrect'], 400);
        }

        // Delete user's data (cascade should handle related records)
        $user->delete();

        return response()->json(['message' => 'Account deleted successfully']);
    }

    /**
     * Automatically assign free plan to a user
     */
    private function assignFreePlanToUser(User $user)
    {
        try {
            // Get the free plan for the user's role
            $freePlan = \App\Models\SubscriptionPlan::where('target_role', $user->role)
                ->where('monthly_price', '0.00')
                ->where('yearly_price', '0.00')
                ->first();

            if (!$freePlan) {
                \Log::warning("No free plan found for role: {$user->role}");
                return;
            }

            // Check if user already has a subscription
            $existingSubscription = \App\Models\Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($existingSubscription) {
                \Log::info("User {$user->id} already has an active subscription");
                return;
            }

            // Create free subscription
            $subscription = \App\Models\Subscription::create([
                'subscription_id' => 'free_' . $user->id . '_' . time(),
                'user_id' => $user->id,
                'user_type' => $user->role,
                'user_name' => $user->first_name . ' ' . $user->last_name,
                'plan_id' => $freePlan->id,
                'status' => \App\Models\Subscription::STATUS_ACTIVE,
                'type' => \App\Models\Subscription::TYPE_REGULAR,
                'start_date' => now(),
                'end_date' => now()->addYear(), // Free plan lasts 1 year
                'total_amount' => 0,
                'paid_amount' => 0,
                'remaining_amount' => 0,
                'currency' => $freePlan->currency,
                'auto_renewal' => true,
                'grace_period_days' => 0,
                'features' => $freePlan->features,
                'metadata' => $freePlan->permissions,
                'billing_cycle' => 'yearly',
                'billing_interval' => 1,
                'is_trial' => false,
                'trial_end_date' => null,
                'notes' => 'Automatically assigned free plan',
            ]);

            \Log::info("Free plan assigned to user {$user->id}: {$subscription->subscription_id}");
        } catch (\Exception $e) {
            \Log::error("Failed to assign free plan to user {$user->id}: " . $e->getMessage());
        }
    }
}
