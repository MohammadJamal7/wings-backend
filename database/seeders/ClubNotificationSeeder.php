<?php

namespace Database\Seeders;

use App\Models\ClubNotification;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClubNotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get club users
        $clubs = User::where('role', 'club')->limit(3)->get();

        foreach ($clubs as $club) {
            // Sample notifications
            ClubNotification::create([
                'club_id' => $club->id,
                'title' => 'طلب انضمام جديد',
                'message' => 'محمد أحمد يريد الانضمام للنادي',
                'type' => 'joinRequest',
                'priority' => 'high',
                'status' => 'unread',
                'data' => ['userId' => '123', 'userName' => 'محمد أحمد'],
            ]);

            ClubNotification::create([
                'club_id' => $club->id,
                'title' => 'استحقاق دفع اشتراك',
                'message' => 'اشتراك عضو: أحمد علي ينتهي في 2024-02-15',
                'type' => 'membershipExpiry',
                'priority' => 'normal',
                'status' => 'unread',
                'data' => ['memberId' => '456', 'memberName' => 'أحمد علي'],
            ]);

            ClubNotification::create([
                'club_id' => $club->id,
                'title' => 'سباق جديد معتمد',
                'message' => 'تم اعتماد سباق "سباق الرياض الكبير" من الاتحاد',
                'type' => 'federationMessage',
                'priority' => 'high',
                'status' => 'read',
                'data' => ['raceId' => '789', 'raceName' => 'سباق الرياض الكبير'],
                'read_at' => now()->subHours(2),
            ]);

            ClubNotification::create([
                'club_id' => $club->id,
                'title' => 'نتيجة السباق متوفرة',
                'message' => 'نتائج سباق جدة 2024 متوفرة الآن',
                'type' => 'raceResult',
                'priority' => 'normal',
                'status' => 'read',
                'data' => ['raceId' => '321', 'raceName' => 'سباق جدة 2024'],
                'read_at' => now()->subHours(5),
            ]);

            ClubNotification::create([
                'club_id' => $club->id,
                'title' => 'عضو جديد انضم',
                'message' => 'سارة محمد انضمت للنادي بنجاح',
                'type' => 'newMember',
                'priority' => 'low',
                'status' => 'read',
                'data' => ['memberId' => '654', 'memberName' => 'سارة محمد'],
                'read_at' => now()->subDay(),
            ]);

            ClubNotification::create([
                'club_id' => $club->id,
                'title' => 'صيانة جهاز مطلوبة',
                'message' => 'جهاز Master ID: DV001 بحاجة لصيانة دورية',
                'type' => 'deviceMaintenance',
                'priority' => 'high',
                'status' => 'read',
                'data' => ['deviceId' => 'DV001', 'deviceName' => 'Master Device 1'],
                'read_at' => now()->subDays(2),
            ]);
        }
    }
}
