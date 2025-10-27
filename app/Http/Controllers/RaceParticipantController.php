<?php

namespace App\Http\Controllers;

use App\Models\Race;
use App\Models\RaceParticipant;
use App\Models\RaceResult;
use App\Models\Pigeon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class RaceParticipantController extends Controller
{
    /**
     * Get all participants for a specific race with advanced filtering and pagination.
     */
    public function index(Request $request, string $raceId): JsonResponse
    {
        $race = Race::findOrFail($raceId);
        
        // Check if user has permission to view participants
        $user = Auth::user();
        if (!$this->canViewParticipants($race, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view race participants'
            ], 403);
        }

        $query = RaceParticipant::where('race_id', $raceId)
            ->with(['racer', 'pigeon', 'result']);

        // Apply filters
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'paid':
                    $query->where('is_paid', true);
                    break;
                case 'unpaid':
                    $query->where('is_paid', false);
                    break;
                case 'completed':
                    $query->whereHas('result', function ($q) {
                        $q->where('is_disqualified', false);
                    });
                    break;
                case 'disqualified':
                    $query->whereHas('result', function ($q) {
                        $q->where('is_disqualified', true);
                    });
                    break;
            }
        }

        if ($request->filled('racer_id')) {
            $query->where('racer_id', $request->racer_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('pigeon_name', 'like', "%{$search}%")
                  ->orWhere('pigeon_ring_number', 'like', "%{$search}%")
                  ->orWhereHas('racer', function ($racerQuery) use ($search) {
                      $racerQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'registration_date');
        $sortOrder = $request->get('sort_order', 'desc');
        
        switch ($sortBy) {
            case 'position':
                $query->leftJoin('race_results', 'race_participants.id', '=', 'race_results.participant_id')
                      ->orderBy('race_results.position', $sortOrder)
                      ->select('race_participants.*');
                break;
            case 'arrival_time':
                $query->leftJoin('race_results', 'race_participants.id', '=', 'race_results.participant_id')
                      ->orderBy('race_results.arrival_time', $sortOrder)
                      ->select('race_participants.*');
                break;
            case 'speed':
                $query->leftJoin('race_results', 'race_participants.id', '=', 'race_results.participant_id')
                      ->orderBy('race_results.speed', $sortOrder)
                      ->select('race_participants.*');
                break;
            default:
                $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = min($request->get('per_page', 20), 100);
        $participants = $query->paginate($perPage);

        // Transform data for Flutter
        $transformedParticipants = $participants->getCollection()->map(function ($participant) {
            return $this->transformParticipantForFlutter($participant);
        });

        return response()->json([
            'success' => true,
            'data' => [
                'participants' => $transformedParticipants,
                'pagination' => [
                    'current_page' => $participants->currentPage(),
                    'last_page' => $participants->lastPage(),
                    'per_page' => $participants->perPage(),
                    'total' => $participants->total(),
                    'from' => $participants->firstItem(),
                    'to' => $participants->lastItem(),
                ],
                'race_info' => [
                    'id' => $race->id,
                    'name' => $race->name,
                    'status' => $race->status,
                    'total_participants' => $race->participants()->count(),
                    'max_participants' => $race->max_participants,
                ]
            ],
            'message' => 'Race participants retrieved successfully'
        ]);
    }

    /**
     * Register a pigeon for a race.
     */
    public function register(Request $request, string $raceId): JsonResponse
    {
        $race = Race::findOrFail($raceId);
        $user = Auth::user();

        // Validate request
        $validator = Validator::make($request->all(), [
            'pigeon_id' => 'required|exists:pigeons,id',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $pigeon = Pigeon::findOrFail($request->pigeon_id);

        // Check if pigeon belongs to user
        if ($pigeon->owner_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Pigeon does not belong to you'
            ], 403);
        }

        // Check if pigeon is active and can race
        if (!$pigeon->can_race) {
            return response()->json([
                'success' => false,
                'message' => 'Pigeon is not eligible for racing'
            ], 400);
        }

        // Check if race allows registration
        if (!$race->canRegister()) {
            return response()->json([
                'success' => false,
                'message' => 'Race registration is closed or race is full'
            ], 400);
        }

        // Check if user already registered this pigeon
        $existingParticipation = RaceParticipant::where('race_id', $race->id)
            ->where('racer_id', $user->id)
            ->where('pigeon_id', $pigeon->id)
            ->first();

        if ($existingParticipation) {
            return response()->json([
                'success' => false,
                'message' => 'You have already registered this pigeon for this race'
            ], 400);
        }

        // Check if user has reached maximum registrations for this race
        $userParticipations = RaceParticipant::where('race_id', $race->id)
            ->where('racer_id', $user->id)
            ->count();

        $maxPerRacer = $race->metadata['max_pigeons_per_racer'] ?? 3;
        if ($userParticipations >= $maxPerRacer) {
            return response()->json([
                'success' => false,
                'message' => "You can only register up to {$maxPerRacer} pigeons for this race"
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Create participation
            $participant = RaceParticipant::create([
                'race_id' => $race->id,
                'racer_id' => $user->id,
                'pigeon_id' => $pigeon->id,
                'pigeon_name' => $pigeon->name,
                'pigeon_ring_number' => $pigeon->ring_number,
                'registration_date' => now(),
                'is_paid' => $race->entry_fee == 0, // Auto-pay if no entry fee
                'notes' => $request->notes,
            ]);

            // Update race participant count
            $race->increment('participant_progress', 1);

            // If race is now full, close registration
            if ($race->participants()->count() >= $race->max_participants) {
                $race->update(['status' => Race::STATUS_REGISTRATION_CLOSED]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => $this->transformParticipantForFlutter($participant->load(['racer', 'pigeon'])),
                'message' => 'Successfully registered for race'
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to register for race: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Unregister a pigeon from a race.
     */
    public function unregister(Request $request, string $raceId): JsonResponse
    {
        $race = Race::findOrFail($raceId);
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'pigeon_id' => 'required|exists:pigeons,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $participant = RaceParticipant::where('race_id', $race->id)
            ->where('racer_id', $user->id)
            ->where('pigeon_id', $request->pigeon_id)
            ->first();

        if (!$participant) {
            return response()->json([
                'success' => false,
                'message' => 'You are not registered for this race with this pigeon'
            ], 404);
        }

        // Check if race has already started
        if ($race->isInProgress() || $race->isFinished()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot unregister from a race that has started or finished'
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Delete any existing results for this participant
            RaceResult::where('participant_id', $participant->id)->delete();
            
            // Delete the participant
            $participant->delete();

            // Update race participant count
            $race->decrement('participant_progress', 1);

            // If race was full and now has space, reopen registration
            if ($race->status === Race::STATUS_REGISTRATION_CLOSED && 
                $race->participants()->count() < $race->max_participants) {
                $race->update(['status' => Race::STATUS_REGISTRATION_OPEN]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Successfully unregistered from race'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to unregister from race: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get participant details with full information.
     */
    public function show(string $raceId, string $participantId): JsonResponse
    {
        $participant = RaceParticipant::with(['race', 'racer', 'pigeon', 'result'])
            ->where('race_id', $raceId)
            ->findOrFail($participantId);

        $user = Auth::user();
        
        // Check if user can view this participant
        if (!$this->canViewParticipant($participant, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this participant'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->transformParticipantForFlutter($participant),
            'message' => 'Participant details retrieved successfully'
        ]);
    }

    /**
     * Update participant information (admin/organizer only).
     */
    public function update(Request $request, string $raceId, string $participantId): JsonResponse
    {
        $participant = RaceParticipant::where('race_id', $raceId)->findOrFail($participantId);
        $user = Auth::user();

        // Check if user can update this participant
        if (!$this->canUpdateParticipant($participant, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this participant'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'is_paid' => 'boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $participant->update($request->only(['is_paid', 'notes']));

        return response()->json([
            'success' => true,
            'data' => $this->transformParticipantForFlutter($participant->load(['racer', 'pigeon', 'result'])),
            'message' => 'Participant updated successfully'
        ]);
    }

    /**
     * Remove a participant from a race (admin/organizer only).
     */
    public function destroy(string $raceId, string $participantId): JsonResponse
    {
        $participant = RaceParticipant::where('race_id', $raceId)->findOrFail($participantId);
        $user = Auth::user();

        // Check if user can remove this participant
        if (!$this->canRemoveParticipant($participant, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to remove this participant'
            ], 403);
        }

        DB::beginTransaction();
        try {
            // Delete any existing results
            RaceResult::where('participant_id', $participant->id)->delete();
            
            // Delete the participant
            $participant->delete();

            // Update race participant count
            $participant->race->decrement('participant_progress', 1);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Participant removed successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove participant: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get race statistics and analytics.
     */
    public function statistics(string $raceId): JsonResponse
    {
        $race = Race::findOrFail($raceId);
        $user = Auth::user();

        if (!$this->canViewParticipants($race, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view race statistics'
            ], 403);
        }

        $participants = $race->participants()->with(['racer', 'pigeon', 'result'])->get();
        $results = $race->results()->with(['participant.racer', 'participant.pigeon'])->get();

        $statistics = [
            'total_participants' => $participants->count(),
            'paid_participants' => $participants->where('is_paid', true)->count(),
            'unpaid_participants' => $participants->where('is_paid', false)->count(),
            'completed_participants' => $results->where('is_disqualified', false)->count(),
            'disqualified_participants' => $results->where('is_disqualified', true)->count(),
            'pending_participants' => $participants->count() - $results->count(),
            'registration_rate' => $race->max_participants > 0 ? 
                round(($participants->count() / $race->max_participants) * 100, 2) : 0,
            'payment_rate' => $participants->count() > 0 ? 
                round(($participants->where('is_paid', true)->count() / $participants->count()) * 100, 2) : 0,
            'completion_rate' => $participants->count() > 0 ? 
                round(($results->where('is_disqualified', false)->count() / $participants->count()) * 100, 2) : 0,
        ];

        // Age distribution of pigeons
        $ageDistribution = $participants->groupBy(function ($participant) {
            $age = $participant->pigeon->age_in_months;
            if ($age < 12) return '0-1 year';
            if ($age < 24) return '1-2 years';
            if ($age < 36) return '2-3 years';
            return '3+ years';
        })->map->count();

        // Breed distribution
        $breedDistribution = $participants->groupBy('pigeon.breed')->map->count();

        // Gender distribution
        $genderDistribution = $participants->groupBy('pigeon.gender')->map->count();

        // Top performers (if race is finished)
        $topPerformers = [];
        if ($race->isFinished() && $results->isNotEmpty()) {
            $topPerformers = $results->where('is_disqualified', false)
                ->sortBy('position')
                ->take(10)
                ->map(function ($result) {
                    return [
                        'position' => $result->position,
                        'racer_name' => $result->participant->racer->fullName,
                        'pigeon_name' => $result->participant->pigeon->name,
                        'arrival_time' => $result->arrival_time?->format('H:i:s'),
                        'speed' => $result->speed_kmh,
                    ];
                });
        }

        return response()->json([
            'success' => true,
            'data' => [
                'race_info' => [
                    'id' => $race->id,
                    'name' => $race->name,
                    'status' => $race->status,
                    'race_date' => $race->race_date,
                    'distance' => $race->distance_km,
                ],
                'statistics' => $statistics,
                'distributions' => [
                    'age' => $ageDistribution,
                    'breed' => $breedDistribution,
                    'gender' => $genderDistribution,
                ],
                'top_performers' => $topPerformers,
                'last_updated' => now()->toISOString(),
            ],
            'message' => 'Race statistics retrieved successfully'
        ]);
    }

    /**
     * Get live tracking data for race participants.
     */
    public function liveTracking(string $raceId): JsonResponse
    {
        $race = Race::findOrFail($raceId);
        $user = Auth::user();

        if (!$race->isInProgress()) {
            return response()->json([
                'success' => false,
                'message' => 'Race is not currently in progress'
            ], 400);
        }

        if (!$this->canViewParticipants($race, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view live tracking data'
            ], 403);
        }

        $participants = $race->participants()
            ->with(['racer', 'pigeon', 'result'])
            ->get()
            ->map(function ($participant) {
                $result = $participant->result;
                return [
                    'participant_id' => $participant->id,
                    'racer_id' => $participant->racer_id,
                    'racer_name' => $participant->racer->fullName,
                    'pigeon_id' => $participant->pigeon_id,
                    'pigeon_name' => $participant->pigeon->name,
                    'pigeon_ring_number' => $participant->pigeon_ring_number,
                    'position' => $result?->position ?? null,
                    'arrival_time' => $result?->arrival_time?->toISOString(),
                    'speed' => $result?->speed_kmh ?? null,
                    'distance_covered' => $result?->distance_km ?? null,
                    'is_finished' => $result?->arrival_time ? true : false,
                    'is_disqualified' => $result?->is_disqualified ?? false,
                    'last_update' => $result?->updated_at?->toISOString(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'race_id' => $race->id,
                'race_name' => $race->name,
                'race_status' => $race->status,
                'participants' => $participants,
                'total_participants' => $participants->count(),
                'finished_participants' => $participants->where('is_finished', true)->count(),
                'last_update' => now()->toISOString(),
            ],
            'message' => 'Live tracking data retrieved successfully'
        ]);
    }

    /**
     * Check if user can view participants for a race.
     */
    private function canViewParticipants(Race $race, User $user): bool
    {
        // Race organizer can always view
        if ($race->organizer_id === $user->id) {
            return true;
        }

        // Federation users can view federation races
        if ($user->role === 'federation' && $race->type === Race::TYPE_FEDERATION) {
            return true;
        }

        // Company users can view all races
        if ($user->role === 'company') {
            return true;
        }

        // Club users can view their club races
        if ($user->role === 'club' && $user->club_id && $race->organizer_id === $user->club_id) {
            return true;
        }

        // Racers can view races they're participating in
        if ($user->role === 'racer' && $race->participants()->where('racer_id', $user->id)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Check if user can view a specific participant.
     */
    private function canViewParticipant(RaceParticipant $participant, User $user): bool
    {
        // Participant can view their own data
        if ($participant->racer_id === $user->id) {
            return true;
        }

        // Use general participant viewing rules
        return $this->canViewParticipants($participant->race, $user);
    }

    /**
     * Check if user can update a participant.
     */
    private function canUpdateParticipant(RaceParticipant $participant, User $user): bool
    {
        // Race organizer can update
        if ($participant->race->organizer_id === $user->id) {
            return true;
        }

        // Company users can update
        if ($user->role === 'company') {
            return true;
        }

        // Federation users can update federation races
        if ($user->role === 'federation' && $participant->race->type === Race::TYPE_FEDERATION) {
            return true;
        }

        return false;
    }

    /**
     * Check if user can remove a participant.
     */
    private function canRemoveParticipant(RaceParticipant $participant, User $user): bool
    {
        // Same rules as updating
        return $this->canUpdateParticipant($participant, $user);
    }

    /**
     * Transform participant data for Flutter compatibility.
     */
    private function transformParticipantForFlutter(RaceParticipant $participant): array
    {
        $result = $participant->result;
        
        return [
            'id' => $participant->id,
            'race_id' => $participant->race_id,
            'racer_id' => $participant->racer_id,
            'pigeon_id' => $participant->pigeon_id,
            'pigeon_name' => $participant->pigeon_name,
            'pigeon_ring_number' => $participant->pigeon_ring_number,
            'registration_date' => $participant->registration_date->toISOString(),
            'is_paid' => $participant->is_paid,
            'notes' => $participant->notes,
            'racer' => [
                'id' => $participant->racer->id,
                'name' => $participant->racer->fullName,
                'email' => $participant->racer->email,
                'phone' => $participant->racer->phone_number,
            ],
            'pigeon' => [
                'id' => $participant->pigeon->id,
                'name' => $participant->pigeon->name,
                'ring_number' => $participant->pigeon->ring_number,
                'gender' => $participant->pigeon->gender,
                'breed' => $participant->pigeon->breed,
                'color' => $participant->pigeon->color,
                'age_months' => $participant->pigeon->age_in_months,
                'image' => $participant->pigeon->image,
            ],
            'result' => $result ? [
                'id' => $result->id,
                'position' => $result->position,
                'arrival_time' => $result->arrival_time?->toISOString(),
                'flight_time' => $result->formatted_flight_time,
                'speed' => $result->speed_kmh,
                'distance' => $result->distance_km,
                'points' => $result->points,
                'is_disqualified' => $result->is_disqualified,
                'disqualification_reason' => $result->disqualification_reason,
                'notes' => $result->notes,
            ] : null,
            'created_at' => $participant->created_at->toISOString(),
            'updated_at' => $participant->updated_at->toISOString(),
        ];
    }
}
