<?php

namespace Database\Factories;

use App\Models\Race;
use App\Models\RaceParticipant;
use App\Models\User;
use App\Models\Pigeon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\RaceParticipant>
 */
class RaceParticipantFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = RaceParticipant::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $race = Race::factory()->create();
        $user = User::factory()->create(['role' => 'racer']);
        $pigeon = Pigeon::factory()->create(['owner_id' => $user->id]);

        return [
            'race_id' => $race->id,
            'racer_id' => $user->id,
            'pigeon_id' => $pigeon->id,
            'pigeon_name' => $pigeon->name,
            'pigeon_ring_number' => $pigeon->ring_number,
            'registration_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'is_paid' => $this->faker->boolean(80), // 80% chance of being paid
            'notes' => $this->faker->optional(0.3)->sentence(),
            'metadata' => [
                'registration_source' => $this->faker->randomElement(['mobile_app', 'web_portal', 'admin_panel']),
                'training_hours' => $this->faker->numberBetween(10, 100),
                'previous_races' => $this->faker->numberBetween(0, 10),
                'best_position' => $this->faker->numberBetween(1, 50),
                'average_speed' => $this->faker->numberBetween(40, 80),
                'weather_preference' => $this->faker->randomElement(['sunny', 'cloudy', 'windy']),
                'special_equipment' => $this->faker->randomElements(['GPS_tracker', 'health_monitor', 'camera'], $this->faker->numberBetween(0, 2)),
            ],
            'payment_date' => $this->faker->optional(0.8)->dateTimeBetween('-30 days', 'now'),
            'payment_amount' => $this->faker->optional(0.8)->randomFloat(2, 50, 500),
            'payment_method' => $this->faker->optional(0.8)->randomElement(['credit_card', 'bank_transfer', 'paypal', 'stripe', 'cash']),
            'payment_reference' => $this->faker->optional(0.8)->regexify('PAY-[A-Z0-9]{8}'),
            'status' => $this->faker->randomElement(['registered', 'confirmed', 'disqualified', 'withdrawn']),
            'confirmed_at' => $this->faker->optional(0.6)->dateTimeBetween('-30 days', 'now'),
            'disqualified_at' => $this->faker->optional(0.1)->dateTimeBetween('-30 days', 'now'),
            'disqualification_reason' => $this->faker->optional(0.1)->randomElement([
                'Failed to arrive within time limit',
                'Incorrect ring number',
                'Health issues detected',
                'Violation of race rules',
                'GPS tracking failure',
                'Suspicious behavior',
                'Equipment malfunction',
            ]),
            'withdrawn_at' => $this->faker->optional(0.05)->dateTimeBetween('-30 days', 'now'),
            'withdrawal_reason' => $this->faker->optional(0.05)->randomElement([
                'Pigeon health concerns',
                'Weather conditions',
                'Personal emergency',
                'Equipment failure',
                'Change of plans',
                'Family commitment',
            ]),
        ];
    }

    /**
     * Indicate that the participant is paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_paid' => true,
            'payment_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'payment_amount' => $this->faker->randomFloat(2, 50, 500),
            'payment_method' => $this->faker->randomElement(['credit_card', 'bank_transfer', 'paypal', 'stripe', 'cash']),
            'payment_reference' => $this->faker->regexify('PAY-[A-Z0-9]{8}'),
        ]);
    }

    /**
     * Indicate that the participant is unpaid.
     */
    public function unpaid(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_paid' => false,
            'payment_date' => null,
            'payment_amount' => null,
            'payment_method' => null,
            'payment_reference' => null,
        ]);
    }

    /**
     * Indicate that the participant is confirmed.
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'confirmed',
            'confirmed_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ]);
    }

    /**
     * Indicate that the participant is disqualified.
     */
    public function disqualified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'disqualified',
            'disqualified_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'disqualification_reason' => $this->faker->randomElement([
                'Failed to arrive within time limit',
                'Incorrect ring number',
                'Health issues detected',
                'Violation of race rules',
                'GPS tracking failure',
                'Suspicious behavior',
                'Equipment malfunction',
            ]),
        ]);
    }

    /**
     * Indicate that the participant has withdrawn.
     */
    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'withdrawn',
            'withdrawn_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'withdrawal_reason' => $this->faker->randomElement([
                'Pigeon health concerns',
                'Weather conditions',
                'Personal emergency',
                'Equipment failure',
                'Change of plans',
                'Family commitment',
            ]),
        ]);
    }

    /**
     * Indicate that the participant is for a specific race.
     */
    public function forRace(Race $race): static
    {
        return $this->state(fn (array $attributes) => [
            'race_id' => $race->id,
        ]);
    }

    /**
     * Indicate that the participant is for a specific user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'racer_id' => $user->id,
        ]);
    }

    /**
     * Indicate that the participant is for a specific pigeon.
     */
    public function forPigeon(Pigeon $pigeon): static
    {
        return $this->state(fn (array $attributes) => [
            'pigeon_id' => $pigeon->id,
            'pigeon_name' => $pigeon->name,
            'pigeon_ring_number' => $pigeon->ring_number,
            'racer_id' => $pigeon->owner_id,
        ]);
    }

    /**
     * Create a participant with realistic data for a specific race.
     */
    public function forRaceWithRealisticData(Race $race): static
    {
        $user = User::factory()->create(['role' => 'racer']);
        $pigeon = Pigeon::factory()->create(['owner_id' => $user->id]);

        return $this->state(fn (array $attributes) => [
            'race_id' => $race->id,
            'racer_id' => $user->id,
            'pigeon_id' => $pigeon->id,
            'pigeon_name' => $pigeon->name,
            'pigeon_ring_number' => $pigeon->ring_number,
            'registration_date' => $this->faker->dateTimeBetween(
                $race->created_at,
                $race->registration_deadline
            ),
            'is_paid' => $race->entry_fee == 0 || $this->faker->boolean(85),
            'status' => $this->getStatusBasedOnRace($race),
            'metadata' => [
                'registration_source' => $this->faker->randomElement(['mobile_app', 'web_portal', 'admin_panel']),
                'training_hours' => $this->faker->numberBetween(10, 100),
                'previous_races' => $this->faker->numberBetween(0, 10),
                'best_position' => $this->faker->numberBetween(1, 50),
                'average_speed' => $this->faker->numberBetween(40, 80),
                'weather_preference' => $this->faker->randomElement(['sunny', 'cloudy', 'windy']),
                'special_equipment' => $this->faker->randomElements(['GPS_tracker', 'health_monitor', 'camera'], $this->faker->numberBetween(0, 2)),
            ],
        ]);
    }

    /**
     * Get participant status based on race status.
     */
    private function getStatusBasedOnRace(Race $race): string
    {
        switch ($race->status) {
            case 'upcoming':
            case 'registration_open':
                return 'registered';
            case 'registration_closed':
                return $this->faker->randomElement(['registered', 'confirmed']);
            case 'in_progress':
                return $this->faker->randomElement(['confirmed', 'disqualified']);
            case 'finished':
                $statuses = ['confirmed', 'disqualified', 'withdrawn'];
                $weights = [80, 15, 5]; // 80% confirmed, 15% disqualified, 5% withdrawn
                return $this->weightedRandom($statuses, $weights);
            default:
                return 'registered';
        }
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
