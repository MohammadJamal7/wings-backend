<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Race;
use App\Models\RaceParticipant;
use App\Models\RaceResult;
use App\Models\Pigeon;
use App\Models\User;
use Carbon\Carbon;

class RaceParticipantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $races = Race::all();
        $users = User::where('role', 'racer')->get();
        $pigeons = Pigeon::all();

        if ($races->isEmpty() || $users->isEmpty() || $pigeons->isEmpty()) {
            $this->command->warn('No races, users, or pigeons found. Please run other seeders first.');
            return;
        }

        foreach ($races as $race) {
            // Skip cancelled races
            if ($race->status === 'cancelled') {
                continue;
            }

            // Determine number of participants based on race type and status
            $maxParticipants = min($race->max_participants, 50); // Cap at 50 for seeding
            $participantCount = $this->getParticipantCount($race, $maxParticipants);

            $selectedUsers = $users->random(min($participantCount, $users->count()));
            $selectedPigeons = $pigeons->random(min($participantCount * 2, $pigeons->count()));

            $participantIndex = 0;
            foreach ($selectedUsers as $user) {
                if ($participantIndex >= $participantCount) break;

                // Select 1-3 pigeons per user for this race
                $pigeonsPerUser = rand(1, min(3, $selectedPigeons->count()));
                $userPigeons = $selectedPigeons->where('owner_id', $user->id)->take($pigeonsPerUser);

                if ($userPigeons->isEmpty()) {
                    // If user has no pigeons, assign random pigeons
                    $userPigeons = $selectedPigeons->take($pigeonsPerUser);
                }

                foreach ($userPigeons as $pigeon) {
                    if ($participantIndex >= $participantCount) break;

                    // Create participant
                    $participant = RaceParticipant::create([
                        'race_id' => $race->id,
                        'racer_id' => $user->id,
                        'pigeon_id' => $pigeon->id,
                        'pigeon_name' => $pigeon->name,
                        'pigeon_ring_number' => $pigeon->ring_number,
                        'registration_date' => $this->getRegistrationDate($race),
                        'is_paid' => $this->getPaymentStatus($race),
                        'notes' => $this->getRandomNotes(),
                        'metadata' => $this->getParticipantMetadata($race),
                        'payment_date' => $this->getPaymentDate($race),
                        'payment_amount' => $race->entry_fee,
                        'payment_method' => $this->getPaymentMethod(),
                        'payment_reference' => $this->getPaymentReference(),
                        'status' => $this->getParticipantStatus($race),
                        'confirmed_at' => $this->getConfirmedAt($race),
                        'disqualified_at' => $this->getDisqualifiedAt($race),
                        'disqualification_reason' => $this->getDisqualificationReason($race),
                        'withdrawn_at' => $this->getWithdrawnAt($race),
                        'withdrawal_reason' => $this->getWithdrawalReason($race),
                    ]);

                    // Create race result if race is finished or in progress
                    if ($race->status === 'finished' || $race->status === 'in_progress') {
                        $this->createRaceResult($race, $participant);
                    }

                    $participantIndex++;
                }
            }

            // Update race participant progress
            $race->update([
                'participant_progress' => $race->participants()->count()
            ]);

            $this->command->info("Created participants for race: {$race->name} ({$race->participants()->count()} participants)");
        }

        $this->command->info('Race participants seeded successfully!');
    }

    /**
     * Determine number of participants based on race status and type.
     */
    private function getParticipantCount(Race $race, int $maxParticipants): int
    {
        switch ($race->status) {
            case 'upcoming':
            case 'registration_open':
                return rand(5, min(15, $maxParticipants));
            case 'registration_closed':
                return rand(10, min(25, $maxParticipants));
            case 'in_progress':
                return rand(15, min(30, $maxParticipants));
            case 'finished':
                return rand(20, min(40, $maxParticipants));
            default:
                return rand(5, min(20, $maxParticipants));
        }
    }

    /**
     * Get registration date based on race date.
     */
    private function getRegistrationDate(Race $race): Carbon
    {
        $raceDate = Carbon::parse($race->race_date);
        $registrationDeadline = Carbon::parse($race->registration_deadline);
        
        // Registration should be between 30 days before race and deadline
        $startDate = $raceDate->copy()->subDays(30);
        $endDate = $registrationDeadline->copy()->subHours(1);
        
        return Carbon::createFromTimestamp(rand($startDate->timestamp, $endDate->timestamp));
    }

    /**
     * Get payment status based on race and random factors.
     */
    private function getPaymentStatus(Race $race): bool
    {
        // Higher chance of payment for higher entry fees
        $paymentChance = $race->entry_fee > 0 ? 0.8 : 1.0;
        return rand(1, 100) <= ($paymentChance * 100);
    }

    /**
     * Get random notes for participant.
     */
    private function getRandomNotes(): ?string
    {
        $notes = [
            null,
            'First time participating in this type of race',
            'Pigeon has excellent homing instincts',
            'Training completed successfully',
            'Weather conditions look favorable',
            'Previous race winner',
            'Young pigeon, first major race',
            'Experienced racer',
            'Special diet preparation',
            'GPS tracking enabled',
        ];

        return $notes[array_rand($notes)];
    }

    /**
     * Get participant metadata.
     */
    private function getParticipantMetadata(Race $race): array
    {
        return [
            'registration_source' => ['mobile_app', 'web_portal', 'admin_panel'][array_rand([0, 1, 2])],
            'training_hours' => rand(10, 100),
            'previous_races' => rand(0, 10),
            'best_position' => rand(1, 50),
            'average_speed' => rand(40, 80),
            'weather_preference' => ['sunny', 'cloudy', 'windy'][array_rand([0, 1, 2])],
            'special_equipment' => rand(0, 1) ? ['GPS_tracker', 'health_monitor'] : [],
        ];
    }

    /**
     * Get payment date.
     */
    private function getPaymentDate(Race $race): ?Carbon
    {
        if (!$this->getPaymentStatus($race)) {
            return null;
        }

        $registrationDate = $this->getRegistrationDate($race);
        return $registrationDate->copy()->addHours(rand(1, 72));
    }

    /**
     * Get payment method.
     */
    private function getPaymentMethod(): ?string
    {
        $methods = ['credit_card', 'bank_transfer', 'paypal', 'stripe', 'cash'];
        return $methods[array_rand($methods)];
    }

    /**
     * Get payment reference.
     */
    private function getPaymentReference(): ?string
    {
        return 'PAY-' . strtoupper(uniqid());
    }

    /**
     * Get participant status based on race status.
     */
    private function getParticipantStatus(Race $race): string
    {
        switch ($race->status) {
            case 'upcoming':
            case 'registration_open':
                return 'registered';
            case 'registration_closed':
                return rand(0, 1) ? 'confirmed' : 'registered';
            case 'in_progress':
                return rand(0, 9) ? 'confirmed' : 'disqualified';
            case 'finished':
                $statuses = ['confirmed', 'disqualified', 'withdrawn'];
                $weights = [80, 15, 5]; // 80% confirmed, 15% disqualified, 5% withdrawn
                return $this->weightedRandom($statuses, $weights);
            default:
                return 'registered';
        }
    }

    /**
     * Get confirmed at timestamp.
     */
    private function getConfirmedAt(Race $race): ?Carbon
    {
        if ($this->getParticipantStatus($race) !== 'confirmed') {
            return null;
        }

        $registrationDate = $this->getRegistrationDate($race);
        return $registrationDate->copy()->addHours(rand(1, 48));
    }

    /**
     * Get disqualified at timestamp.
     */
    private function getDisqualifiedAt(Race $race): ?Carbon
    {
        if ($this->getParticipantStatus($race) !== 'disqualified') {
            return null;
        }

        $raceDate = Carbon::parse($race->race_date);
        return $raceDate->copy()->addHours(rand(1, 6));
    }

    /**
     * Get disqualification reason.
     */
    private function getDisqualificationReason(Race $race): ?string
    {
        if ($this->getParticipantStatus($race) !== 'disqualified') {
            return null;
        }

        $reasons = [
            'Failed to arrive within time limit',
            'Incorrect ring number',
            'Health issues detected',
            'Violation of race rules',
            'GPS tracking failure',
            'Suspicious behavior',
            'Equipment malfunction',
        ];

        return $reasons[array_rand($reasons)];
    }

    /**
     * Get withdrawn at timestamp.
     */
    private function getWithdrawnAt(Race $race): ?Carbon
    {
        if ($this->getParticipantStatus($race) !== 'withdrawn') {
            return null;
        }

        $raceDate = Carbon::parse($race->race_date);
        return $raceDate->copy()->subHours(rand(1, 24));
    }

    /**
     * Get withdrawal reason.
     */
    private function getWithdrawalReason(Race $race): ?string
    {
        if ($this->getParticipantStatus($race) !== 'withdrawn') {
            return null;
        }

        $reasons = [
            'Pigeon health concerns',
            'Weather conditions',
            'Personal emergency',
            'Equipment failure',
            'Change of plans',
            'Family commitment',
        ];

        return $reasons[array_rand($reasons)];
    }

    /**
     * Create race result for participant.
     */
    private function createRaceResult(Race $race, RaceParticipant $participant): void
    {
        if ($participant->status === 'disqualified' || $participant->status === 'withdrawn') {
            return;
        }

        $raceDate = Carbon::parse($race->race_date);
        $arrivalTime = $raceDate->copy()->addMinutes(rand(30, 300)); // 30 minutes to 5 hours
        $flightTime = $arrivalTime->copy()->subMinutes(rand(20, 280));

        RaceResult::create([
            'race_id' => $race->id,
            'participant_id' => $participant->id,
            'racer_id' => $participant->racer_id,
            'pigeon_id' => $participant->pigeon_id,
            'position' => rand(1, 50),
            'arrival_time' => $arrivalTime,
            'flight_time' => $flightTime,
            'speed' => rand(40, 80), // km/h
            'distance' => $race->distance,
            'points' => rand(50, 100),
            'notes' => $this->getResultNotes(),
            'is_disqualified' => false,
        ]);
    }

    /**
     * Get result notes.
     */
    private function getResultNotes(): ?string
    {
        $notes = [
            null,
            'Excellent performance',
            'Strong finish',
            'Consistent speed',
            'Good navigation',
            'Weather affected',
            'Strong headwind',
            'Perfect conditions',
        ];

        return $notes[array_rand($notes)];
    }

    /**
     * Weighted random selection.
     */
    private function weightedRandom(array $items, array $weights): string
    {
        $totalWeight = array_sum($weights);
        $random = rand(1, $totalWeight);
        
        $currentWeight = 0;
        foreach ($items as $index => $item) {
            $currentWeight += $weights[$index];
            if ($random <= $currentWeight) {
                return $item;
            }
        }
        
        return $items[0];
    }
}
