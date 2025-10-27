<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SystemUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create system admin users
        $users = [
            [
                'first_name' => 'أحمد',
                'last_name' => 'محمد',
                'email' => 'ahmed@wings.com',
                'role' => 'admin',
                'status' => 'active',
                'password' => Hash::make('password123'),
                'created_at' => now()->subDays(30),
            ],
            [
                'first_name' => 'سارة',
                'last_name' => 'علي',
                'email' => 'sara@wings.com',
                'role' => 'supervisor',
                'status' => 'active',
                'password' => Hash::make('password123'),
                'created_at' => now()->subDays(25),
            ],
            [
                'first_name' => 'محمد',
                'last_name' => 'خالد',
                'email' => 'mohamed@wings.com',
                'role' => 'user',
                'status' => 'inactive',
                'password' => Hash::make('password123'),
                'created_at' => now()->subDays(20),
            ],
            [
                'first_name' => 'فاطمة',
                'last_name' => 'أحمد',
                'email' => 'fatima@wings.com',
                'role' => 'user',
                'status' => 'active',
                'password' => Hash::make('password123'),
                'created_at' => now()->subDays(15),
            ],
            [
                'first_name' => 'عمر',
                'last_name' => 'حسن',
                'email' => 'omar@wings.com',
                'role' => 'supervisor',
                'status' => 'suspended',
                'password' => Hash::make('password123'),
                'created_at' => now()->subDays(10),
            ],
            [
                'first_name' => 'نور',
                'last_name' => 'الدين',
                'email' => 'nour@wings.com',
                'role' => 'admin',
                'status' => 'active',
                'password' => Hash::make('password123'),
                'created_at' => now()->subDays(8),
            ],
            [
                'first_name' => 'ريم',
                'last_name' => 'السعد',
                'email' => 'reem@wings.com',
                'role' => 'user',
                'status' => 'active',
                'password' => Hash::make('password123'),
                'created_at' => now()->subDays(5),
            ],
            [
                'first_name' => 'خالد',
                'last_name' => 'المطيري',
                'email' => 'khalid@wings.com',
                'role' => 'supervisor',
                'status' => 'active',
                'password' => Hash::make('password123'),
                'created_at' => now()->subDays(3),
            ],
        ];

        foreach ($users as $userData) {
            User::create($userData);
        }

        $this->command->info('System users seeded successfully!');
    }
}
