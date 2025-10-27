<?php

namespace App\Http\Controllers;

use App\Models\Club;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class CompanyClubController extends Controller
{
    /**
     * Get all clubs with filtering and pagination
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Club::with(['federation', 'members']);

            // Search by name or location
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('location', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Filter by status
            if ($request->has('status') && $request->status !== 'all') {
                $status = $request->status === 'active' ? 'active' : 'inactive';
                $query->where('status', $status);
            }

            // Filter by federation
            if ($request->has('federation_id') && $request->federation_id) {
                $query->where('federation_id', $request->federation_id);
            }

            // Sort options
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            
            switch ($sortBy) {
                case 'name':
                    $query->orderBy('name', $sortOrder);
                    break;
                case 'members_count':
                    $query->withCount('members')->orderBy('members_count', $sortOrder);
                    break;
                case 'created_at':
                default:
                    $query->orderBy('created_at', $sortOrder);
                    break;
            }

            // Pagination
            $perPage = $request->get('per_page', 20);
            $clubs = $query->paginate($perPage);

            // Transform data for frontend
            $transformedClubs = $clubs->getCollection()->map(function ($club) {
                return $this->transformClubForFlutter($club);
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'data' => $transformedClubs,
                    'current_page' => $clubs->currentPage(),
                    'last_page' => $clubs->lastPage(),
                    'per_page' => $clubs->perPage(),
                    'total' => $clubs->total(),
                ],
                'message' => 'Clubs retrieved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching clubs: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching clubs',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific club by ID
     */
    public function show(string $id): JsonResponse
    {
        try {
            $club = Club::with(['federation', 'members'])->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $this->transformClubForFlutter($club),
                'message' => 'Club retrieved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching club: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Club not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Create a new club
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'location' => 'required|string|max:255',
                'description' => 'nullable|string',
                'contact_phone' => 'nullable|string|max:20',
                'contact_email' => 'nullable|email|max:255',
                'website' => 'nullable|url|max:255',
                'address' => 'nullable|string|max:500',
                'federation_id' => 'nullable|exists:federations,id',
                'status' => 'nullable|in:active,inactive',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $club = Club::create([
                'name' => $request->name,
                'location' => $request->location,
                'description' => $request->description,
                'contact_phone' => $request->contact_phone,
                'contact_email' => $request->contact_email,
                'website' => $request->website,
                'address' => $request->address,
                'federation_id' => $request->federation_id,
                'status' => $request->get('status', 'active'),
                'created_by' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'data' => $this->transformClubForFlutter($club),
                'message' => 'Club created successfully'
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error creating club: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error creating club',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a club
     */
    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $club = Club::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'location' => 'sometimes|string|max:255',
                'description' => 'nullable|string',
                'contact_phone' => 'nullable|string|max:20',
                'contact_email' => 'nullable|email|max:255',
                'website' => 'nullable|url|max:255',
                'address' => 'nullable|string|max:500',
                'federation_id' => 'nullable|exists:federations,id',
                'status' => 'nullable|in:active,inactive',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $club->update($request->only([
                'name', 'location', 'description', 'contact_phone', 'contact_email', 
                'website', 'address', 'federation_id', 'status'
            ]));

            return response()->json([
                'success' => true,
                'data' => $this->transformClubForFlutter($club->fresh()),
                'message' => 'Club updated successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating club: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating club',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a club
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $club = Club::findOrFail($id);
            $club->delete();

            return response()->json([
                'success' => true,
                'message' => 'Club deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting club: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error deleting club',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle club status
     */
    public function toggleStatus(string $id): JsonResponse
    {
        try {
            $club = Club::findOrFail($id);
            $newStatus = $club->status === 'active' ? 'inactive' : 'active';
            $club->update(['status' => $newStatus]);

            return response()->json([
                'success' => true,
                'data' => $this->transformClubForFlutter($club->fresh()),
                'message' => 'Club status updated successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error toggling club status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating club status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get club statistics
     */
    public function statistics(): JsonResponse
    {
        try {
            $stats = [
                'total_clubs' => Club::count(),
                'active_clubs' => Club::where('status', 'active')->count(),
                'inactive_clubs' => Club::where('status', 'inactive')->count(),
                'total_members' => Club::sum('members_count'),
                'clubs_by_location' => Club::selectRaw('location, COUNT(*) as count')
                    ->groupBy('location')
                    ->get(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Club statistics retrieved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching club statistics: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Transform club data for Flutter
     */
    private function transformClubForFlutter($club)
    {
        return [
            'id' => $club->id,
            'name' => $club->name,
            'location' => $club->location,
            'description' => $club->description,
            'phone' => $club->contact_phone,
            'email' => $club->contact_email,
            'website' => $club->website ?? '',
            'address' => $club->address,
            'is_active' => $club->status === 'active',
            'members_count' => $club->members_count ?? 0,
            'federation' => $club->federation ? [
                'id' => $club->federation->id,
                'name' => $club->federation->name,
            ] : null,
            'created_at' => $club->created_at ? $club->created_at->toISOString() : null,
            'updated_at' => $club->updated_at ? $club->updated_at->toISOString() : null,
            'contact_info' => [
                'phone' => $club->contact_phone,
                'email' => $club->contact_email,
                'website' => $club->website ?? '',
                'address' => $club->address,
            ],
            'manager' => [
                'name' => $club->president ?? 'غير محدد',
                'phone' => $club->contact_phone ?? '',
                'email' => $club->contact_email ?? '',
            ],
        ];
    }
}
