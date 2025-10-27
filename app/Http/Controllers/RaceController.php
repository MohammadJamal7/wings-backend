<?php

namespace App\Http\Controllers;

use App\Models\Race;
use App\Models\RaceParticipant;
use App\Models\RaceResult;
use App\Models\Pigeon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RaceController extends Controller
{
    /**
     * Display a listing of races.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Race::with(['organizer', 'participants.racer', 'participants.pigeon', 'results'])
            ->orderBy('race_date', 'asc');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('organizer_id')) {
            $query->where('organizer_id', $request->organizer_id);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('destination_name', 'like', '%' . $request->search . '%');
            });
        }

        // Paginate results
        $perPage = min($request->get('per_page', 15), 100);
        $races = $query->paginate($perPage);

        // Transform the data to match Flutter model structure
        $transformedRaces = $races->getCollection()->map(function ($race) {
            return $this->transformRaceForFlutter($race);
        });

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $transformedRaces,
                'current_page' => $races->currentPage(),
                'last_page' => $races->lastPage(),
                'per_page' => $races->perPage(),
                'total' => $races->total(),
            ],
            'message' => 'Races retrieved successfully'
        ]);
    }

    /**
     * Store a newly created race.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'organizer_id' => 'required|string',
            'type' => 'required|string|in:club,federation,international,training',
            'race_date' => 'required|date|after:now',
            'registration_deadline' => 'required|date|before:race_date',
            'end_date' => 'nullable|date|after:race_date',
            'release_point_name' => 'required|string|max:255',
            'release_point_latitude' => 'required|numeric|between:-90,90',
            'release_point_longitude' => 'required|numeric|between:-180,180',
            'release_point_address' => 'nullable|string',
            'release_point_description' => 'nullable|string',
            'destination_name' => 'required|string|max:255',
            'destination_latitude' => 'required|numeric|between:-90,90',
            'destination_longitude' => 'required|numeric|between:-180,180',
            'destination_address' => 'nullable|string',
            'destination_description' => 'nullable|string',
            'distance' => 'required|numeric|min:100', // Minimum 100 meters
            'entry_fee' => 'nullable|numeric|min:0',
            'max_participants' => 'required|integer|min:1',
            'weather_condition' => 'nullable|string|in:sunny,cloudy,rainy,windy,stormy',
            'temperature' => 'nullable|numeric',
            'humidity' => 'nullable|numeric|between:0,100',
            'wind_speed' => 'nullable|numeric|min:0',
            'wind_direction' => 'nullable|string',
            'visibility' => 'nullable|numeric|min:0',
            'weather_description' => 'nullable|string',
            'rules' => 'nullable|string',
            'prizes' => 'nullable|string',
            'metadata' => 'nullable|array',
        ]);

        $race = Race::create([
            'name' => $request->name,
            'description' => $request->description,
            'organizer_id' => $request->organizer_id,
            'type' => $request->type,
            'status' => 'upcoming',
            'race_date' => $request->race_date,
            'registration_deadline' => $request->registration_deadline,
            'end_date' => $request->end_date,
            'release_point_name' => $request->release_point_name,
            'release_point_latitude' => $request->release_point_latitude,
            'release_point_longitude' => $request->release_point_longitude,
            'release_point_address' => $request->release_point_address,
            'release_point_description' => $request->release_point_description,
            'destination_name' => $request->destination_name,
            'destination_latitude' => $request->destination_latitude,
            'destination_longitude' => $request->destination_longitude,
            'destination_address' => $request->destination_address,
            'destination_description' => $request->destination_description,
            'distance' => $request->distance,
            'entry_fee' => $request->entry_fee ?? 0,
            'max_participants' => $request->max_participants,
            'weather_condition' => $request->weather_condition,
            'temperature' => $request->temperature,
            'humidity' => $request->humidity,
            'wind_speed' => $request->wind_speed,
            'wind_direction' => $request->wind_direction,
            'visibility' => $request->visibility,
            'weather_description' => $request->weather_description,
            'rules' => $request->rules,
            'prizes' => $request->prizes,
            'metadata' => $request->metadata,
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->transformRaceForFlutter($race->load(['organizer', 'participants', 'results'])),
            'message' => 'Race created successfully'
        ], 201);
    }

    /**
     * Display the specified race.
     */
    public function show(string $id): JsonResponse
    {
        $race = Race::with([
            'organizer', 
            'participants.racer', 
            'participants.pigeon',
            'results.participant.racer',
            'results.participant.pigeon'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $this->transformRaceForFlutter($race),
            'message' => 'Race retrieved successfully'
        ]);
    }

    /**
     * Update the specified race.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $race = Race::findOrFail($id);

        // Check if user can update this race
        if ($race->organizer_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this race'
            ], 403);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'nullable|string|in:club,federation,international,training',
            'race_date' => 'sometimes|required|date',
            'registration_deadline' => 'sometimes|required|date|before:race_date',
            'end_date' => 'nullable|date|after:race_date',
            'status' => 'sometimes|string|in:upcoming,registration_open,registration_closed,in_progress,finished,cancelled',
            'release_point_name' => 'sometimes|required|string|max:255',
            'release_point_latitude' => 'sometimes|required|numeric|between:-90,90',
            'release_point_longitude' => 'sometimes|required|numeric|between:-180,180',
            'destination_name' => 'sometimes|required|string|max:255',
            'destination_latitude' => 'sometimes|required|numeric|between:-90,90',
            'destination_longitude' => 'sometimes|required|numeric|between:-180,180',
            'distance' => 'sometimes|required|numeric|min:100',
            'entry_fee' => 'nullable|numeric|min:0',
            'max_participants' => 'sometimes|required|integer|min:1',
            'weather_condition' => 'nullable|string|in:sunny,cloudy,rainy,windy,stormy',
            'temperature' => 'nullable|numeric',
            'humidity' => 'nullable|numeric|between:0,100',
            'wind_speed' => 'nullable|numeric|min:0',
            'wind_direction' => 'nullable|string',
            'visibility' => 'nullable|numeric|min:0',
            'weather_description' => 'nullable|string',
            'rules' => 'nullable|string',
            'prizes' => 'nullable|string',
            'metadata' => 'nullable|array',
            'participant_progress' => 'nullable|numeric|between:0,100',
            'winner_time' => 'nullable|string',
        ]);

        $race->update($request->only([
            'name', 'description', 'type', 'race_date', 'registration_deadline', 'end_date',
            'status', 'release_point_name', 'release_point_latitude', 'release_point_longitude',
            'destination_name', 'destination_latitude', 'destination_longitude',
            'distance', 'entry_fee', 'max_participants', 'weather_condition',
            'temperature', 'humidity', 'wind_speed', 'wind_direction', 'visibility',
            'weather_description', 'rules', 'prizes', 'metadata', 'participant_progress', 'winner_time'
        ]));

        return response()->json([
            'success' => true,
            'data' => $this->transformRaceForFlutter($race->load(['organizer', 'participants', 'results'])),
            'message' => 'Race updated successfully'
        ]);
    }

    /**
     * Remove the specified race.
     */
    public function destroy(string $id): JsonResponse
    {
        $race = Race::findOrFail($id);

        // Check if user can delete this race
        if ($race->organizer_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this race'
            ], 403);
        }

        // Check if race has participants
        if ($race->participants()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete race with participants'
            ], 400);
        }

        $race->delete();

        return response()->json([
            'success' => true,
            'message' => 'Race deleted successfully'
        ]);
    }

    /**
     * Get races the user is registered for.
     */
    public function registered(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }
            
            \Log::info('Getting registered races for user', [
                'user_id' => $user->id,
                'user_role' => $user->role
            ]);
            
            // First, let's check if user has any participants
            $participantCount = RaceParticipant::where('racer_id', $user->id)->count();
            \Log::info('User participant count', ['count' => $participantCount]);
            
            $query = Race::whereHas('participants', function ($q) use ($user) {
                $q->where('racer_id', $user->id);
            })
            ->with(['organizer', 'participants.racer', 'participants.pigeon', 'results'])
            ->orderBy('race_date', 'desc');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('destination_name', 'like', '%' . $request->search . '%');
            });
        }

        // Paginate results
        $perPage = min($request->get('per_page', 15), 100);
        $races = $query->paginate($perPage);
        
        \Log::info('Found races for user', [
            'total' => $races->total(),
            'count' => $races->count()
        ]);

        // Transform the data to match Flutter model structure
        $transformedRaces = $races->getCollection()->map(function ($race) use ($user) {
            try {
                $transformedRace = $this->transformRaceForFlutter($race);
                
                // Check if user is registered for this race
                $isRegistered = $race->participants()->where('racer_id', $user->id)->exists();
                $transformedRace['userRegistered'] = $isRegistered;
                
                return $transformedRace;
            } catch (\Exception $e) {
                \Log::error('Error transforming race for Flutter', [
                    'race_id' => $race->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                // Return a basic race structure to prevent complete failure
                return [
                    'id' => $race->id,
                    'name' => $race->name ?? 'Unknown Race',
                    'status' => $race->status ?? 'unknown',
                    'race_date' => $race->race_date ? $race->race_date->toISOString() : null,
                    'userRegistered' => false,
                    'error' => 'Failed to load race details'
                ];
            }
        });

            return response()->json([
                'success' => true,
                'data' => [
                    'data' => $transformedRaces,
                    'current_page' => $races->currentPage(),
                    'last_page' => $races->lastPage(),
                    'per_page' => $races->perPage(),
                    'total' => $races->total(),
                ],
                'message' => 'Registered races retrieved successfully'
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in registered races endpoint', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => Auth::id()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to load registered races: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Join a race.
     */
    public function join(Request $request, string $id): JsonResponse
    {
        $race = Race::findOrFail($id);
        $user = Auth::user();

        // Validate request
        $request->validate([
            'pigeon_id' => 'required|exists:pigeons,id',
        ]);

        $pigeon = Pigeon::findOrFail($request->pigeon_id);

        // Check if pigeon belongs to user
        if ($pigeon->owner_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Pigeon does not belong to you'
            ], 403);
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

        // Create participation
        $participant = RaceParticipant::create([
            'race_id' => $race->id,
            'racer_id' => $user->id,
            'pigeon_id' => $pigeon->id,
            'pigeon_name' => $pigeon->name,
            'pigeon_ring_number' => $pigeon->ring_number ?? 'N/A',
            'registration_date' => now(),
            'is_paid' => $race->entry_fee == 0, // Auto-pay if no entry fee
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->transformParticipantForFlutter($participant->load(['racer', 'pigeon'])),
            'message' => 'Successfully joined race'
        ], 201);
    }

    /**
     * Leave a race.
     */
    public function leave(string $id): JsonResponse
    {
        $race = Race::findOrFail($id);
        $user = Auth::user();

        $participant = RaceParticipant::where('race_id', $race->id)
            ->where('racer_id', $user->id)
            ->first();

        if (!$participant) {
            return response()->json([
                'success' => false,
                'message' => 'You are not registered for this race'
            ], 404);
        }

        $participant->delete();

        return response()->json([
            'success' => true,
            'message' => 'Successfully left the race'
        ]);
    }

    /**
     * Get race participants.
     */
    public function participants(string $id): JsonResponse
    {
        $race = Race::findOrFail($id);
        
        $participants = $race->participants()
            ->with(['racer', 'pigeon'])
            ->orderBy('registration_date')
            ->get()
            ->map(function ($participant) {
                return $this->transformParticipantForFlutter($participant);
            });

        return response()->json([
            'success' => true,
            'data' => $participants,
            'message' => 'Race participants retrieved successfully'
        ]);
    }

    /**
     * Get race results.
     */
    public function results(string $id): JsonResponse
    {
        $race = Race::findOrFail($id);
        
        $results = $race->results()
            ->with(['participant.racer', 'participant.pigeon'])
            ->byPosition()
            ->get()
            ->map(function ($result) {
                return $this->transformResultForFlutter($result);
            });

        return response()->json([
            'success' => true,
            'data' => $results,
            'message' => 'Race results retrieved successfully'
        ]);
    }

    /**
     * Get live tracking data for a race.
     */
    public function liveTracking(string $id): JsonResponse
    {
        $race = Race::findOrFail($id);

        if (!$race->isInProgress()) {
            return response()->json([
                'success' => false,
                'message' => 'Race is not currently active'
            ], 400);
        }

        // Get live tracking data for all participants
        $trackingData = RaceResult::where('race_id', $race->id)
            ->where('is_disqualified', false)
            ->with(['participant.racer', 'participant.pigeon'])
            ->get()
            ->map(function ($result) {
                return [
                    'participant_id' => $result->participant_id,
                    'racer_name' => $result->participant->racer->fullName,
                    'pigeon_name' => $result->participant->pigeon->name,
                    'position' => $result->position,
                    'last_update' => $result->updated_at,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'race_id' => $race->id,
                'race_name' => $race->name,
                'participants' => $trackingData,
                'last_update' => now(),
            ],
            'message' => 'Live tracking data retrieved successfully'
        ]);
    }

    /**
     * Transform race data to match Flutter model structure.
     */
    private function transformRaceForFlutter(Race $race): array
    {
        return [
            'id' => $race->id,
            'name' => $race->name ?? '',
            'description' => $race->description ?? '',
            'organizer_id' => $race->organizer_id ?? 0,
            'type' => $race->type ?? '',
            'status' => $race->status ?? '',
            'race_date' => $race->race_date ? $race->race_date->toISOString() : null,
            'registration_deadline' => $race->registration_deadline ? $race->registration_deadline->toISOString() : null,
            'end_date' => $race->end_date?->toISOString(),
            'release_point' => [
                'name' => $race->release_point_name ?? '',
                'latitude' => (float) ($race->release_point_latitude ?? 0),
                'longitude' => (float) ($race->release_point_longitude ?? 0),
                'address' => $race->release_point_address ?? '',
                'description' => $race->release_point_description ?? '',
            ],
            'destination' => [
                'name' => $race->destination_name ?? '',
                'latitude' => (float) ($race->destination_latitude ?? 0),
                'longitude' => (float) ($race->destination_longitude ?? 0),
                'address' => $race->destination_address ?? '',
                'description' => $race->destination_description ?? '',
            ],
            'distance' => (float) ($race->distance ?? 0),
            'entry_fee' => (float) ($race->entry_fee ?? 0),
            'max_participants' => $race->max_participants ?? 0,
            'created_at' => $race->created_at ? $race->created_at->toISOString() : null,
            'updated_at' => $race->updated_at ? $race->updated_at->toISOString() : null,
            'weather' => $race->weather_condition ? [
                'condition' => $race->weather_condition ?? '',
                'temperature' => (float) ($race->temperature ?? 0),
                'humidity' => (float) ($race->humidity ?? 0),
                'wind_speed' => (float) ($race->wind_speed ?? 0),
                'wind_direction' => $race->wind_direction ?? '',
                'visibility' => (float) ($race->visibility ?? 0),
                'description' => $race->weather_description ?? '',
            ] : null,
            'participants' => $race->participants->map(function ($participant) {
                return $this->transformParticipantForFlutter($participant);
            }),
            'results' => $race->results->map(function ($result) {
                return $this->transformResultForFlutter($result);
            }),
            'rules' => $race->rules ?? '',
            'prizes' => $race->prizes ?? '',
            'metadata' => $race->metadata ?? [],
            'participant_progress' => $race->participant_progress ?? 0,
            'winner_time' => $race->winner_time ?? '',
            // Flutter-compatible computed properties
            'distance_km' => $race->distance_km ?? 0,
            'participant_count' => $race->participant_count ?? 0,
            'participants_count' => $race->participants_count ?? 0,
            'is_full' => $race->is_full ?? false,
            'is_registration_open' => $race->is_registration_open ?? false,
            'is_upcoming' => $race->is_upcoming ?? false,
            'is_in_progress' => $race->is_in_progress ?? false,
            'is_finished' => $race->is_finished ?? false,
            'is_cancelled' => $race->is_cancelled ?? false,
            'start_date' => $race->start_date?->toISOString() ?? ($race->race_date ? $race->race_date->toISOString() : null),
            'location' => $race->location ?? $race->destination_name ?? '',
            'route' => $race->route ?? '',
            'weather_conditions' => $race->weather_conditions ?? '',
            'organizer_name' => $race->organizer_name ?? '',
            'organizer_logo' => $race->organizer_logo ?? '',
            'participant_position' => $race->participant_position ?? 0,
            'winner_name' => $race->winner_name ?? '',
            'status_display' => $race->status_display ?? '',
            'type_display' => $race->type_display ?? '',
            'time_until_race' => $race->time_until_race ?? 0,
            'time_until_registration_deadline' => $race->time_until_registration_deadline ?? 0,
            // Flutter-specific fields
            'organizerName' => $race->organizer_name ?? '',
            'destination' => $race->destination_name ?? '',
            'releasePoint' => $race->release_point_name ?? '',
            'date' => $race->race_date ? $race->race_date->toISOString() : null,
            'time' => $race->race_date ? $race->race_date->format('H:i') : null,
            // Additional DateTime fields for Flutter compatibility
            'startDate' => $race->race_date ? $race->race_date->toISOString() : null,
            'endDate' => $race->end_date ? $race->end_date->toISOString() : null,
            'registrationDeadline' => $race->registration_deadline ? $race->registration_deadline->toISOString() : null,
            'participants' => $race->participant_count ?? 0,
            'maxParticipants' => $race->max_participants ?? 0,
            'userRegistered' => false, // Will be set based on user participation
            'registrationStatus' => $race->is_registration_open ? 'مفتوح' : 'مغلق',
            'type' => $race->type_display ?? '',
            'distance' => $race->distance_km ?? 0,
            'totalPigeons' => 0,
            'arrivedPigeons' => 0,
            'arrivalProgress' => 0.0,
            'progress' => 0.0,
            'currentPosition' => null,
            'estimatedArrival' => $race->race_date ? $race->race_date->toISOString() : null,
            'finalPosition' => 0,
            'finalTime' => '',
            'speed' => 0.0,
            'winnerName' => $race->winner_name ?? '',
            'winnerTime' => '',
            'prizeAmount' => null,
            'certificateAvailable' => false,
            'userPigeons' => [],
        ];
    }

    /**
     * Transform participant data to match Flutter model structure.
     */
    private function transformParticipantForFlutter(RaceParticipant $participant): array
    {
        return [
            'id' => $participant->id,
            'racer_id' => $participant->racer_id,
            'pigeon_id' => $participant->pigeon_id,
            'pigeon_name' => $participant->pigeon_name,
            'pigeon_ring_number' => $participant->pigeon_ring_number,
            'registration_date' => $participant->registration_date ? $participant->registration_date->toISOString() : null,
            'is_paid' => $participant->is_paid,
            'notes' => $participant->notes,
        ];
    }

    /**
     * Transform result data to match Flutter model structure.
     */
    private function transformResultForFlutter(RaceResult $result): array
    {
        return [
            'id' => $result->id,
            'race_id' => $result->race_id,
            'participant_id' => $result->participant_id,
            'racer_id' => $result->racer_id,
            'pigeon_id' => $result->pigeon_id,
            'position' => $result->position,
            'arrival_time' => $result->arrival_time?->toISOString(),
            'flight_time' => $result->flight_time?->format('H:i:s'),
            'speed' => (float) $result->speed,
            'distance' => (float) $result->distance,
            'points' => $result->points,
            'notes' => $result->notes,
            'is_disqualified' => $result->is_disqualified,
            'disqualification_reason' => $result->disqualification_reason,
            // Flutter-compatible computed properties
            'speed_kmh' => $result->speed_kmh,
            'distance_km' => $result->distance_km,
            'formatted_flight_time' => $result->formatted_flight_time,
        ];
    }
}