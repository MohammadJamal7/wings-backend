<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Race;
use App\Models\User;

class RaceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first user as organizer
        $organizer = User::first();
        if (!$organizer) {
            $this->command->warn('No users found. Please run UserSeeder first.');
            return;
        }

        $races = [
            
            [
                'name' => 'سباق الرياض الكبير',
                'description' => 'سباق سنوي كبير ينظمه نادي الصقر الذهبي',
                'organizer_id' => $organizer->id,
                'type' => 'club',
                'status' => 'upcoming',
                'race_date' => now()->addDays(7),
                'registration_deadline' => now()->addDays(5),
                'release_point_name' => 'الرياض',
                'release_point_latitude' => 24.7136,
                'release_point_longitude' => 46.6753,
                'destination_name' => 'القصيم',
                'destination_latitude' => 26.3260,
                'destination_longitude' => 43.9750,
                'distance' => 300000, // 300 km
                'entry_fee' => 100,
                'max_participants' => 50,
                'weather_condition' => 'sunny',
                'temperature' => 25,
                'humidity' => 60,
                'wind_speed' => 10,
                'wind_direction' => 'north',
                'visibility' => 10.0,
                'weather_description' => 'طقس مشمس',
            ],
            [
                'name' => 'سباق جدة الدولي',
                'description' => 'سباق دولي للحمام الزاجل في جدة',
                'organizer_id' => $organizer->id,
                'type' => 'international',
                'status' => 'registration_open',
                'race_date' => now()->addDays(14),
                'registration_deadline' => now()->addDays(10),
                'release_point_name' => 'جدة',
                'release_point_latitude' => 21.4858,
                'release_point_longitude' => 39.1925,
                'destination_name' => 'مكة المكرمة',
                'destination_latitude' => 21.3891,
                'destination_longitude' => 39.8579,
                'distance' => 80000, // 80 km
                'entry_fee' => 200,
                'max_participants' => 100,
                'weather_condition' => 'cloudy',
                'temperature' => 28,
                'humidity' => 70,
                'wind_speed' => 15,
                'wind_direction' => 'south',
                'visibility' => 8.0,
                'weather_description' => 'طقس غائم جزئياً',
            ],
            [
                'name' => 'سباق الدمام المحلي',
                'description' => 'سباق محلي في المنطقة الشرقية',
                'organizer_id' => $organizer->id,
                'type' => 'club',
                'status' => 'in_progress',
                'race_date' => now()->subHours(2),
                'registration_deadline' => now()->subDays(1),
                'release_point_name' => 'الدمام',
                'release_point_latitude' => 26.4207,
                'release_point_longitude' => 50.0888,
                'destination_name' => 'الأحساء',
                'destination_latitude' => 25.4244,
                'destination_longitude' => 49.6211,
                'distance' => 120000, // 120 km
                'entry_fee' => 75,
                'max_participants' => 30,
                'weather_condition' => 'windy',
                'temperature' => 30,
                'humidity' => 50,
                'wind_speed' => 20,
                'wind_direction' => 'east',
                'visibility' => 12.0,
                'weather_description' => 'طقس عاصف',
            ],
            [
                'name' => 'سباق الخليج العربي',
                'description' => 'سباق إقليمي للخليج العربي',
                'organizer_id' => $organizer->id,
                'type' => 'federation',
                'status' => 'finished',
                'race_date' => now()->subDays(3),
                'registration_deadline' => now()->subDays(5),
                'end_date' => now()->subDays(2),
                'release_point_name' => 'الكويت',
                'release_point_latitude' => 29.3759,
                'release_point_longitude' => 47.9774,
                'destination_name' => 'البحرين',
                'destination_latitude' => 26.0667,
                'destination_longitude' => 50.5577,
                'distance' => 200000, // 200 km
                'entry_fee' => 150,
                'max_participants' => 80,
                'weather_condition' => 'sunny',
                'temperature' => 32,
                'humidity' => 45,
                'wind_speed' => 12,
                'wind_direction' => 'west',
                'visibility' => 15.0,
                'weather_description' => 'طقس مشمس وحار',
                'winner_time' => '02:15:30',
            ],
            [
                'name' => 'سباق القاهرة الدولي',
                'description' => 'سباق دولي في القاهرة',
                'organizer_id' => $organizer->id,
                'type' => 'international',
                'status' => 'cancelled',
                'race_date' => now()->addDays(21),
                'registration_deadline' => now()->addDays(15),
                'release_point_name' => 'القاهرة',
                'release_point_latitude' => 30.0444,
                'release_point_longitude' => 31.2357,
                'destination_name' => 'الإسكندرية',
                'destination_latitude' => 31.2001,
                'destination_longitude' => 29.9187,
                'distance' => 220000, // 220 km
                'entry_fee' => 300,
                'max_participants' => 120,
                'weather_condition' => 'stormy',
                'temperature' => 35,
                'humidity' => 80,
                'wind_speed' => 25,
                'wind_direction' => 'north',
                'visibility' => 5.0,
                'weather_description' => 'طقس عاصف مع أمطار',
            ],
        ];

        foreach ($races as $raceData) {
            Race::create($raceData);
        }

        $this->command->info('Created ' . count($races) . ' sample races.');
    }
}
