<?php

namespace Database\Seeders;

use App\Models\Device;
use App\Models\DeviceReading;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DeviceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some existing users (racers)
        $racers = User::where('role', 'racer')->take(5)->get();

        if ($racers->isEmpty()) {
            // Create some sample racers if none exist
            $racers = collect([
                User::create([
                    'first_name' => 'أحمد',
                    'last_name' => 'المتسابق',
                    'email' => 'ahmed.racer@example.com',
                    'password' => bcrypt('password'),
                    'phone_number' => '+966501234567',
                    'role' => 'racer',
                    'status' => 'active',
                ]),
                User::create([
                    'first_name' => 'محمد',
                    'last_name' => 'الطيار',
                    'email' => 'mohamed.racer@example.com',
                    'password' => bcrypt('password'),
                    'phone_number' => '+966507654321',
                    'role' => 'racer',
                    'status' => 'active',
                ]),
            ]);
        }

        // Create sample devices for each racer
        foreach ($racers as $racer) {
            // Create a master device
            $masterDevice = Device::create([
                'user_id' => $racer->id,
                'serial_number' => 'DEV-' . str_pad($racer->id * 1000 + 1, 6, '0', STR_PAD_LEFT),
                'name' => 'جهاز رئيسي - ' . $racer->first_name,
                'type' => 'master_device',
                'status' => 'active',
                'connection_status' => 'connected',
                'battery_level' => rand(80, 100),
                'firmware_version' => '1.2.3',
                'ip_address' => '192.168.1.' . rand(10, 250),
                'mac_address' => sprintf('%02x:%02x:%02x:%02x:%02x:%02x',
                    rand(0, 255), rand(0, 255), rand(0, 255),
                    rand(0, 255), rand(0, 255), rand(0, 255)),
                'settings' => [
                    'gps_interval' => 30,
                    'data_sync_interval' => 60,
                    'auto_connect' => true,
                ],
                'last_sync_at' => now()->subMinutes(rand(1, 60)),
                'is_active' => true,
            ]);

            // Create racer watch devices
            for ($i = 1; $i <= rand(2, 4); $i++) {
                $watch = Device::create([
                    'user_id' => $racer->id,
                    'serial_number' => 'DEV-' . str_pad($racer->id * 1000 + 10 + $i, 6, '0', STR_PAD_LEFT),
                    'name' => 'ساعة متسابق ' . $i . ' - ' . $racer->first_name,
                    'type' => 'racer_watch',
                    'status' => rand(0, 10) > 8 ? 'maintenance' : 'active',
                    'connection_status' => rand(0, 10) > 7 ? 'disconnected' : 'connected',
                    'battery_level' => rand(20, 100),
                    'firmware_version' => '2.1.0',
                    'settings' => [
                        'heart_rate_monitoring' => true,
                        'gps_tracking' => true,
                        'vibration_alerts' => true,
                    ],
                    'last_sync_at' => now()->subMinutes(rand(1, 120)),
                    'is_active' => true,
                ]);

                // Generate sample readings for the watch
                $this->generateSampleReadings($watch);
            }

            // Create electronic ring devices
            for ($i = 1; $i <= rand(1, 3); $i++) {
                $ring = Device::create([
                    'user_id' => $racer->id,
                    'serial_number' => 'DEV-' . str_pad($racer->id * 1000 + 100 + $i, 6, '0', STR_PAD_LEFT),
                    'name' => 'حلقة إلكترونية ' . $i . ' - ' . $racer->first_name,
                    'type' => 'electronic_ring',
                    'status' => 'active',
                    'connection_status' => rand(0, 10) > 6 ? 'disconnected' : 'connected',
                    'battery_level' => rand(30, 100),
                    'firmware_version' => '1.0.5',
                    'settings' => [
                        'pigeon_id_tracking' => true,
                        'arrival_detection' => true,
                    ],
                    'last_sync_at' => now()->subMinutes(rand(1, 180)),
                    'is_active' => true,
                ]);

                // Generate sample readings for the ring
                $this->generateSampleReadings($ring, true);
            }
        }
    }

    /**
     * Generate sample readings for a device
     */
    private function generateSampleReadings(Device $device, bool $isRing = false): void
    {
        $readingTypes = $isRing
            ? ['gps_location', 'battery_level', 'signal_strength', 'temperature']
            : ['gps_location', 'battery_level', 'heart_rate', 'acceleration'];

        // Generate readings for the last 24 hours
        for ($i = 0; $i < 24; $i++) {
            $timestamp = now()->subHours($i);

            foreach ($readingTypes as $type) {
                $readingData = [
                    'device_id' => $device->id,
                    'reading_type' => $type,
                    'recorded_at' => $timestamp,
                ];

                switch ($type) {
                    case 'gps_location':
                        $readingData = array_merge($readingData, [
                            'latitude' => 24.7136 + (rand(-100, 100) / 1000), // Riyadh area
                            'longitude' => 46.6753 + (rand(-100, 100) / 1000),
                            'altitude' => rand(500, 800),
                            'speed' => rand(0, 50),
                            'accuracy' => rand(5, 20),
                        ]);
                        break;
                    case 'battery_level':
                        $readingData['value'] = max(0, $device->battery_level - rand(0, 5));
                        $readingData['unit'] = '%';
                        break;
                    case 'heart_rate':
                        $readingData['value'] = rand(60, 120);
                        $readingData['unit'] = 'bpm';
                        break;
                    case 'signal_strength':
                        $readingData['value'] = rand(-50, -90);
                        $readingData['unit'] = 'dBm';
                        break;
                    case 'temperature':
                        $readingData['value'] = rand(20, 35);
                        $readingData['unit'] = '°C';
                        break;
                    case 'acceleration':
                        $readingData['value'] = rand(0, 10);
                        $readingData['unit'] = 'm/s²';
                        break;
                }

                DeviceReading::create($readingData);
            }
        }
    }
}