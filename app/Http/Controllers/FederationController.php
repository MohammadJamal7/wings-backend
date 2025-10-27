<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Club;
use App\Models\Federation;
use App\Models\Race;
use App\Models\User;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Settings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class FederationController extends Controller
{
    /**
     * Display a listing of clubs for the federation.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getClubs()
    {
        Log::info('=== Federation Clubs API Called ===');
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        Log::info('Request Headers: ' . json_encode(request()->headers->all()));
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // For now, let's return all clubs since we don't have federation relationships set up yet
            $clubs = Club::all();
            
            Log::info('Found ' . $clubs->count() . ' clubs');
            Log::info('Clubs data: ' . json_encode($clubs->toArray()));
            
            return response()->json($clubs);
            
        } catch (\Exception $e) {
            Log::error('Exception in Federation Clubs API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Delete a club
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    /**
     * Get detailed information about a specific club
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        Log::info('=== Get Club Details API Called ===');
        Log::info('Club ID: ' . $id);
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $club = Club::find($id);
            
            if (!$club) {
                Log::error('Club not found with ID: ' . $id);
                return response()->json(['error' => 'Club not found'], 404);
            }

            Log::info('Found club: ' . $club->name);
            
            // Format the response to match the frontend expectations
            $clubData = [
                'id' => $club->id,
                'name' => $club->name,
                'president' => $club->president,
                'phone' => $club->contact_phone,
                'email' => $club->contact_email,
                'address' => $club->address,
                'established_date' => $club->established_date?->format('Y-m-d'),
                'status' => $club->status,
                'subscription' => [
                    'plan' => $club->subscription_plan ?? 'basic',
                    'status' => $club->subscription_status === 'active' ? 'paid' : 'unpaid',
                    'amount' => $club->subscription_amount ?? 0,
                    'start_date' => $club->subscription_start_date?->format('Y-m-d'),
                    'end_date' => $club->subscription_expires_at?->format('Y-m-d'),
                    'days_remaining' => $club->subscription_expires_at ? 
                        max(0, now()->diffInDays($club->subscription_expires_at, false)) : 0,
                ],
                'members_count' => $club->members_count ?? 0,
                'active_members' => $club->active_members ?? 0,
                'races_count' => $club->races_count ?? 0,
                'total_pigeons' => $club->total_pigeons ?? 0,
                'devices' => [
                    'master_devices' => $club->master_devices_count ?? 0,
                    'clocks' => $club->clocks_count ?? 0,
                    'total_devices' => $club->total_devices ?? 0,
                ],
                'pigeon_stats' => [
                    'participating_pigeons' => $club->participating_pigeons ?? 0,
                    'avg_pigeons_per_race' => $club->avg_pigeons_per_race ?? 0,
                    'min_pigeons_per_race' => $club->min_pigeons_per_race ?? 0,
                    'max_pigeons_per_race' => $club->max_pigeons_per_race ?? 0,
                    'total_participants' => $club->total_participants ?? 0,
                ],
                'achievements' => $club->achievements ?? [],
                'recent_activities' => $club->recent_activities ?? [],
            ];
            
            Log::info('Club details formatted successfully');
            
            return response()->json($clubData, 200);
            
        } catch (\Exception $e) {
            Log::error('Exception in Get Club Details API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update a club's status
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        Log::info('=== Update Club Status API Called ===');
        Log::info('Club ID: ' . $id);
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        Log::info('Request Data: ' . json_encode($request->all()));
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $club = Club::find($id);
            
            if (!$club) {
                Log::error('Club not found with ID: ' . $id);
                return response()->json(['error' => 'Club not found'], 404);
            }

            // Validate the request data
            $validatedData = $request->validate([
                'status' => 'required|string|in:active,suspended,inactive',
            ]);

            Log::info('Validated Data: ' . json_encode($validatedData));

            // Update the club status
            $club->update($validatedData);
            
            Log::info('Club status updated successfully');
            Log::info('New status: ' . $club->status);
            
            return response()->json([
                'message' => 'Club status updated successfully',
                'club' => $club
            ], 200);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation Error: ' . json_encode($e->errors()));
            return response()->json([
                'error' => 'Validation failed',
                'message' => 'The given data was invalid.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Exception in Update Club Status API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        Log::info('=== Create Club API Called ===');
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        Log::info('Request Data: ' . json_encode($request->all()));
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Validate the request data
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'location' => 'required|string|max:255',
                'description' => 'nullable|string',
                'status' => 'nullable|string|in:active,inactive,suspended',
                'contact_email' => 'nullable|email|max:255',
                'contact_phone' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:500',
                'city' => 'nullable|string|max:255',
                'country' => 'nullable|string|max:255',
                'established_date' => 'nullable|date',
                'president' => 'nullable|string|max:255',
                'metadata' => 'nullable|array',
            ]);

            Log::info('Validated Data: ' . json_encode($validatedData));

            // Add created_by field
            $validatedData['created_by'] = $user->id;

            // Create the club
            $club = Club::create($validatedData);
            
            Log::info('Club created successfully with ID: ' . $club->id);
            Log::info('Club name: ' . $club->name);
            
            return response()->json($club, 201);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation Error: ' . json_encode($e->errors()));
            return response()->json([
                'error' => 'Validation failed',
                'message' => 'The given data was invalid.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Exception in Create Club API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    public function deleteClub($id)
    {
        Log::info('=== Delete Club API Called ===');
        Log::info('Club ID: ' . $id);
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $club = Club::find($id);
            
            if (!$club) {
                Log::error('Club not found with ID: ' . $id);
                return response()->json(['error' => 'Club not found'], 404);
            }

            Log::info('Found club: ' . $club->name);
            
            $club->delete();
            
            Log::info('Club deleted successfully');
            
            return response()->json(['message' => 'Club deleted successfully'], 200);
            
        } catch (\Exception $e) {
            Log::error('Exception in Delete Club API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get all races for the federation
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRaces(Request $request)
    {
        Log::info('=== Federation Races API Called ===');
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        Log::info('Request Data: ' . json_encode($request->all()));
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Build query for races
            $query = Race::with(['organizer', 'participants.racer', 'participants.pigeon'])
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

            // Get races
            $races = $query->get();
            
            Log::info('Found ' . $races->count() . ' races');
            
            // Transform races to match frontend expectations
            $transformedRaces = $races->map(function ($race) {
                return $this->transformRaceForFederation($race);
            });
            
            Log::info('Races transformed successfully');
            
            return response()->json($transformedRaces);
            
        } catch (\Exception $e) {
            Log::error('Exception in Federation Races API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get detailed information about a specific race
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRaceDetails($id)
    {
        Log::info('=== Get Race Details API Called ===');
        Log::info('Race ID: ' . $id);
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $race = Race::with([
                'organizer', 
                'participants.racer', 
                'participants.pigeon',
                'results.participant.racer',
                'results.participant.pigeon'
            ])->find($id);
            
            if (!$race) {
                Log::error('Race not found with ID: ' . $id);
                return response()->json(['error' => 'Race not found'], 404);
            }

            Log::info('Found race: ' . $race->name);
            
            $raceData = $this->transformRaceForFederation($race, true);
            
            Log::info('Race details formatted successfully');
            
            return response()->json($raceData, 200);
            
        } catch (\Exception $e) {
            Log::error('Exception in Get Race Details API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Approve a race
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function approveRace($id)
    {
        Log::info('=== Approve Race API Called ===');
        Log::info('Race ID: ' . $id);
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $race = Race::find($id);
            
            if (!$race) {
                Log::error('Race not found with ID: ' . $id);
                return response()->json(['error' => 'Race not found'], 404);
            }

            // Update race status to approved
            $race->update([
                'status' => 'upcoming',
                'metadata' => array_merge($race->metadata ?? [], [
                    'federation_approved' => true,
                    'approved_by' => $user->id,
                    'approved_at' => now()->toISOString(),
                ])
            ]);
            
            Log::info('Race approved successfully');
            Log::info('New status: ' . $race->status);
            
            return response()->json([
                'message' => 'Race approved successfully',
                'race' => $this->transformRaceForFederation($race)
            ], 200);
            
        } catch (\Exception $e) {
            Log::error('Exception in Approve Race API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Reject a race
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function rejectRace(Request $request, $id)
    {
        Log::info('=== Reject Race API Called ===');
        Log::info('Race ID: ' . $id);
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        Log::info('Request Data: ' . json_encode($request->all()));
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $race = Race::find($id);
            
            if (!$race) {
                Log::error('Race not found with ID: ' . $id);
                return response()->json(['error' => 'Race not found'], 404);
            }

            // Validate the request data
            $validatedData = $request->validate([
                'reason' => 'required|string|max:500',
            ]);

            Log::info('Validated Data: ' . json_encode($validatedData));

            // Update race status to rejected
            $race->update([
                'status' => 'cancelled',
                'metadata' => array_merge($race->metadata ?? [], [
                    'federation_rejected' => true,
                    'rejected_by' => $user->id,
                    'rejected_at' => now()->toISOString(),
                    'rejection_reason' => $validatedData['reason'],
                ])
            ]);
            
            Log::info('Race rejected successfully');
            Log::info('New status: ' . $race->status);
            
            return response()->json([
                'message' => 'Race rejected successfully',
                'race' => $this->transformRaceForFederation($race)
            ], 200);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation Error: ' . json_encode($e->errors()));
            return response()->json([
                'error' => 'Validation failed',
                'message' => 'The given data was invalid.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Exception in Reject Race API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Issue certificates for a completed race
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function issueCertificates($id)
    {
        Log::info('=== Issue Certificates API Called ===');
        Log::info('Race ID: ' . $id);
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $race = Race::with('participants.racer')->find($id);
            
            if (!$race) {
                Log::error('Race not found with ID: ' . $id);
                return response()->json(['error' => 'Race not found'], 404);
            }

            if ($race->status !== 'finished') {
                Log::error('Race is not finished, cannot issue certificates');
                return response()->json(['error' => 'Race must be finished to issue certificates'], 400);
            }

            // Update race metadata to mark certificates as issued
            $race->update([
                'metadata' => array_merge($race->metadata ?? [], [
                    'certificates_issued' => true,
                    'certificates_issued_by' => $user->id,
                    'certificates_issued_at' => now()->toISOString(),
                ])
            ]);
            
            Log::info('Certificates issued successfully for race: ' . $race->name);
            Log::info('Participants count: ' . $race->participants->count());
            
            return response()->json([
                'message' => 'Certificates issued successfully',
                'participants_count' => $race->participants->count(),
                'race' => $this->transformRaceForFederation($race)
            ], 200);
            
        } catch (\Exception $e) {
            Log::error('Exception in Issue Certificates API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Transform race data to match frontend expectations
     *
     * @param Race $race
     * @param bool $detailed
     * @return array
     */
    private function transformRaceForFederation(Race $race, $detailed = false)
    {
        $baseData = [
            'id' => $race->id,
            'title' => $race->name,
            'club' => $race->organizer->name ?? 'غير محدد',
            'date' => $race->race_date->format('Y-m-d'),
            'time' => $race->race_date->format('H:i'),
            'status' => $this->mapRaceStatus($race->status),
            'distance' => round($race->distance / 1000, 0), // Convert to km
            'start_location' => $race->release_point_name,
            'end_location' => $race->destination_name,
            'participants' => $race->participants->count(),
            'registration_deadline' => $race->registration_deadline->format('Y-m-d'),
            'entry_fee' => $race->entry_fee,
            'prize_pool' => $race->metadata['prize_pool'] ?? 0,
            'weather' => $race->weather_description ?? 'غير محدد',
            'federation_race' => $race->type === 'federation',
            'needs_approval' => $this->needsApproval($race),
            'certificates_issued' => $race->metadata['certificates_issued'] ?? false,
        ];

        if ($detailed) {
            $baseData = array_merge($baseData, [
                'description' => $race->description,
                'organizer_id' => $race->organizer_id,
                'type' => $race->type,
                'race_date' => $race->race_date->toISOString(),
                'registration_deadline' => $race->registration_deadline->toISOString(),
                'end_date' => $race->end_date?->toISOString(),
                'release_point' => [
                    'name' => $race->release_point_name,
                    'latitude' => (float) $race->release_point_latitude,
                    'longitude' => (float) $race->release_point_longitude,
                    'address' => $race->release_point_address,
                    'description' => $race->release_point_description,
                ],
                'destination' => [
                    'name' => $race->destination_name,
                    'latitude' => (float) $race->destination_latitude,
                    'longitude' => (float) $race->destination_longitude,
                    'address' => $race->destination_address,
                    'description' => $race->destination_description,
                ],
                'weather_details' => $race->weather_condition ? [
                    'condition' => $race->weather_condition,
                    'temperature' => (float) $race->temperature,
                    'humidity' => (float) $race->humidity,
                    'wind_speed' => (float) $race->wind_speed,
                    'wind_direction' => $race->wind_direction,
                    'visibility' => (float) $race->visibility,
                    'description' => $race->weather_description,
                ] : null,
                'participants_list' => $race->participants->map(function ($participant) {
                    return [
                        'id' => $participant->id,
                        'racer_name' => $participant->racer->name ?? 'غير محدد',
                        'pigeon_name' => $participant->pigeon_name,
                        'pigeon_ring_number' => $participant->pigeon_ring_number,
                        'registration_date' => $participant->registration_date->toISOString(),
                        'is_paid' => $participant->is_paid,
                    ];
                }),
                'results' => $race->results->map(function ($result) {
                    return [
                        'id' => $result->id,
                        'position' => $result->position,
                        'racer_name' => $result->participant->racer->name ?? 'غير محدد',
                        'pigeon_name' => $result->participant->pigeon_name,
                        'arrival_time' => $result->arrival_time?->toISOString(),
                        'flight_time' => $result->flight_time?->format('H:i:s'),
                        'speed' => (float) $result->speed,
                        'points' => $result->points,
                        'is_disqualified' => $result->is_disqualified,
                    ];
                }),
                'rules' => $race->rules,
                'prizes' => $race->prizes,
                'metadata' => $race->metadata,
                'winner_time' => $race->winner_time,
            ]);
        }

        return $baseData;
    }

    /**
     * Map backend race status to frontend status
     *
     * @param string $status
     * @return string
     */
    private function mapRaceStatus($status)
    {
        $statusMap = [
            'upcoming' => 'upcoming',
            'registration_open' => 'upcoming',
            'registration_closed' => 'upcoming',
            'in_progress' => 'active',
            'finished' => 'completed',
            'cancelled' => 'cancelled',
        ];

        return $statusMap[$status] ?? 'upcoming';
    }

    /**
     * Check if race needs approval
     *
     * @param Race $race
     * @return bool
     */
    private function needsApproval(Race $race)
    {
        // Race needs approval if it's a federation race and not yet approved
        if ($race->type === 'federation') {
            return !($race->metadata['federation_approved'] ?? false);
        }

        // For other race types, check if they're pending approval
        return $race->status === 'upcoming' && !($race->metadata['federation_approved'] ?? false);
    }

    /**
     * Update member status
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateMemberStatus(Request $request, $id)
    {
        Log::info('=== Update Member Status API Called ===');
        Log::info('Member ID: ' . $id);
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        Log::info('Request Data: ' . json_encode($request->all()));
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $member = User::find($id);
            
            if (!$member) {
                Log::error('Member not found with ID: ' . $id);
                return response()->json(['error' => 'Member not found'], 404);
            }

            $request->validate([
                'status' => 'required|in:active,pending,suspended,inactive',
            ]);

            $member->update([
                'status' => $request->status,
            ]);
            
            Log::info('Member status updated successfully');
            
            return response()->json([
                'message' => 'Member status updated successfully',
                'member' => [
                    'id' => $member->id,
                    'name' => trim($member->first_name . ' ' . $member->last_name),
                    'status' => $member->status,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Exception in Update Member Status API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get all members for the federation
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMembers(Request $request)
    {
        Log::info('=== Federation Members API Called ===');
        Log::info('Request URL: ' . request()->fullUrl());
        Log::info('Request Method: ' . request()->method());
        Log::info('Request Data: ' . json_encode($request->all()));
        
        try {
            $user = Auth::user();
            Log::info('Authenticated User: ' . ($user ? $user->email : 'null'));
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Build query for users
            $query = User::with(['club'])
                ->whereNotNull('club_id')
                ->orderBy('created_at', 'desc');

            // Apply filters
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('club_id')) {
                $query->where('club_id', $request->club_id);
            }

            if ($request->filled('search')) {
                $query->where(function ($q) use ($request) {
                    $q->where('first_name', 'like', '%' . $request->search . '%')
                      ->orWhere('last_name', 'like', '%' . $request->search . '%')
                      ->orWhere('email', 'like', '%' . $request->search . '%')
                      ->orWhere('phone_number', 'like', '%' . $request->search . '%');
                });
            }

            // Get users
            $users = $query->get();
            
            Log::info('Found ' . $users->count() . ' members');
            
            // Transform users to match frontend expectations
            $transformedMembers = $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => trim($user->first_name . ' ' . $user->last_name),
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'email' => $user->email,
                    'phone' => $user->phone_number,
                    'club' => $user->club ? $user->club->name : 'غير محدد',
                    'club_id' => $user->club_id,
                    'status' => $user->status ?? 'active',
                    'role' => $user->role ?? 'member',
                    'join_date' => $user->created_at ? $user->created_at->format('Y-m-d') : null,
                    'subscription_type' => $user->subscription_type ?? 'basic',
                    'avatar' => $user->avatar,
                    'metadata' => $user->metadata ?? [],
                ];
            });
            
            Log::info('Members transformed successfully');
            
            return response()->json($transformedMembers);
            
        } catch (\Exception $e) {
            Log::error('Exception in Federation Members API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get federation dashboard data
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDashboard()
    {
        Log::info('=== Federation Dashboard API Called ===');
        
        try {
            $user = Auth::user();
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Get club statistics
            $totalClubs = Club::count();
            $activeClubs = Club::where('status', 'active')->count();
            $inactiveClubs = Club::whereIn('status', ['inactive', 'suspended'])->count();

            // Get member statistics
            $totalMembers = User::where('role', 'member')->count();
            $activeMembers = User::where('role', 'member')->where('status', 'active')->count();
            $pendingMembers = User::where('role', 'member')->where('status', 'pending')->count();
            $suspendedMembers = User::where('role', 'member')->where('status', 'suspended')->count();

            // Get race statistics
            $totalRaces = Race::count();
            $upcomingRaces = Race::where('status', 'upcoming')->count();
            $activeRaces = Race::where('status', 'active')->count();
            $completedRaces = Race::where('status', 'completed')->count();
            $cancelledRaces = Race::where('status', 'cancelled')->count();

            // Get upcoming races with details
            $upcomingRacesData = Race::with(['organizer'])
                ->where('status', 'upcoming')
                ->orderBy('race_date', 'asc')
                ->limit(5)
                ->get()
                ->map(function ($race) {
                    return [
                        'id' => $race->id,
                        'title' => $race->name,
                        'date' => $race->race_date->format('Y-m-d'),
                        'time' => $race->race_date->format('H:i'),
                        'club' => $race->organizer->name ?? 'غير محدد',
                        'participants' => $race->participants->count(),
                    ];
                });

            // Get revenue statistics
            $totalRevenue = Payment::where('status', 'completed')->sum('final_amount') ?? 0;
            $monthlyRevenue = Payment::where('status', 'completed')
                ->whereMonth('updated_at', now()->month)
                ->whereYear('updated_at', now()->year)
                ->sum('final_amount') ?? 0;

            // Get subscription revenue breakdown  
            $clubSubscriptions = Subscription::where('status', 'active')
                ->where('user_type', 'club')
                ->sum('total_amount') ?? 0;

            $memberSubscriptions = Subscription::where('status', 'active')
                ->where('user_type', 'racer')
                ->sum('total_amount') ?? 0;

            // Count paid/unpaid subscriptions
            $paidClubs = Club::where('subscription_status', 'active')->count();
            $unpaidClubs = Club::where('subscription_status', 'inactive')->count();

            // Members with premium subscriptions
            $paidMembers = User::where('role', 'member')
                ->where('subscription_type', 'premium')
                ->count();
            $unpaidMembers = $totalMembers - $paidMembers;

            // Overdue payments (payments that are past due date)
            $overduePayments = Payment::where('status', 'pending')
                ->where('due_date', '<', now())
                ->count();

            // Calculate revenue growth (last month vs current month)
            $lastMonthRevenue = Payment::where('status', 'completed')
                ->whereMonth('updated_at', now()->subMonth()->month)
                ->whereYear('updated_at', now()->subMonth()->year)
                ->sum('final_amount') ?? 0;

            $revenueGrowth = 0;
            if ($lastMonthRevenue > 0) {
                $revenueGrowth = (($monthlyRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100;
            }

            // Get recent activities
            $recentActivities = $this->getRecentActivities();

            $dashboardData = [
                'federation_name' => 'الاتحاد السعودي للحمام الزاجل',
                'stats' => [
                    'clubs' => $totalClubs,
                    'active_clubs' => $activeClubs,
                    'inactive_clubs' => $inactiveClubs,
                    'members' => $totalMembers,
                    'active_members' => $activeMembers,
                    'pending_members' => $pendingMembers,
                    'suspended_members' => $suspendedMembers,
                    'races' => $totalRaces,
                    'upcoming_races' => $upcomingRaces,
                    'active_races' => $activeRaces,
                    'completed_races' => $completedRaces,
                    'cancelled_races' => $cancelledRaces,
                    'revenue' => $totalRevenue,
                ],
                'revenue_stats' => [
                    'total_revenue' => $totalRevenue,
                    'monthly_revenue' => $monthlyRevenue,
                    'club_subscriptions' => $clubSubscriptions,
                    'member_subscriptions' => $memberSubscriptions,
                    'paid_clubs' => $paidClubs,
                    'unpaid_clubs' => $unpaidClubs,
                    'paid_members' => $paidMembers,
                    'unpaid_members' => $unpaidMembers,
                    'overdue_payments' => $overduePayments,
                    'revenue_growth' => round($revenueGrowth, 1),
                ],
                'upcoming_races' => $upcomingRacesData,
                'recent_activities' => $recentActivities,
            ];

            Log::info('Dashboard data prepared successfully');

            return response()->json($dashboardData);

        } catch (\Exception $e) {
            Log::error('Exception in Federation Dashboard API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get recent activities for dashboard
     *
     * @return array
     */
    private function getRecentActivities()
    {
        $activities = [];

        // Recent races
        $recentRaces = Race::orderBy('created_at', 'desc')
            ->limit(3)
            ->get();

        foreach ($recentRaces as $race) {
            $activities[] = [
                'type' => 'race',
                'title' => 'تم إضافة سباق جديد: ' . $race->name,
                'date' => $race->created_at->format('Y-m-d'),
                'time' => $race->created_at->format('H:i'),
            ];
        }

        // Recent member registrations
        $recentMembers = User::where('role', 'member')
            ->orderBy('created_at', 'desc')
            ->limit(2)
            ->get();

        foreach ($recentMembers as $member) {
            $activities[] = [
                'type' => 'member',
                'title' => 'انضمام عضو جديد: ' . $member->first_name . ' ' . $member->last_name,
                'date' => $member->created_at->format('Y-m-d'),
                'time' => $member->created_at->format('H:i'),
            ];
        }

        // Recent club activations
        $recentClubs = Club::where('status', 'active')
            ->orderBy('updated_at', 'desc')
            ->limit(1)
            ->get();

        foreach ($recentClubs as $club) {
            $activities[] = [
                'type' => 'club',
                'title' => 'تم تفعيل نادي: ' . $club->name,
                'date' => $club->updated_at->format('Y-m-d'),
                'time' => $club->updated_at->format('H:i'),
            ];
        }

        // Sort activities by date and limit to 5 most recent
        usort($activities, function ($a, $b) {
            return strcmp($b['date'] . ' ' . $b['time'], $a['date'] . ' ' . $a['time']);
        });

        return array_slice($activities, 0, 5);
    }

    /**
     * Get comprehensive federation reports
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getReports(Request $request)
    {
        Log::info('=== Federation Reports API Called ===');
        Log::info('Request parameters: ' . json_encode($request->all()));
        
        try {
            $user = Auth::user();
            
            if (!$user) {
                Log::error('No authenticated user found');
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $reportType = $request->get('type', 'clubs'); // clubs, races, members, revenue
            $period = $request->get('period', 'monthly'); // monthly, quarterly, yearly
            
            Log::info("Generating report for type: $reportType, period: $period");

            switch ($reportType) {
                case 'clubs':
                    return $this->getClubesReport($period);
                case 'races':
                    return $this->getRacesReport($period);
                case 'members':
                    return $this->getMembersReport($period);
                case 'revenue':
                    return $this->getRevenueReport($period);
                default:
                    // Return all reports summary
                    return $this->getAllReportsSummary($period);
            }
            
        } catch (\Exception $e) {
            Log::error('Exception in Federation Reports API: ' . $e->getMessage());
            Log::error('Exception trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get clubs report
     */
    private function getClubesReport($period)
    {
        $totalClubs = Club::count();
        $activeClubs = Club::where('status', 'active')->count();
        $pendingClubs = Club::where('status', 'pending')->count();
        $inactiveClubs = Club::whereIn('status', ['inactive', 'suspended'])->count();

        // Growth data by time period
        $growthData = $this->getGrowthData('clubs', $period);
        
        // Distribution by region (using city field from clubs)
        $byRegion = Club::selectRaw('COALESCE(city, "غير محدد") as region, COUNT(*) as count')
            ->selectRaw('SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active')
            ->groupBy('city')
            ->get()
            ->map(function($item) {
                return [
                    'region' => $item->region,
                    'count' => $item->count,
                    'active' => $item->active,
                ];
            })
            ->sortByDesc('count')
            ->values();

        return response()->json([
            'report_type' => 'clubs',
            'period' => $period,
            'summary' => [
                'total' => $totalClubs,
                'active' => $activeClubs,
                'pending' => $pendingClubs,
                'inactive' => $inactiveClubs,
            ],
            'growth' => $growthData,
            'by_region' => $byRegion,
        ]);
    }

    /**
     * Get races report
     */
    private function getRacesReport($period)
    {
        $totalRaces = Race::count();
        $activeRaces = Race::where('status', 'active')->count();
        $completedRaces = Race::where('status', 'completed')->count();
        $cancelledRaces = Race::where('status', 'cancelled')->count();

        // Growth data
        $growthData = $this->getGrowthData('races', $period);
        
        // Distribution by distance
        $byDistance = [
            ['range' => '100-200 كم', 'count' => Race::whereBetween('distance', [100000, 200000])->count()],
            ['range' => '201-300 كم', 'count' => Race::whereBetween('distance', [201000, 300000])->count()],
            ['range' => '301-400 كم', 'count' => Race::whereBetween('distance', [301000, 400000])->count()],
            ['range' => '401-500 كم', 'count' => Race::whereBetween('distance', [401000, 500000])->count()],
            ['range' => 'أكثر من 500 كم', 'count' => Race::where('distance', '>', 500000)->count()],
        ];

        return response()->json([
            'report_type' => 'races',
            'period' => $period,
            'summary' => [
                'total' => $totalRaces,
                'active' => $activeRaces,
                'completed' => $completedRaces,
                'cancelled' => $cancelledRaces,
            ],
            'growth' => $growthData,
            'by_distance' => $byDistance,
        ]);
    }

    /**
     * Get members report
     */
    private function getMembersReport($period)
    {
        $totalMembers = User::where('role', 'member')->count();
        $activeMembers = User::where('role', 'member')->where('status', 'active')->count();
        $pendingMembers = User::where('role', 'member')->where('status', 'pending')->count();
        $suspendedMembers = User::where('role', 'member')->where('status', 'suspended')->count();

        // Growth data
        $growthData = $this->getGrowthData('members', $period);
        
        // Distribution by club
        $byClub = User::where('role', 'member')
            ->whereNotNull('club_id')
            ->with('club')
            ->get()
            ->groupBy('club_id')
            ->map(function($members, $clubId) {
                $club = $members->first()?->club;
                return [
                    'club' => $club ? $club->name : 'غير محدد',
                    'count' => $members->count(),
                ];
            })
            ->sortByDesc('count')
            ->take(5)
            ->values();

        return response()->json([
            'report_type' => 'members',
            'period' => $period,
            'summary' => [
                'total' => $totalMembers,
                'active' => $activeMembers,
                'pending' => $pendingMembers,
                'suspended' => $suspendedMembers,
            ],
            'growth' => $growthData,
            'by_club' => $byClub,
        ]);
    }

    /**
     * Get revenue report
     */
    private function getRevenueReport($period)
    {
        $totalRevenue = Payment::where('status', 'completed')->sum('final_amount') ?? 0;
        $subscriptionsRevenue = Subscription::where('status', 'active')
            ->where('user_type', 'club')
            ->sum('total_amount') ?? 0;
        
        $raceFeesRevenue = Payment::where('status', 'completed')
            ->where('type', 'race_fee')
            ->sum('final_amount') ?? 0;
            
        $otherRevenue = $totalRevenue - $subscriptionsRevenue - $raceFeesRevenue;

        // Growth data (monthly revenue)
        $growthData = $this->getRevenueGrowthData($period);
        
        // Distribution by source
        $bySource = [
            ['source' => 'اشتراكات الأندية', 'amount' => $subscriptionsRevenue],
            ['source' => 'رسوم السباقات', 'amount' => $raceFeesRevenue],
            ['source' => 'إيرادات أخرى', 'amount' => max(0, $otherRevenue)],
        ];

        return response()->json([
            'report_type' => 'revenue',
            'period' => $period,
            'summary' => [
                'total' => $totalRevenue,
                'subscriptions' => $subscriptionsRevenue,
                'race_fees' => $raceFeesRevenue,
                'other' => max(0, $otherRevenue),
            ],
            'growth' => $growthData,
            'by_source' => $bySource,
        ]);
    }

    /**
     * Get all reports summary
     */
    private function getAllReportsSummary($period)
    {
        return response()->json([
            'report_type' => 'all',
            'period' => $period,
            'clubs' => $this->getClubesReport($period)->getData(true),
            'races' => $this->getRacesReport($period)->getData(true),
            'members' => $this->getMembersReport($period)->getData(true),
            'revenue' => $this->getRevenueReport($period)->getData(true),
        ]);
    }

    /**
     * Get growth data for different periods
     */
    private function getGrowthData($type, $period)
    {
        $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 
                  'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        
        $data = [];
        
        for($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            
            switch($type) {
                case 'clubs':
                    $value = Club::whereYear('created_at', $date->year)
                        ->whereMonth('created_at', $date->month)
                        ->count();
                    break;
                case 'races':
                    $value = Race::whereYear('created_at', $date->year)
                        ->whereMonth('created_at', $date->month)
                        ->count();
                    break;
                case 'members':
                    $value = User::where('role', 'member')
                        ->whereYear('created_at', $date->year)
                        ->whereMonth('created_at', $date->month)
                        ->count();
                    break;
                default:
                    $value = 0;
            }
            
            $data[] = [
                'period' => $months[$date->month - 1] . ' ' . $date->year,
                'value' => $value,
            ];
        }
        
        return $data;
    }

    /**
     * Get revenue growth data
     */
    private function getRevenueGrowthData($period)
    {
        $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 
                  'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        
        $data = [];
        
        for($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $value = Payment::where('status', 'completed')
                ->whereYear('updated_at', $date->year)
                ->whereMonth('updated_at', $date->month)
                ->sum('final_amount') ?? 0;
            
            $data[] = [
                'period' => $months[$date->month - 1] . ' ' . $date->year,
                'value' => $value,
            ];
        }
        
        return $data;
    }

    /**
     * Get detailed clubs report
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getClubesDetailedReport(Request $request)
    {
        Log::info('=== Federation Clubs Detailed Report API Called ===');
        
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $region = $request->get('region', 'all');
            $status = $request->get('status', 'all');
            
            // Summary statistics
            $summary = [
                'total_clubs' => Club::count(),
                'active_clubs' => Club::where('status', 'active')->count(),
                'new_clubs_this_month' => Club::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
                'suspended_clubs' => Club::where('status', 'suspended')->count(),
                'pending_approval' => Club::where('status', 'pending')->count(),
            ];

            // Build query
            $query = Club::query();
            
            if ($region !== 'all') {
                $query->where('city', $region);
            }
            
            if ($status !== 'all') {
                $query->where('status', $status);
            }
            
            $clubs = $query->with(['pigeons'])->get();

            // Detailed statistics
            $details = [
                'by_region' => Club::selectRaw('COALESCE(city, "غير محدد") as region, COUNT(*) as count')
                    ->selectRaw('SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active')
                    ->groupBy('city')
                    ->get()
                    ->map(function($item) {
                        return [
                            'region' => $item->region,
                            'count' => $item->count,
                            'active' => $item->active,
                        ];
                    })
                    ->sortByDesc('count')
                    ->values(),
                
                'by_subscription' => [
                    ['plan' => 'مميزة', 'count' => Club::where('subscription_plan', 'premium')->count()],
                    ['plan' => 'قياسية', 'count' => Club::where('subscription_plan', 'standard')->count()],
                    ['plan' => 'أساسية', 'count' => Club::where('subscription_plan', 'basic')->count()],
                ],
                
                'performance_metrics' => $clubs->map(function($club) {
                    return [
                        'club' => $club->name,
                        'members' => $club->members_count ?? 0,
                        'races' => $club->races_count ?? 0,
                        'pigeons' => $club->pigeons->count(),
                        'subscription_status' => $club->subscription_status,
                    ];
                })->sortByDesc('members')->take(10)->values(),
                
                'monthly_growth' => $this->getMonthlyGrowthData(),
            ];

            return response()->json([
                'summary' => $summary,
                'details' => $details,
                'filter' => [
                    'region' => $region,
                    'status' => $status,
                ],
            ]);
            
        } catch (\Exception $e) {
            Log::error('Exception in Federation Clubs Detailed Report API: ' . $e->getMessage());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get monthly growth data
     */
    private function getMonthlyGrowthData()
    {
        $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 
                  'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        
        $data = [];
        $runningTotal = 0;
        
        for($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $newClubs = Club::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            
            $runningTotal += $newClubs;
            
            $data[] = [
                'month' => $months[$date->month - 1],
                'new_clubs' => $newClubs,
                'total' => $runningTotal,
            ];
        }
        
        return $data;
    }

    /**
     * Get federation settings
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSettings()
    {
        Log::info('=== Federation Settings API Called ===');
        
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Get all settings grouped by category
            // For federation_info, prioritize user data over stored settings
            $settings = [
                'federation_info' => [
                    'name' => $user->first_name . ' ' . $user->last_name,
                    'email' => $user->email,
                    'phone' => $user->phone_number ?? '+966112345678',
                    'address' => Settings::get('federation_address', 'الرياض، المملكة العربية السعودية'),
                    'website' => Settings::get('federation_website', 'www.federation.sa'),
                ],
                'race_settings' => [
                    'min_distance' => Settings::get('race_min_distance', 100),
                    'max_distance' => Settings::get('race_max_distance', 500),
                    'registration_fee' => Settings::get('race_registration_fee', 50),
                    'certificate_fee' => Settings::get('race_certificate_fee', 25),
                    'auto_approve_races' => Settings::get('race_auto_approve', false),
                    'require_federation_approval' => Settings::get('race_require_approval', true),
                ],
                'membership_settings' => [
                    'annual_fee' => Settings::get('membership_annual_fee', 200),
                    'renewal_reminder_days' => Settings::get('membership_reminder_days', 30),
                    'auto_suspend_unpaid' => Settings::get('membership_auto_suspend', true),
                    'membership_card_fee' => Settings::get('membership_card_fee', 15),
                ],
                'notification_settings' => [
                    'email_notifications' => Settings::get('notification_email', true),
                    'sms_notifications' => Settings::get('notification_sms', true),
                    'push_notifications' => Settings::get('notification_push', true),
                    'daily_reports' => Settings::get('notification_daily_reports', true),
                    'weekly_reports' => Settings::get('notification_weekly_reports', true),
                ],
                'system_settings' => [
                    'maintenance_mode' => Settings::get('system_maintenance_mode', false),
                    'backup_frequency' => Settings::get('system_backup_frequency', 'daily'),
                    'data_retention_days' => Settings::get('system_data_retention_days', 365),
                    'max_file_size_mb' => Settings::get('system_max_file_size_mb', 10),
                ],
            ];

            Log::info('Settings loaded successfully');
            
            return response()->json($settings);
            
        } catch (\Exception $e) {
            Log::error('Exception in Federation Settings API: ' . $e->getMessage());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update federation settings
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateSettings(Request $request)
    {
        Log::info('=== Federation Settings Update API Called ===');
        Log::info('Request Data: ' . json_encode($request->all()));
        
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            $requestData = $request->all();
            
            // Validate and update federation info
            if (isset($requestData['federation_info'])) {
                $federationInfo = $requestData['federation_info'];
                $userUpdates = [];
                
                if (isset($federationInfo['name'])) {
                    // Split name into first_name and last_name
                    $nameParts = explode(' ', $federationInfo['name'], 2);
                    $userUpdates['first_name'] = $nameParts[0];
                    $userUpdates['last_name'] = isset($nameParts[1]) ? $nameParts[1] : '';
                }
                if (isset($federationInfo['email'])) {
                    $userUpdates['email'] = $federationInfo['email'];
                }
                if (isset($federationInfo['phone'])) {
                    $userUpdates['phone_number'] = $federationInfo['phone'];
                }
                if (isset($federationInfo['address'])) {
                    Settings::set('federation_address', $federationInfo['address'], 'string', 'federation_info', 'Federation address');
                }
                if (isset($federationInfo['website'])) {
                    Settings::set('federation_website', $federationInfo['website'], 'string', 'federation_info', 'Federation website');
                }
                
                // Update user record with federation info
                if (!empty($userUpdates)) {
                    Log::info('Updating user with data: ' . json_encode($userUpdates));
                    $user->update($userUpdates);
                    Log::info('User updated successfully. New user data: ' . json_encode($user->fresh()->toArray()));
                } else {
                    Log::info('No user updates to perform');
                }
            }

            // Validate and update race settings
            if (isset($requestData['race_settings'])) {
                $raceSettings = $requestData['race_settings'];
                
                if (isset($raceSettings['min_distance'])) {
                    Settings::set('race_min_distance', (int)$raceSettings['min_distance'], 'integer', 'race_settings', 'Minimum race distance in kilometers');
                }
                if (isset($raceSettings['max_distance'])) {
                    Settings::set('race_max_distance', (int)$raceSettings['max_distance'], 'integer', 'race_settings', 'Maximum race distance in kilometers');
                }
                if (isset($raceSettings['registration_fee'])) {
                    Settings::set('race_registration_fee', (int)$raceSettings['registration_fee'], 'integer', 'race_settings', 'Race registration fee in SAR');
                }
                if (isset($raceSettings['certificate_fee'])) {
                    Settings::set('race_certificate_fee', (int)$raceSettings['certificate_fee'], 'integer', 'race_settings', 'Certificate fee in SAR');
                }
                if (isset($raceSettings['auto_approve_races'])) {
                    Settings::set('race_auto_approve', (bool)$raceSettings['auto_approve_races'], 'boolean', 'race_settings', 'Automatically approve races');
                }
                if (isset($raceSettings['require_federation_approval'])) {
                    Settings::set('race_require_approval', (bool)$raceSettings['require_federation_approval'], 'boolean', 'race_settings', 'Require federation approval for races');
                }
            }

            // Validate and update membership settings
            if (isset($requestData['membership_settings'])) {
                $membershipSettings = $requestData['membership_settings'];
                
                if (isset($membershipSettings ['annual_fee'])) {
                    Settings::set('membership_annual_fee', (int)$membershipSettings ['annual_fee'], 'integer', 'membership_settings', 'Annual membership fee in SAR');
                }
                if (isset($membershipSettings ['renewal_reminder_days'])) {
                    Settings::set('membership_reminder_days', (int)$membershipSettings ['renewal_reminder_days'], 'integer', 'membership_settings', 'Days before renewal to send reminder');
                }
                if (isset($membershipSettings ['auto_suspend_unpaid'])) {
                    Settings::set('membership_auto_suspend', (bool)$membershipSettings ['auto_suspend_unpaid'], 'boolean', 'membership_settings', 'Auto suspend unpaid members');
                }
                if (isset($membershipSettings ['membership_card_fee'])) {
                    Settings::set('membership_card_fee', (int)$membershipSettings ['membership_card_fee'], 'integer', 'membership_settings', 'Membership card fee in SAR');
                }
            }

            // Validate and update notification settings
            if (isset($requestData['notification_settings'])) {
                $notificationSettings = $requestData['notification_settings'];
                
                if (isset($notificationSettings['email_notifications'])) {
                    Settings::set('notification_email', (bool)$notificationSettings['email_notifications'], 'boolean', 'notification_settings', 'Enable email notifications');
                }
                if (isset($notificationSettings['sms_notifications'])) {
                    Settings::set('notification_sms', (bool)$notificationSettings['sms_notifications'], 'boolean', 'notification_settings', 'Enable SMS notifications');
                }
                if (isset($notificationSettings['push_notifications'])) {
                    Settings::set('notification_push', (bool)$notificationSettings['push_notifications'], 'boolean', 'notification_settings', 'Enable push notifications');
                }
                if (isset($notificationSettings['daily_reports'])) {
                    Settings::set('notification_daily_reports', (bool)$notificationSettings['daily_reports'], 'boolean', 'notification_settings', 'Enable daily reports');
                }
                if (isset($notificationSettings['weekly_reports'])) {
                    Settings::set('notification_weekly_reports', (bool)$notificationSettings['weekly_reports'], 'boolean', 'notification_settings', 'Enable weekly reports');
                }
            }

            // Validate and update system settings
            if (isset($requestData['system_settings'])) {
                $systemSettings = $requestData['system_settings'];
                
                if (isset($systemSettings['maintenance_mode'])) {
                    Settings::set('system_maintenance_mode', (bool)$systemSettings['maintenance_mode'], 'boolean', 'system_settings', 'Enable maintenance mode');
                }
                if (isset($systemSettings['backup_frequency'])) {
                    Settings::set('system_backup_frequency', $systemSettings['backup_frequency'], 'string', 'system_settings', 'Backup frequency');
                }
                if (isset($systemSettings['data_retention_days'])) {
                    Settings::set('system_data_retention_days', (int)$systemSettings['data_retention_days'], 'integer', 'system_settings', 'Data retention period in days');
                }
                if (isset($systemSettings['max_file_size_mb'])) {
                    Settings::set('system_max_file_size_mb', (int)$systemSettings['max_file_size_mb'], 'integer', 'system_settings', 'Maximum file size in MB');
                }
            }

            Log::info('Settings updated successfully');
            
            return response()->json([
                'message' => 'Settings updated successfully',
                'settings' => $this->getSettings()->getData(true)
            ]);
            
        } catch (\Exception $e) {
            Log::error('Exception in Federation Settings Update API: ' . $e->getMessage());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Reset settings to defaults
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetSettingsToDefaults()
    {
        Log::info('=== Federation Settings Reset API Called ===');
        
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json(['error' => 'User not authenticated'], 401);
            }

            // Reset to default values
            $defaults = [
                // Federation info - only reset address and website (name, email, phone come from user)
                ['federation_address', 'الرياض، المملكة العربية السعودية', 'string', 'federation_info'],
                ['federation_website', 'www.federation.sa', 'string', 'federation_info'],
                
                // Race settings
                ['race_min_distance', 100, 'integer', 'race_settings'],
                ['race_max_distance', 500, 'integer', 'race_settings'],
                ['race_registration_fee', 50, 'integer', 'race_settings'],
                ['race_certificate_fee', 25, 'integer', 'race_settings'],
                ['race_auto_approve', false, 'boolean', 'race_settings'],
                ['race_require_approval', true, 'boolean', 'race_settings'],
                
                // Membership settings
                ['membership_annual_fee', 200, 'integer', 'membership_settings'],
                ['membership_reminder_days', 30, 'integer', 'membership_settings'],
                ['membership_auto_suspend', true, 'boolean', 'membership_settings'],
                ['membership_card_fee', 15, 'integer', 'membership_settings'],
                
                // Notification settings
                ['notification_email', true, 'boolean', 'notification_settings'],
                ['notification_sms', true, 'boolean', 'notification_settings'],
                ['notification_push', true, 'boolean', 'notification_settings'],
                ['notification_daily_reports', true, 'boolean', 'notification_settings'],
                ['notification_weekly_reports', true, 'boolean', 'notification_settings'],
                
                // System settings
                ['system_maintenance_mode', false, 'boolean', 'system_settings'],
                ['system_backup_frequency', 'daily', 'string', 'system_settings'],
                ['system_data_retention_days', 365, 'integer', 'system_settings'],
                ['system_max_file_size_mb', 10, 'integer', 'system_settings'],
            ];

            foreach ($defaults as [$key, $value, $type, $category]) {
                Settings::set($key, $value, $type, $category);
            }

            Log::info('Settings reset to defaults successfully');
            
            return response()->json([
                'message' => 'Settings reset to defaults successfully',
                'settings' => $this->getSettings()->getData(true)
            ]);
            
        } catch (\Exception $e) {
            Log::error('Exception in Federation Settings Reset API: ' . $e->getMessage());
            return response()->json(['error' => 'Internal server error: ' . $e->getMessage()], 500);
        }
    }
}
