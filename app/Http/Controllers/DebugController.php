<?php

namespace App\Http\Controllers;

use App\Models\Race;
use App\Models\RaceParticipant;
use App\Models\User;
use App\Models\Pigeon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class DebugController extends Controller
{
    /**
     * Create test participants for debugging
     */
    public function createTestParticipants(): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get the first race
            $race = Race::first();
            if (!$race) {
                return response()->json([
                    'success' => false,
                    'message' => 'No races found'
                ], 404);
            }

            // Get or create a pigeon for the user
            $pigeon = Pigeon::where('owner_id', $user->id)->first();
            if (!$pigeon) {
                $pigeon = Pigeon::create([
                    'name' => 'حمامة الاختبار',
                    'ring_number' => 'TEST-' . $user->id,
                    'owner_id' => $user->id,
                    'gender' => 'male',
                    'breed' => 'racing_homer',
                    'status' => 'active',
                    'birth_date' => now()->subMonths(12),
                ]);
            }

            // Check if user is already registered for this race
            $existingParticipant = RaceParticipant::where('race_id', $race->id)
                ->where('racer_id', $user->id)
                ->first();

            if ($existingParticipant) {
                return response()->json([
                    'success' => true,
                    'message' => 'User already registered for this race',
                    'data' => [
                        'race_id' => $race->id,
                        'race_name' => $race->name,
                        'participant_id' => $existingParticipant->id
                    ]
                ]);
            }

            // Create participant
            $participant = RaceParticipant::create([
                'race_id' => $race->id,
                'racer_id' => $user->id,
                'pigeon_id' => $pigeon->id,
                'pigeon_name' => $pigeon->name,
                'pigeon_ring_number' => $pigeon->ring_number,
                'registration_date' => now(),
                'is_paid' => $race->entry_fee == 0,
                'status' => 'registered',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Test participant created successfully',
                'data' => [
                    'race_id' => $race->id,
                    'race_name' => $race->name,
                    'participant_id' => $participant->id,
                    'pigeon_name' => $pigeon->name
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating test participant: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get debug information about user and races
     */
    public function getDebugInfo(): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $totalRaces = Race::count();
            $userParticipants = RaceParticipant::where('racer_id', $user->id)->count();
            $userPigeons = Pigeon::where('owner_id', $user->id)->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->first_name . ' ' . $user->last_name,
                        'role' => $user->role,
                        'email' => $user->email
                    ],
                    'statistics' => [
                        'total_races' => $totalRaces,
                        'user_participants' => $userParticipants,
                        'user_pigeons' => $userPigeons
                    ],
                    'participants' => RaceParticipant::where('racer_id', $user->id)
                        ->with(['race', 'pigeon'])
                        ->get()
                        ->map(function ($participant) {
                            return [
                                'id' => $participant->id,
                                'race_id' => $participant->race_id,
                                'race_name' => $participant->race->name,
                                'pigeon_name' => $participant->pigeon_name,
                                'status' => $participant->status,
                                'is_paid' => $participant->is_paid
                            ];
                        })
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error getting debug info: ' . $e->getMessage()
            ], 500);
        }
    }
}
