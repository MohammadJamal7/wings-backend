<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class CompanyProfileController extends Controller
{
    /**
     * Get company profile information
     */
    public function show(): JsonResponse
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Transform user data for company profile
            $profileData = $this->transformUserForProfile($user);

            return response()->json([
                'success' => true,
                'data' => $profileData,
                'message' => 'Company profile retrieved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching company profile: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update company profile
     */
    public function update(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $validator = Validator::make($request->all(), [
                'first_name' => 'sometimes|string|max:255',
                'last_name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|max:255|unique:users,email,' . $user->id,
                'phone_number' => 'sometimes|string|max:20',
                'address' => 'sometimes|string|max:500',
                'website' => 'sometimes|url|max:255',
                'tax_number' => 'sometimes|string|max:50',
                'commercial_register' => 'sometimes|string|max:50',
                'founded_year' => 'sometimes|string|nullable',
                'employees_count' => 'sometimes|string|nullable',
                'description' => 'sometimes|string|max:1000',
                'avatar' => 'sometimes|string|max:500',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Update user data
            $updateData = $request->only([
                'first_name', 'last_name', 'email', 'phone_number', 
                'address', 'website', 'tax_number', 'commercial_register',
                'description', 'avatar'
            ]);

            // Handle integer fields separately
            if ($request->has('founded_year') && $request->founded_year !== null && $request->founded_year !== '') {
                $updateData['founded_year'] = (int) $request->founded_year;
            } elseif ($request->has('founded_year') && ($request->founded_year === null || $request->founded_year === '')) {
                $updateData['founded_year'] = null;
            }

            if ($request->has('employees_count') && $request->employees_count !== null && $request->employees_count !== '') {
                $updateData['employees_count'] = (int) $request->employees_count;
            } elseif ($request->has('employees_count') && ($request->employees_count === null || $request->employees_count === '')) {
                $updateData['employees_count'] = null;
            }

            $user->update($updateData);

            return response()->json([
                'success' => true,
                'data' => $this->transformUserForProfile($user->fresh()),
                'message' => 'Company profile updated successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating company profile: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $validator = Validator::make($request->all(), [
                'current_password' => 'required|string',
                'new_password' => 'required|string|min:8|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Verify current password
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ], 400);
            }

            // Update password
            $user->update([
                'password' => Hash::make($request->new_password)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error changing password: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error changing password',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload avatar
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $validator = Validator::make($request->all(), [
                'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Handle file upload
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $filename = time() . '_' . $user->id . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('avatars', $filename, 'public');
                
                $user->update(['avatar' => $path]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'avatar' => $user->avatar,
                    'avatar_url' => asset('storage/' . $user->avatar)
                ],
                'message' => 'Avatar uploaded successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error uploading avatar: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error uploading avatar',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get company statistics
     */
    public function statistics(): JsonResponse
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get company statistics
            $stats = [
                'total_clubs' => 0, // Will be implemented when club relationships are ready
                'total_users' => 0, // Will be implemented when user relationships are ready
                'total_devices' => 0, // Will be implemented when device relationships are ready
                'account_age' => $user->created_at ? $user->created_at->diffInDays(now()) : 0,
                'last_login' => $user->updated_at ? $user->updated_at->toISOString() : null,
                'subscription_status' => $user->subscription_type ?? 'free',
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Company statistics retrieved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching company statistics: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Transform user data for company profile
     */
    private function transformUserForProfile($user)
    {
        return [
            'id' => $user->id,
            'name' => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')),
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone_number,
            'address' => $user->address ?? '',
            'website' => $user->website ?? '',
            'tax_number' => $user->tax_number ?? '',
            'commercial_register' => $user->commercial_register ?? '',
            'founded_year' => $user->founded_year,
            'employees_count' => $user->employees_count,
            'description' => $user->description ?? '',
            'avatar' => $user->avatar,
            'avatar_url' => $user->avatar ? asset('storage/' . $user->avatar) : null,
            'role' => $user->role,
            'status' => $user->status,
            'subscription_type' => $user->subscription_type,
            'created_at' => $user->created_at ? $user->created_at->toISOString() : null,
            'updated_at' => $user->updated_at ? $user->updated_at->toISOString() : null,
        ];
    }
}
