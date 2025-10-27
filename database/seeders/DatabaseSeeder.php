<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Seed clubs
        $this->call(ClubSeeder::class);
        
        // Seed members
        $this->call(MemberSeeder::class);
        
        // Seed races
        $this->call(RaceSeeder::class);
        
        // Seed settings
        $this->call(SettingsSeeder::class);
        
        // Seed system users
        $this->call(SystemUserSeeder::class);
        
        // Seed company clubs
        $this->call(CompanyClubSeeder::class);
        
        // Seed company profiles
        $this->call(CompanyProfileSeeder::class);
    }
}
