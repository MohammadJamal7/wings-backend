<?php

namespace App\Services;

use App\Models\Race;
use App\Models\RaceParticipant;
use App\Models\RaceResult;
use App\Models\Pigeon;
use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RaceParticipantService
{
    /**
     * Register a pigeon for a race with comprehensive validation.
     */
    public function registerPigeonForRace(int $raceId, int $userId, int $pigeonId, array $options = []): array
    {
        DB::beginTransaction();
        try {
            $race = Race::findOrFail($raceId);
            $user = User::findOrFail($userId);
            $pigeon = Pigeon::findOrFail($pigeonId);

            // Validate pigeon ownership
            if ($pigeon->owner_id !== $userId) {
                throw new \Exception('Pigeon does not belong to the user');
            }

            // Validate pigeon eligibility
            if (!$pigeon->can_race) {
                throw new \Exception('Pigeon is not eligible for racing');
            }

            // Validate race registration
            if (!$race->canRegister()) {
                throw new \Exception('Race registration is closed or race is full');
            }

            // Check for existing registration
            $existingParticipation = RaceParticipant::where('race_id', $raceId)
                ->where('racer_id', $userId)
                ->where('pigeon_id', $pigeonId)
                ->first();

            if ($existingParticipation) {
                throw new \Exception('Pigeon is already registered for this race');
            }

            // Check maximum pigeons per racer
            $maxPerRacer = $race->metadata['max_pigeons_per_racer'] ?? 3;
            $userParticipations = RaceParticipant::where('race_id', $raceId)
                ->where('racer_id', $userId)
                ->count();

            if ($userParticipations >= $maxPerRacer) {
                throw new \Exception("Maximum {$maxPerRacer} pigeons per racer for this race");
            }

            // Create participant
            $participant = RaceParticipant::create([
                'race_id' => $raceId,
                'racer_id' => $userId,
                'pigeon_id' => $pigeonId,
                'pigeon_name' => $pigeon->name,
                'pigeon_ring_number' => $pigeon->ring_number,
                'registration_date' => now(),
                'is_paid' => $race->entry_fee == 0 || ($options['auto_pay'] ?? false),
                'notes' => $options['notes'] ?? null,
            ]);

            // Update race statistics
            $race->increment('participant_progress', 1);

            // Check if race is now full
            if ($race->participants()->count() >= $race->max_participants) {
                $race->update(['status' => Race::STATUS_REGISTRATION_CLOSED]);
                
                // Notify organizer
                $this->notifyRaceFull($race);
            }

            // Send confirmation notification
            $this->sendRegistrationConfirmation($participant);

            DB::commit();

            return [
                'success' => true,
                'participant' => $participant->load(['racer', 'pigeon']),
                'message' => 'Successfully registered for race'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to register pigeon for race', [
                'race_id' => $raceId,
                'user_id' => $userId,
                'pigeon_id' => $pigeonId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Unregister a pigeon from a race.
     */
    public function unregisterPigeonFromRace(int $raceId, int $userId, int $pigeonId): array
    {
        DB::beginTransaction();
        try {
            $race = Race::findOrFail($raceId);
            $participant = RaceParticipant::where('race_id', $raceId)
                ->where('racer_id', $userId)
                ->where('pigeon_id', $pigeonId)
                ->first();

            if (!$participant) {
                throw new \Exception('Participant not found');
            }

            // Check if race has started
            if ($race->isInProgress() || $race->isFinished()) {
                throw new \Exception('Cannot unregister from a race that has started or finished');
            }

            // Delete any existing results
            RaceResult::where('participant_id', $participant->id)->delete();
            
            // Delete the participant
            $participant->delete();

            // Update race statistics
            $race->decrement('participant_progress', 1);

            // If race was full and now has space, reopen registration
            if ($race->status === Race::STATUS_REGISTRATION_CLOSED && 
                $race->participants()->count() < $race->max_participants) {
                $race->update(['status' => Race::STATUS_REGISTRATION_OPEN]);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Successfully unregistered from race'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to unregister pigeon from race', [
                'race_id' => $raceId,
                'user_id' => $userId,
                'pigeon_id' => $pigeonId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Process race results and update participant standings.
     */
    public function processRaceResults(int $raceId, array $results): array
    {
        DB::beginTransaction();
        try {
            $race = Race::findOrFail($raceId);
            
            if (!$race->isInProgress() && !$race->isFinished()) {
                throw new \Exception('Race is not in progress');
            }

            $processedResults = [];
            
            foreach ($results as $resultData) {
                $participant = RaceParticipant::where('race_id', $raceId)
                    ->where('pigeon_id', $resultData['pigeon_id'])
                    ->first();

                if (!$participant) {
                    continue;
                }

                // Create or update result
                $result = RaceResult::updateOrCreate(
                    [
                        'race_id' => $raceId,
                        'participant_id' => $participant->id,
                    ],
                    [
                        'racer_id' => $participant->racer_id,
                        'pigeon_id' => $participant->pigeon_id,
                        'position' => $resultData['position'] ?? null,
                        'arrival_time' => isset($resultData['arrival_time']) ? 
                            Carbon::parse($resultData['arrival_time']) : null,
                        'flight_time' => isset($resultData['flight_time']) ? 
                            Carbon::parse($resultData['flight_time']) : null,
                        'speed' => $resultData['speed'] ?? null,
                        'distance' => $resultData['distance'] ?? $race->distance,
                        'points' => $resultData['points'] ?? 0,
                        'notes' => $resultData['notes'] ?? null,
                        'is_disqualified' => $resultData['is_disqualified'] ?? false,
                        'disqualification_reason' => $resultData['disqualification_reason'] ?? null,
                    ]
                );

                $processedResults[] = $result;
            }

            // Update race status if all participants have results
            $totalParticipants = $race->participants()->count();
            $completedResults = RaceResult::where('race_id', $raceId)
                ->where('is_disqualified', false)
                ->count();

            if ($completedResults >= $totalParticipants * 0.8) { // 80% completion threshold
                $race->update(['status' => Race::STATUS_FINISHED]);
                
                // Send completion notifications
                $this->notifyRaceCompletion($race);
            }

            DB::commit();

            return [
                'success' => true,
                'results' => $processedResults,
                'message' => 'Race results processed successfully'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process race results', [
                'race_id' => $raceId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get comprehensive race statistics.
     */
    public function getRaceStatistics(int $raceId): array
    {
        $race = Race::findOrFail($raceId);
        $participants = $race->participants()->with(['racer', 'pigeon', 'result'])->get();
        $results = $race->results()->with(['participant.racer', 'participant.pigeon'])->get();

        $statistics = [
            'race_info' => [
                'id' => $race->id,
                'name' => $race->name,
                'status' => $race->status,
                'race_date' => $race->race_date,
                'distance' => $race->distance_km,
                'max_participants' => $race->max_participants,
            ],
            'participation' => [
                'total_participants' => $participants->count(),
                'paid_participants' => $participants->where('is_paid', true)->count(),
                'unpaid_participants' => $participants->where('is_paid', false)->count(),
                'registration_rate' => $race->max_participants > 0 ? 
                    round(($participants->count() / $race->max_participants) * 100, 2) : 0,
                'payment_rate' => $participants->count() > 0 ? 
                    round(($participants->where('is_paid', true)->count() / $participants->count()) * 100, 2) : 0,
            ],
            'results' => [
                'completed_participants' => $results->where('is_disqualified', false)->count(),
                'disqualified_participants' => $results->where('is_disqualified', true)->count(),
                'pending_participants' => $participants->count() - $results->count(),
                'completion_rate' => $participants->count() > 0 ? 
                    round(($results->where('is_disqualified', false)->count() / $participants->count()) * 100, 2) : 0,
            ],
            'performance' => [
                'average_speed' => $results->where('is_disqualified', false)->avg('speed'),
                'fastest_speed' => $results->where('is_disqualified', false)->max('speed'),
                'average_flight_time' => $results->where('is_disqualified', false)
                    ->whereNotNull('flight_time')
                    ->avg(function ($result) {
                        return $result->flight_time ? $result->flight_time->timestamp : null;
                    }),
            ],
            'distributions' => [
                'age' => $participants->groupBy(function ($participant) {
                    $age = $participant->pigeon->age_in_months;
                    if ($age < 12) return '0-1 year';
                    if ($age < 24) return '1-2 years';
                    if ($age < 36) return '2-3 years';
                    return '3+ years';
                })->map->count(),
                'breed' => $participants->groupBy('pigeon.breed')->map->count(),
                'gender' => $participants->groupBy('pigeon.gender')->map->count(),
            ],
            'top_performers' => $this->getTopPerformers($results),
        ];

        return $statistics;
    }

    /**
     * Get live tracking data for a race.
     */
    public function getLiveTrackingData(int $raceId): array
    {
        $race = Race::findOrFail($raceId);

        if (!$race->isInProgress()) {
            return [
                'success' => false,
                'message' => 'Race is not currently in progress'
            ];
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

        return [
            'success' => true,
            'data' => [
                'race_id' => $race->id,
                'race_name' => $race->name,
                'race_status' => $race->status,
                'participants' => $participants,
                'total_participants' => $participants->count(),
                'finished_participants' => $participants->where('is_finished', true)->count(),
                'last_update' => now()->toISOString(),
            ]
        ];
    }

    /**
     * Send registration confirmation notification.
     */
    private function sendRegistrationConfirmation(RaceParticipant $participant): void
    {
        try {
            Notification::create([
                'user_id' => $participant->racer_id,
                'type' => 'race_registration',
                'title' => 'تم التسجيل في السباق بنجاح',
                'message' => "تم تسجيل حمامة {$participant->pigeon_name} في سباق {$participant->race->name}",
                'data' => [
                    'race_id' => $participant->race_id,
                    'participant_id' => $participant->id,
                    'pigeon_id' => $participant->pigeon_id,
                ],
                'is_read' => false,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send registration confirmation', [
                'participant_id' => $participant->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when race is full.
     */
    private function notifyRaceFull(Race $race): void
    {
        try {
            Notification::create([
                'user_id' => $race->organizer_id,
                'type' => 'race_full',
                'title' => 'السباق مكتمل',
                'message' => "تم اكتمال العدد المطلوب للمشاركين في سباق {$race->name}",
                'data' => [
                    'race_id' => $race->id,
                ],
                'is_read' => false,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send race full notification', [
                'race_id' => $race->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify when race is completed.
     */
    private function notifyRaceCompletion(Race $race): void
    {
        try {
            // Notify organizer
            Notification::create([
                'user_id' => $race->organizer_id,
                'type' => 'race_completed',
                'title' => 'انتهى السباق',
                'message' => "انتهى سباق {$race->name} بنجاح",
                'data' => [
                    'race_id' => $race->id,
                ],
                'is_read' => false,
            ]);

            // Notify all participants
            $participants = $race->participants()->with('racer')->get();
            foreach ($participants as $participant) {
                Notification::create([
                    'user_id' => $participant->racer_id,
                    'type' => 'race_completed',
                    'title' => 'انتهى السباق',
                    'message' => "انتهى سباق {$race->name} - يمكنك مراجعة النتائج",
                    'data' => [
                        'race_id' => $race->id,
                    ],
                    'is_read' => false,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send race completion notifications', [
                'race_id' => $race->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get top performers from race results.
     */
    private function getTopPerformers($results): array
    {
        return $results->where('is_disqualified', false)
            ->sortBy('position')
            ->take(10)
            ->map(function ($result) {
                return [
                    'position' => $result->position,
                    'racer_name' => $result->participant->racer->fullName,
                    'pigeon_name' => $result->participant->pigeon->name,
                    'arrival_time' => $result->arrival_time?->format('H:i:s'),
                    'speed' => $result->speed_kmh,
                    'flight_time' => $result->formatted_flight_time,
                ];
            })
            ->values()
            ->toArray();
    }
}
