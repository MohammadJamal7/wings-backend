<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Race;
use App\Models\Pigeon;
use App\Models\RaceParticipant;
use App\Models\RaceResult;
use App\Models\Club;
use Carbon\Carbon;

class RaceParticipantTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $race;
    protected $pigeon;
    protected $club;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user
        $this->user = User::factory()->create([
            'role' => 'racer',
            'first_name' => 'أحمد',
            'last_name' => 'محمد',
            'email' => 'ahmed@example.com',
        ]);

        // Create test club
        $this->club = Club::factory()->create([
            'name' => 'نادي الصقر الذهبي',
            'description' => 'نادي للحمام الزاجل',
        ]);

        // Create test race
        $this->race = Race::factory()->create([
            'name' => 'سباق الرياض الكبير',
            'description' => 'سباق سنوي كبير',
            'organizer_id' => $this->user->id,
            'type' => 'club',
            'status' => 'registration_open',
            'race_date' => now()->addDays(7),
            'registration_deadline' => now()->addDays(5),
            'distance' => 300000, // 300 km
            'entry_fee' => 100,
            'max_participants' => 50,
        ]);

        // Create test pigeon
        $this->pigeon = Pigeon::factory()->create([
            'name' => 'النسر الذهبي',
            'ring_number' => 'SA-2024-001',
            'owner_id' => $this->user->id,
            'club_id' => $this->club->id,
            'gender' => 'male',
            'breed' => 'racing_homer',
            'status' => 'active',
            'birth_date' => now()->subMonths(18),
        ]);
    }

    /** @test */
    public function user_can_register_pigeon_for_race()
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => $this->pigeon->id,
                'notes' => 'First time participating',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Successfully registered for race',
            ]);

        $this->assertDatabaseHas('race_participants', [
            'race_id' => $this->race->id,
            'racer_id' => $this->user->id,
            'pigeon_id' => $this->pigeon->id,
            'pigeon_name' => $this->pigeon->name,
            'pigeon_ring_number' => $this->pigeon->ring_number,
            'notes' => 'First time participating',
        ]);
    }

    /** @test */
    public function user_cannot_register_inactive_pigeon()
    {
        $inactivePigeon = Pigeon::factory()->create([
            'owner_id' => $this->user->id,
            'status' => 'injured',
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => $inactivePigeon->id,
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Pigeon is not eligible for racing',
            ]);
    }

    /** @test */
    public function user_cannot_register_same_pigeon_twice()
    {
        // First registration
        $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => $this->pigeon->id,
            ]);

        // Second registration attempt
        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => $this->pigeon->id,
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'You have already registered this pigeon for this race',
            ]);
    }

    /** @test */
    public function user_cannot_register_when_race_is_full()
    {
        // Fill the race
        $this->race->update(['max_participants' => 1]);
        
        // Create another user and pigeon
        $otherUser = User::factory()->create(['role' => 'racer']);
        $otherPigeon = Pigeon::factory()->create(['owner_id' => $otherUser->id]);

        // Register first participant
        $this->actingAs($otherUser)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => $otherPigeon->id,
            ]);

        // Try to register second participant
        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => $this->pigeon->id,
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Race registration is closed or race is full',
            ]);
    }

    /** @test */
    public function user_can_unregister_from_race()
    {
        // Register first
        $participant = RaceParticipant::create([
            'race_id' => $this->race->id,
            'racer_id' => $this->user->id,
            'pigeon_id' => $this->pigeon->id,
            'pigeon_name' => $this->pigeon->name,
            'pigeon_ring_number' => $this->pigeon->ring_number,
            'registration_date' => now(),
            'is_paid' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/unregister", [
                'pigeon_id' => $this->pigeon->id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Successfully unregistered from race',
            ]);

        $this->assertDatabaseMissing('race_participants', [
            'id' => $participant->id,
        ]);
    }

    /** @test */
    public function user_cannot_unregister_from_started_race()
    {
        // Register and start race
        $participant = RaceParticipant::create([
            'race_id' => $this->race->id,
            'racer_id' => $this->user->id,
            'pigeon_id' => $this->pigeon->id,
            'pigeon_name' => $this->pigeon->name,
            'pigeon_ring_number' => $this->pigeon->ring_number,
            'registration_date' => now(),
            'is_paid' => false,
        ]);

        $this->race->update(['status' => 'in_progress']);

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/unregister", [
                'pigeon_id' => $this->pigeon->id,
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Cannot unregister from a race that has started or finished',
            ]);
    }

    /** @test */
    public function user_can_view_race_participants()
    {
        // Create participants
        RaceParticipant::factory()->count(5)->create([
            'race_id' => $this->race->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/races/{$this->race->id}/participants");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Race participants retrieved successfully',
            ])
            ->assertJsonStructure([
                'data' => [
                    'participants' => [
                        '*' => [
                            'id',
                            'race_id',
                            'racer_id',
                            'pigeon_id',
                            'pigeon_name',
                            'pigeon_ring_number',
                            'registration_date',
                            'is_paid',
                            'status',
                        ],
                    ],
                    'pagination' => [
                        'current_page',
                        'last_page',
                        'per_page',
                        'total',
                    ],
                ],
            ]);
    }

    /** @test */
    public function user_can_filter_participants_by_status()
    {
        // Create participants with different statuses
        RaceParticipant::factory()->create([
            'race_id' => $this->race->id,
            'is_paid' => true,
        ]);

        RaceParticipant::factory()->create([
            'race_id' => $this->race->id,
            'is_paid' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/races/{$this->race->id}/participants?status=paid");

        $response->assertStatus(200);
        
        $participants = $response->json('data.participants');
        $this->assertCount(1, $participants);
        $this->assertTrue($participants[0]['is_paid']);
    }

    /** @test */
    public function user_can_search_participants()
    {
        // Create participant with specific name
        RaceParticipant::factory()->create([
            'race_id' => $this->race->id,
            'pigeon_name' => 'الصقر الذهبي',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/races/{$this->race->id}/participants?search=الصقر");

        $response->assertStatus(200);
        
        $participants = $response->json('data.participants');
        $this->assertCount(1, $participants);
        $this->assertStringContainsString('الصقر', $participants[0]['pigeon_name']);
    }

    /** @test */
    public function user_can_get_race_statistics()
    {
        // Create participants with different statuses
        RaceParticipant::factory()->count(10)->create([
            'race_id' => $this->race->id,
            'is_paid' => true,
        ]);

        RaceParticipant::factory()->count(5)->create([
            'race_id' => $this->race->id,
            'is_paid' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/races/{$this->race->id}/participants/statistics");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Race statistics retrieved successfully',
            ])
            ->assertJsonStructure([
                'data' => [
                    'race_info' => [
                        'id',
                        'name',
                        'status',
                        'race_date',
                        'distance',
                        'max_participants',
                    ],
                    'statistics' => [
                        'total_participants',
                        'paid_participants',
                        'unpaid_participants',
                        'registration_rate',
                        'payment_rate',
                    ],
                    'distributions' => [
                        'age',
                        'breed',
                        'gender',
                    ],
                ],
            ]);

        $statistics = $response->json('data.statistics');
        $this->assertEquals(15, $statistics['total_participants']);
        $this->assertEquals(10, $statistics['paid_participants']);
        $this->assertEquals(5, $statistics['unpaid_participants']);
    }

    /** @test */
    public function user_can_get_live_tracking_data()
    {
        // Set race as in progress
        $this->race->update(['status' => 'in_progress']);

        // Create participants with results
        $participant = RaceParticipant::factory()->create([
            'race_id' => $this->race->id,
        ]);

        RaceResult::factory()->create([
            'race_id' => $this->race->id,
            'participant_id' => $participant->id,
            'racer_id' => $participant->racer_id,
            'pigeon_id' => $participant->pigeon_id,
            'position' => 1,
            'arrival_time' => now(),
            'speed' => 65.5,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/races/{$this->race->id}/participants/live-tracking");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Live tracking data retrieved successfully',
            ])
            ->assertJsonStructure([
                'data' => [
                    'race_id',
                    'race_name',
                    'race_status',
                    'participants' => [
                        '*' => [
                            'participant_id',
                            'racer_id',
                            'racer_name',
                            'pigeon_id',
                            'pigeon_name',
                            'position',
                            'speed',
                            'is_finished',
                        ],
                    ],
                    'total_participants',
                    'finished_participants',
                    'last_update',
                ],
            ]);
    }

    /** @test */
    public function user_cannot_get_live_tracking_for_non_active_race()
    {
        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/races/{$this->race->id}/participants/live-tracking");

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Race is not currently in progress',
            ]);
    }

    /** @test */
    public function organizer_can_update_participant()
    {
        $participant = RaceParticipant::factory()->create([
            'race_id' => $this->race->id,
            'racer_id' => $this->user->id,
            'is_paid' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/v1/races/{$this->race->id}/participants/{$participant->id}", [
                'is_paid' => true,
                'notes' => 'Updated notes',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Participant updated successfully',
            ]);

        $this->assertDatabaseHas('race_participants', [
            'id' => $participant->id,
            'is_paid' => true,
            'notes' => 'Updated notes',
        ]);
    }

    /** @test */
    public function organizer_can_remove_participant()
    {
        $participant = RaceParticipant::factory()->create([
            'race_id' => $this->race->id,
            'racer_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/races/{$this->race->id}/participants/{$participant->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Participant removed successfully',
            ]);

        $this->assertDatabaseMissing('race_participants', [
            'id' => $participant->id,
        ]);
    }

    /** @test */
    public function unauthorized_user_cannot_access_participants()
    {
        $otherUser = User::factory()->create(['role' => 'racer']);

        $response = $this->actingAs($otherUser)
            ->getJson("/api/v1/races/{$this->race->id}/participants");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized to view race participants',
            ]);
    }

    /** @test */
    public function validation_works_for_registration()
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => 999, // Non-existent pigeon
                'notes' => str_repeat('a', 501), // Too long
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pigeon_id', 'notes']);
    }

    /** @test */
    public function race_automatically_closes_when_full()
    {
        $this->race->update(['max_participants' => 2]);

        // Register first participant
        $this->actingAs($this->user)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => $this->pigeon->id,
            ]);

        // Create second user and pigeon
        $otherUser = User::factory()->create(['role' => 'racer']);
        $otherPigeon = Pigeon::factory()->create(['owner_id' => $otherUser->id]);

        // Register second participant
        $this->actingAs($otherUser)
            ->postJson("/api/v1/races/{$this->race->id}/participants/register", [
                'pigeon_id' => $otherPigeon->id,
            ]);

        // Race should be closed now
        $this->race->refresh();
        $this->assertEquals('registration_closed', $this->race->status);
    }
}
