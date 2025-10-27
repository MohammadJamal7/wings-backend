<?php

namespace App\Http\Controllers;

use App\Models\Pigeon;
use App\Http\Requests\StorePigeonRequest;
use App\Http\Requests\UpdatePigeonRequest;
use App\Http\Resources\PigeonResource;
use App\Http\Resources\PigeonCollection;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PigeonController extends Controller
{
    /**
     * Display a listing of pigeons.
     * 
     * @param Request $request
     * @return AnonymousResourceCollection
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Pigeon::with(['owner', 'club', 'father', 'mother']);

        // Apply filters
        if ($request->filled('owner_id')) {
            $query->byOwner($request->owner_id);
        }

        if ($request->filled('club_id')) {
            $query->byClub($request->club_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        if ($request->filled('breed')) {
            $query->where('breed', $request->breed);
        }

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginate results
        $perPage = min($request->get('per_page', 15), 100);
        $pigeons = $query->paginate($perPage);

        return PigeonResource::collection($pigeons);
    }

    /**
     * Store a newly created pigeon.
     * 
     * @param StorePigeonRequest $request
     * @return JsonResponse
     */
    public function store(StorePigeonRequest $request): JsonResponse
    {
        $validatedData = $request->validated();
        
        // Handle image upload if present
        if ($request->hasFile('image')) {
            $validatedData['image'] = $this->handleImageUpload($request->file('image'));
        }

        // Set owner_id to authenticated user if not provided (for authorization)
        if (!isset($validatedData['owner_id'])) {
            $validatedData['owner_id'] = Auth::id();
        }

        $pigeon = Pigeon::create($validatedData);
        $pigeon->load(['owner', 'club', 'father', 'mother']);

        return response()->json([
            'message' => 'Pigeon created successfully.',
            'data' => new PigeonResource($pigeon)
        ], 201);
    }

    /**
     * Display the specified pigeon.
     * 
     * @param Pigeon $pigeon
     * @return JsonResponse
     */
    public function show(Pigeon $pigeon): JsonResponse
    {
        $pigeon->load([
            'owner', 
            'club', 
            'father', 
            'mother', 
            'children',
            // 'raceResults.race',  // Commented until RaceResult model exists
            // 'trainingResults.training'  // Commented until TrainingResult model exists
        ]);

        return response()->json([
            'data' => new PigeonResource($pigeon)
        ]);
    }

    /**
     * Update the specified pigeon.
     * 
     * @param UpdatePigeonRequest $request
     * @param Pigeon $pigeon
     * @return JsonResponse
     */
    public function update(UpdatePigeonRequest $request, Pigeon $pigeon): JsonResponse
    {
        $validatedData = $request->validated();
        
        // Handle image upload if present
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($pigeon->image) {
                Storage::disk('public')->delete($pigeon->image);
            }
            $validatedData['image'] = $this->handleImageUpload($request->file('image'));
        }

        $pigeon->update($validatedData);
        $pigeon->load(['owner', 'club', 'father', 'mother']);

        return response()->json([
            'message' => 'Pigeon updated successfully.',
            'data' => new PigeonResource($pigeon)
        ]);
    }

    /**
     * Remove the specified pigeon.
     * 
     * @param Pigeon $pigeon
     * @return JsonResponse
     */
    public function destroy(Pigeon $pigeon): JsonResponse
    {
        // Delete image if exists
        if ($pigeon->image) {
            Storage::disk('public')->delete($pigeon->image);
        }

        $pigeon->delete();

        return response()->json([
            'message' => 'Pigeon deleted successfully.'
        ]);
    }

    /**
     * Get pigeon statistics for a specific pigeon.
     * 
     * @param Pigeon $pigeon
     * @return JsonResponse
     */
    public function stats(Pigeon $pigeon): JsonResponse
    {
        // For now, return basic stats until RaceResult model is implemented
        $stats = [
            'total_races' => 0, // $pigeon->raceResults()->count(),
            'wins' => 0, // $pigeon->raceResults()->where('position', 1)->count(),
            'podium_finishes' => 0, // $pigeon->raceResults()->whereIn('position', [1, 2, 3])->count(),
            'average_speed' => 0, // $pigeon->raceResults()->avg('speed') ?? 0,
            'best_speed' => 0, // $pigeon->raceResults()->max('speed') ?? 0,
            'total_distance' => 0, // $pigeon->raceResults()->sum('distance') ?? 0,
            'last_race_date' => null, // $pigeon->raceResults()->latest('created_at')->first()?->created_at,
            'ranking' => 0, // $this->calculateRanking($pigeon),
            'age_in_years' => $pigeon->age_in_years,
            'age_in_months' => $pigeon->age_in_months,
            'is_active' => $pigeon->is_active,
            'can_race' => $pigeon->can_race,
        ];

        return response()->json([
            'data' => $stats
        ]);
    }

    /**
     * Get pigeon race history.
     * 
     * @param Pigeon $pigeon
     * @param Request $request
     * @return JsonResponse
     */
    public function history(Pigeon $pigeon, Request $request): JsonResponse
    {
        // For now, return empty history until RaceResult model is implemented
        $results = [];
        
        return response()->json([
            'data' => $results,
            'current_page' => 1,
            'per_page' => $request->get('per_page', 15),
            'total' => 0,
            'last_page' => 1
        ]);
    }

    /**
     * Handle image upload.
     * 
     * @param \Illuminate\Http\UploadedFile $file
     * @return string
     */
    private function handleImageUpload($file): string
    {
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('pigeons', $filename, 'public');
        return $path;
    }

    /**
     * Calculate pigeon ranking (simplified implementation).
     * 
     * @param Pigeon $pigeon
     * @return int
     */
    private function calculateRanking(Pigeon $pigeon): int
    {
        // This is a simplified ranking calculation
        // In a real system, you might want a more sophisticated algorithm
        $totalRaces = $pigeon->raceResults()->count();
        $wins = $pigeon->raceResults()->where('position', 1)->count();
        $podiumFinishes = $pigeon->raceResults()->whereIn('position', [1, 2, 3])->count();
        
        if ($totalRaces === 0) {
            return 0;
        }
        
        $winRate = ($wins / $totalRaces) * 100;
        $podiumRate = ($podiumFinishes / $totalRaces) * 100;
        
        return (int) ($winRate * 0.6 + $podiumRate * 0.4);
    }
}
