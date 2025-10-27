<?php

namespace App\Http\Controllers;

use App\Models\Training;
use App\Models\TrainingResult;
use App\Models\Pigeon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TrainingController extends Controller
{
    /**
     * Display a listing of trainings.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Training::with(['results', 'user']);

        // Filter by user if not admin
        if (Auth::user()->role !== 'company') {
            $query->where('user_id', Auth::id());
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->where('scheduled_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->where('scheduled_date', '<=', $request->to_date);
        }

        // Search by name
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Sort
        $sortBy = $request->get('sort_by', 'scheduled_date');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $trainings = $query->paginate($perPage);

        return response()->json([
            'data' => $trainings->items(),
            'pagination' => [
                'current_page' => $trainings->currentPage(),
                'last_page' => $trainings->lastPage(),
                'per_page' => $trainings->perPage(),
                'total' => $trainings->total(),
            ]
        ]);
    }

    /**
     * Store a newly created training.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => ['required', 'string', Rule::in([
                Training::TYPE_SHORT,
                Training::TYPE_MEDIUM,
                Training::TYPE_LONG,
                Training::TYPE_ENDURANCE,
                Training::TYPE_SPEED
            ])],
            'status' => ['nullable', 'string', Rule::in([
                Training::STATUS_SCHEDULED,
                Training::STATUS_IN_PROGRESS,
                Training::STATUS_COMPLETED,
                Training::STATUS_CANCELLED
            ])],
            'scheduled_date' => 'required|date|after_or_equal:now',
            
            // Release point validation
            'release_point_name' => 'required|string|max:255',
            'release_point_latitude' => 'required|numeric|between:-90,90',
            'release_point_longitude' => 'required|numeric|between:-180,180',
            'release_point_description' => 'nullable|string',
            
            // Destination validation
            'destination_name' => 'required|string|max:255',
            'destination_latitude' => 'required|numeric|between:-90,90',
            'destination_longitude' => 'required|numeric|between:-180,180',
            'destination_description' => 'nullable|string',
            
            'distance' => 'required|numeric|min:0',
            'expected_duration' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
            'media_urls' => 'nullable|array',
            'media_urls.*' => 'string|url',
            'metadata' => 'nullable|array',
            'participating_pigeon_ids' => 'nullable|array',
            'participating_pigeon_ids.*' => 'exists:pigeons,id',
        ]);

        $training = Training::create([
            'name' => $request->name,
            'description' => $request->description,
            'type' => $request->type,
            'status' => $request->status ?? Training::STATUS_SCHEDULED,
            'scheduled_date' => $request->scheduled_date,
            'release_point_name' => $request->release_point_name,
            'release_point_latitude' => $request->release_point_latitude,
            'release_point_longitude' => $request->release_point_longitude,
            'release_point_description' => $request->release_point_description,
            'destination_name' => $request->destination_name,
            'destination_latitude' => $request->destination_latitude,
            'destination_longitude' => $request->destination_longitude,
            'destination_description' => $request->destination_description,
            'distance' => $request->distance,
            'expected_duration' => $request->expected_duration,
            'notes' => $request->notes,
            'media_urls' => $request->media_urls,
            'metadata' => $request->metadata,
            'user_id' => Auth::id(),
        ]);

        // Create training results for participating pigeons
        if ($request->has('participating_pigeon_ids')) {
            foreach ($request->participating_pigeon_ids as $pigeonId) {
                $pigeon = Pigeon::find($pigeonId);
                if ($pigeon) {
                    TrainingResult::create([
                        'training_id' => $training->id,
                        'pigeon_id' => $pigeonId,
                        'pigeon_name' => $pigeon->name,
                        'pigeon_ring_number' => $pigeon->ring_number,
                        'status' => TrainingResult::STATUS_MISSING,
                    ]);
                }
            }
        }

        return response()->json($training->load(['results', 'user']), 201);
    }

    /**
     * Display the specified training.
     */
    public function show(Training $training): JsonResponse
    {
        // Check authorization
        if ($training->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($training->load(['results.pigeon', 'user']));
    }

    /**
     * Update the specified training.
     */
    public function update(Request $request, Training $training): JsonResponse
    {
        // Check authorization
        if ($training->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Check if training can be edited
        if (!$training->canEdit()) {
            return response()->json(['message' => 'Training cannot be edited in current status'], 422);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'type' => ['sometimes', 'required', 'string', Rule::in([
                Training::TYPE_SHORT,
                Training::TYPE_MEDIUM,
                Training::TYPE_LONG,
                Training::TYPE_ENDURANCE,
                Training::TYPE_SPEED
            ])],
            'status' => ['sometimes', 'required', 'string', Rule::in([
                Training::STATUS_SCHEDULED,
                Training::STATUS_IN_PROGRESS,
                Training::STATUS_COMPLETED,
                Training::STATUS_CANCELLED
            ])],
            'scheduled_date' => 'sometimes|required|date',
            
            // Release point validation
            'release_point_name' => 'sometimes|required|string|max:255',
            'release_point_latitude' => 'sometimes|required|numeric|between:-90,90',
            'release_point_longitude' => 'sometimes|required|numeric|between:-180,180',
            'release_point_description' => 'nullable|string',
            
            // Destination validation
            'destination_name' => 'sometimes|required|string|max:255',
            'destination_latitude' => 'sometimes|required|numeric|between:-90,90',
            'destination_longitude' => 'sometimes|required|numeric|between:-180,180',
            'destination_description' => 'nullable|string',
            
            'distance' => 'sometimes|required|numeric|min:0',
            'expected_duration' => 'nullable|integer|min:1',
            'notes' => 'nullable|string',
            'media_urls' => 'nullable|array',
            'media_urls.*' => 'string|url',
            'metadata' => 'nullable|array',
        ]);

        $training->update($request->only([
            'name', 'description', 'type', 'status', 'scheduled_date',
            'release_point_name', 'release_point_latitude', 'release_point_longitude', 'release_point_description',
            'destination_name', 'destination_latitude', 'destination_longitude', 'destination_description',
            'distance', 'expected_duration', 'notes', 'media_urls', 'metadata'
        ]));

        return response()->json($training->load(['results', 'user']));
    }

    /**
     * Remove the specified training.
     */
    public function destroy(Training $training): JsonResponse
    {
        // Check authorization
        if ($training->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Check if training can be deleted
        if (!$training->canEdit()) {
            return response()->json(['message' => 'Training cannot be deleted in current status'], 422);
        }

        $training->delete();

        return response()->json(['message' => 'Training deleted successfully']);
    }

    /**
     * Get training results.
     */
    public function results(Training $training): JsonResponse
    {
        // Check authorization
        if ($training->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $results = $training->results()
            ->with('pigeon')
            ->orderBy('position', 'asc')
            ->orderBy('arrival_time', 'asc')
            ->get();

        return response()->json([
            'training_id' => $training->id,
            'results' => $results,
            'start_time' => $training->scheduled_date,
            'end_time' => $training->results()->max('arrival_time'),
            'notes' => $training->notes,
            'statistics' => [
                'total_participants' => $training->getTotalParticipants(),
                'arrived_count' => $training->getArrivedCount(),
                'missing_count' => $training->getMissingCount(),
                'arrival_rate' => $training->getArrivalRate(),
                'average_speed' => $training->getAverageSpeed(),
                'fastest_pigeon' => $training->getFastestPigeon(),
            ],
            'created_at' => $training->created_at,
            'updated_at' => $training->updated_at,
        ]);
    }

    /**
     * Save training results.
     */
    public function saveResults(Request $request, Training $training): JsonResponse
    {
        // Check authorization
        if ($training->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'results' => 'required|array',
            'results.*.pigeon_id' => 'required|exists:pigeons,id',
            'results.*.status' => ['required', 'string', Rule::in([
                TrainingResult::STATUS_ARRIVED,
                TrainingResult::STATUS_MISSING,
                TrainingResult::STATUS_LATE,
                TrainingResult::STATUS_INJURED,
                TrainingResult::STATUS_DISQUALIFIED
            ])],
            'results.*.arrival_time' => 'nullable|date',
            'results.*.release_time' => 'nullable|date',
            'results.*.speed' => 'nullable|numeric|min:0',
            'results.*.position' => 'nullable|integer|min:1',
            'results.*.notes' => 'nullable|string',
            'results.*.media_urls' => 'nullable|array',
            'results.*.media_urls.*' => 'string|url',
            'results.*.metadata' => 'nullable|array',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        // Update or create training results
        foreach ($request->results as $resultData) {
            $pigeon = Pigeon::find($resultData['pigeon_id']);
            if (!$pigeon) continue;

            TrainingResult::updateOrCreate(
                [
                    'training_id' => $training->id,
                    'pigeon_id' => $resultData['pigeon_id'],
                ],
                [
                    'pigeon_name' => $pigeon->name,
                    'pigeon_ring_number' => $pigeon->ring_number,
                    'status' => $resultData['status'],
                    'arrival_time' => $resultData['arrival_time'] ?? null,
                    'release_time' => $resultData['release_time'] ?? null,
                    'speed' => $resultData['speed'] ?? null,
                    'position' => $resultData['position'] ?? null,
                    'notes' => $resultData['notes'] ?? null,
                    'media_urls' => $resultData['media_urls'] ?? null,
                    'metadata' => $resultData['metadata'] ?? null,
                ]
            );
        }

        // Update training status to completed if all pigeons have results
        $totalPigeons = $training->results()->count();
        $completedResults = $training->results()
            ->whereIn('status', [
                TrainingResult::STATUS_ARRIVED,
                TrainingResult::STATUS_MISSING,
                TrainingResult::STATUS_LATE,
                TrainingResult::STATUS_INJURED,
                TrainingResult::STATUS_DISQUALIFIED
            ])
            ->count();

        if ($completedResults === $totalPigeons && $totalPigeons > 0) {
            $training->update(['status' => Training::STATUS_COMPLETED]);
        }

        return response()->json(['message' => 'Training results saved successfully']);
    }

    /**
     * Add pigeon to training.
     */
    public function addPigeon(Request $request, Training $training): JsonResponse
    {
        // Check authorization
        if ($training->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Check if training can be modified
        if (!$training->canEdit()) {
            return response()->json(['message' => 'Training cannot be modified in current status'], 422);
        }

        $request->validate([
            'pigeon_id' => 'required|exists:pigeons,id',
        ]);

        $pigeon = Pigeon::find($request->pigeon_id);

        // Check if pigeon already exists in training
        $existingResult = TrainingResult::where('training_id', $training->id)
            ->where('pigeon_id', $request->pigeon_id)
            ->first();

        if ($existingResult) {
            return response()->json(['message' => 'Pigeon already exists in training'], 422);
        }

        $result = TrainingResult::create([
            'training_id' => $training->id,
            'pigeon_id' => $request->pigeon_id,
            'pigeon_name' => $pigeon->name,
            'pigeon_ring_number' => $pigeon->ring_number,
            'status' => TrainingResult::STATUS_MISSING,
        ]);

        return response()->json($result, 201);
    }

    /**
     * Remove pigeon from training.
     */
    public function removePigeon(Request $request, Training $training): JsonResponse
    {
        // Check authorization
        if ($training->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Check if training can be modified
        if (!$training->canEdit()) {
            return response()->json(['message' => 'Training cannot be modified in current status'], 422);
        }

        $request->validate([
            'pigeon_id' => 'required|exists:pigeons,id',
        ]);

        $result = TrainingResult::where('training_id', $training->id)
            ->where('pigeon_id', $request->pigeon_id)
            ->first();

        if (!$result) {
            return response()->json(['message' => 'Pigeon not found in training'], 404);
        }

        $result->delete();

        return response()->json(['message' => 'Pigeon removed from training successfully']);
    }

    /**
     * Get training statistics.
     */
    public function statistics(Training $training): JsonResponse
    {
        // Check authorization
        if ($training->user_id !== Auth::id() && Auth::user()->role !== 'company') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'training_id' => $training->id,
            'total_participants' => $training->getTotalParticipants(),
            'arrived_count' => $training->getArrivedCount(),
            'missing_count' => $training->getMissingCount(),
            'late_count' => $training->results()->where('status', TrainingResult::STATUS_LATE)->count(),
            'injured_count' => $training->results()->where('status', TrainingResult::STATUS_INJURED)->count(),
            'disqualified_count' => $training->results()->where('status', TrainingResult::STATUS_DISQUALIFIED)->count(),
            'arrival_rate' => $training->getArrivalRate(),
            'average_speed' => $training->getAverageSpeed(),
            'fastest_pigeon' => $training->getFastestPigeon(),
            'distance_km' => $training->distance_km,
            'type' => $training->type,
            'status' => $training->status,
            'scheduled_date' => $training->scheduled_date,
        ]);
    }
}
