<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Club;
use Illuminate\Support\Facades\Hash;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing clubs
        $clubs = Club::all();
        
        if ($clubs->isEmpty()) {
            $this->command->info('No clubs found. Please run ClubSeeder first.');
            return;
        }

        $members = [
            [
                'first_name' => 'أحمد',
                'last_name' => 'محمد',
                'email' => 'ahmed.mohammed@example.com',
                'phone_number' => '+966501234567',
                'role' => 'member',
                'status' => 'active',
                'subscription_type' => 'premium',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 12,
                    'wins' => 3,
                    'active_pigeons' => 8,
                    'certificates_count' => 5,
                    'join_date' => '2024-01-15',
                    'membership_number' => 'FED-2024-001',
                ],
            ],
            [
                'first_name' => 'خالد',
                'last_name' => 'عبدالله',
                'email' => 'khaled.abdullah@example.com',
                'phone_number' => '+966501234568',
                'role' => 'member',
                'status' => 'active',
                'subscription_type' => 'basic',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 8,
                    'wins' => 1,
                    'active_pigeons' => 5,
                    'certificates_count' => 3,
                    'join_date' => '2024-01-10',
                    'membership_number' => 'FED-2024-002',
                ],
            ],
            [
                'first_name' => 'محمد',
                'last_name' => 'سعد',
                'email' => 'mohammed.saad@example.com',
                'phone_number' => '+966501234569',
                'role' => 'member',
                'status' => 'pending',
                'subscription_type' => 'basic',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 0,
                    'wins' => 0,
                    'active_pigeons' => 3,
                    'certificates_count' => 0,
                    'join_date' => '2024-01-08',
                    'membership_number' => 'FED-2024-003',
                ],
            ],
            [
                'first_name' => 'عبدالرحمن',
                'last_name' => 'علي',
                'email' => 'abdulrahman.ali@example.com',
                'phone_number' => '+966501234570',
                'role' => 'member',
                'status' => 'suspended',
                'subscription_type' => 'premium',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 5,
                    'wins' => 0,
                    'active_pigeons' => 0,
                    'certificates_count' => 2,
                    'join_date' => '2024-01-05',
                    'membership_number' => 'FED-2024-004',
                    'suspension_reason' => 'مخالفة قوانين السباق',
                ],
            ],
            [
                'first_name' => 'سارة',
                'last_name' => 'أحمد',
                'email' => 'sara.ahmed@example.com',
                'phone_number' => '+966501234571',
                'role' => 'member',
                'status' => 'active',
                'subscription_type' => 'premium',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 15,
                    'wins' => 5,
                    'active_pigeons' => 12,
                    'certificates_count' => 8,
                    'join_date' => '2023-12-20',
                    'membership_number' => 'FED-2023-001',
                ],
            ],
            [
                'first_name' => 'فهد',
                'last_name' => 'الخالدي',
                'email' => 'fahad.alkhalidi@example.com',
                'phone_number' => '+966501234572',
                'role' => 'member',
                'status' => 'active',
                'subscription_type' => 'basic',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 6,
                    'wins' => 2,
                    'active_pigeons' => 4,
                    'certificates_count' => 2,
                    'join_date' => '2024-02-01',
                    'membership_number' => 'FED-2024-005',
                ],
            ],
            [
                'first_name' => 'نورا',
                'last_name' => 'السعد',
                'email' => 'nora.alsaad@example.com',
                'phone_number' => '+966501234573',
                'role' => 'member',
                'status' => 'inactive',
                'subscription_type' => 'basic',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 3,
                    'wins' => 0,
                    'active_pigeons' => 2,
                    'certificates_count' => 1,
                    'join_date' => '2024-01-20',
                    'membership_number' => 'FED-2024-006',
                ],
            ],
            [
                'first_name' => 'عبدالله',
                'last_name' => 'الغامدي',
                'email' => 'abdullah.alghamdi@example.com',
                'phone_number' => '+966501234574',
                'role' => 'member',
                'status' => 'active',
                'subscription_type' => 'premium',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 20,
                    'wins' => 8,
                    'active_pigeons' => 15,
                    'certificates_count' => 12,
                    'join_date' => '2023-11-15',
                    'membership_number' => 'FED-2023-002',
                ],
            ],
            [
                'first_name' => 'مريم',
                'last_name' => 'القحطاني',
                'email' => 'mariam.alqahtani@example.com',
                'phone_number' => '+966501234575',
                'role' => 'member',
                'status' => 'active',
                'subscription_type' => 'basic',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 9,
                    'wins' => 1,
                    'active_pigeons' => 6,
                    'certificates_count' => 4,
                    'join_date' => '2024-01-25',
                    'membership_number' => 'FED-2024-007',
                ],
            ],
            [
                'first_name' => 'يوسف',
                'last_name' => 'المطيري',
                'email' => 'youssef.almutairi@example.com',
                'phone_number' => '+966501234576',
                'role' => 'member',
                'status' => 'pending',
                'subscription_type' => 'basic',
                'club_id' => $clubs->random()->id,
                'metadata' => [
                    'races_count' => 0,
                    'wins' => 0,
                    'active_pigeons' => 1,
                    'certificates_count' => 0,
                    'join_date' => '2024-02-10',
                    'membership_number' => 'FED-2024-008',
                ],
            ],
        ];

        foreach ($members as $memberData) {
            User::updateOrCreate(
                ['email' => $memberData['email']], // Find by email
                [
                    'first_name' => $memberData['first_name'],
                    'last_name' => $memberData['last_name'],
                    'password' => Hash::make('password123'), // Default password
                    'phone_number' => $memberData['phone_number'],
                    'role' => $memberData['role'],
                    'status' => $memberData['status'],
                    'subscription_type' => $memberData['subscription_type'],
                    'club_id' => $memberData['club_id'],
                    'metadata' => $memberData['metadata'],
                    'email_verified_at' => now(),
                ]
            );
        }

        $this->command->info('Created ' . count($members) . ' members successfully!');
    }
}