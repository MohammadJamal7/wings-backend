<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Club;

class ClubSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clubs = [
            [
                'name' => 'نادي الصقر الذهبي',
                'location' => 'الرياض',
                'description' => 'نادي متخصص في تربية وسباق الحمام الزاجل',
                'status' => 'active',
                'created_by' => 1,
                'president' => 'أحمد محمد الأحمد',
                'contact_phone' => '+966501234567',
                'contact_email' => 'info@falcons-club.com',
                'address' => 'الرياض، المملكة العربية السعودية',
                'established_date' => '2020-01-15',
                'subscription_plan' => 'premium',
                'subscription_status' => 'active',
                'subscription_amount' => 5000.00,
                'subscription_start_date' => '2024-01-01',
                'subscription_expires_at' => '2024-12-31',
                'members_count' => 150,
                'active_members' => 142,
                'races_count' => 25,
                'total_pigeons' => 1200,
                'master_devices_count' => 8,
                'clocks_count' => 12,
                'total_devices' => 20,
                'participating_pigeons' => 850,
                'avg_pigeons_per_race' => 34,
                'min_pigeons_per_race' => 10,
                'max_pigeons_per_race' => 100,
                'total_participants' => 25,
                'achievements' => [
                    'المركز الأول في بطولة الاتحاد 2023',
                    'أفضل نادي في التنظيم 2023',
                    'جائزة التميز في الإدارة 2022',
                ],
                'recent_activities' => [
                    [
                        'type' => 'race',
                        'title' => 'سباق الربيع الكبير',
                        'date' => '2024-03-15',
                        'participants' => 45,
                    ],
                    [
                        'type' => 'member',
                        'title' => 'انضمام عضو جديد',
                        'date' => '2024-03-10',
                        'member_name' => 'خالد العتيبي',
                    ],
                ],
            ],
            [
                'name' => 'نادي الحمام الطائر',
                'location' => 'جدة',
                'description' => 'أقدم نادي للحمام الزاجل في المنطقة الغربية',
                'status' => 'active',
                'created_by' => 1,
                'president' => 'محمد علي السعد',
                'contact_phone' => '+966502345678',
                'contact_email' => 'info@flying-pigeons.com',
                'address' => 'جدة، المملكة العربية السعودية',
                'established_date' => '2018-05-20',
                'subscription_plan' => 'basic',
                'subscription_status' => 'active',
                'subscription_amount' => 3000.00,
                'subscription_start_date' => '2024-01-01',
                'subscription_expires_at' => '2024-12-31',
                'members_count' => 85,
                'active_members' => 78,
                'races_count' => 14,
                'total_pigeons' => 650,
                'master_devices_count' => 5,
                'clocks_count' => 8,
                'total_devices' => 13,
                'participating_pigeons' => 420,
                'avg_pigeons_per_race' => 30,
                'min_pigeons_per_race' => 15,
                'max_pigeons_per_race' => 60,
                'total_participants' => 14,
                'achievements' => [
                    'المركز الثاني في بطولة المنطقة الغربية 2023',
                    'جائزة أفضل نادي تراثي 2022',
                ],
                'recent_activities' => [
                    [
                        'type' => 'race',
                        'title' => 'سباق البحر الأحمر',
                        'date' => '2024-03-12',
                        'participants' => 38,
                    ],
                ],
            ],
            [
                'name' => 'نادي الأجنحة الفضية',
                'location' => 'الدمام',
                'description' => 'نادي حديث متخصص في السباقات الدولية',
                'status' => 'active',
                'created_by' => 1,
                'president' => 'علي أحمد الخالد',
                'contact_phone' => '+966503456789',
                'contact_email' => 'info@silver-wings.com',
                'address' => 'الدمام، المملكة العربية السعودية',
                'established_date' => '2021-08-10',
                'subscription_plan' => 'standard',
                'subscription_status' => 'active',
                'subscription_amount' => 4000.00,
                'subscription_start_date' => '2024-01-01',
                'subscription_expires_at' => '2024-12-31',
                'members_count' => 95,
                'active_members' => 88,
                'races_count' => 18,
                'total_pigeons' => 800,
                'master_devices_count' => 6,
                'clocks_count' => 10,
                'total_devices' => 16,
                'participating_pigeons' => 520,
                'avg_pigeons_per_race' => 29,
                'min_pigeons_per_race' => 12,
                'max_pigeons_per_race' => 75,
                'total_participants' => 18,
                'achievements' => [
                    'المركز الأول في السباق الدولي 2023',
                    'أفضل نادي حديث 2023',
                ],
                'recent_activities' => [
                    [
                        'type' => 'race',
                        'title' => 'سباق الخليج الدولي',
                        'date' => '2024-03-08',
                        'participants' => 52,
                    ],
                ],
            ],
        ];

        foreach ($clubs as $club) {
            Club::create($club);
        }
    }
}