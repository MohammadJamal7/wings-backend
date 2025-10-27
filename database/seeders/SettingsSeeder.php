<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Settings;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Federation Information Settings
        Settings::set('federation_name', 'الاتحاد السعودي للحمام الزاجل', 'string', 'federation_info', 'Federation official name');
        Settings::set('federation_email', 'info@federation.sa', 'string', 'federation_info', 'Federation contact email');
        Settings::set('federation_phone', '+966112345678', 'string', 'federation_info', 'Federation contact phone');
        Settings::set('federation_address', 'الرياض، المملكة العربية السعودية', 'string', 'federation_info', 'Federation address');
        Settings::set('federation_website', 'www.federation.sa', 'string', 'federation_info', 'Federation website');

        // Race Settings
        Settings::set('race_min_distance', 100, 'integer', 'race_settings', 'Minimum race distance in kilometers');
        Settings::set('race_max_distance', 500, 'integer', 'race_settings', 'Maximum race distance in kilometers');
        Settings::set('race_registration_fee', 50, 'integer', 'race_settings', 'Race registration fee in SAR');
        Settings::set('race_certificate_fee', 25, 'integer', 'race_settings', 'Certificate fee in SAR');
        Settings::set('race_auto_approve', false, 'boolean', 'race_settings', 'Automatically approve races');
        Settings::set('race_require_approval', true, 'boolean', 'race_settings', 'Require federation approval for races');

        // Membership Settings
        Settings::set('membership_annual_fee', 200, 'integer', 'membership_settings', 'Annual membership fee in SAR');
        Settings::set('membership_reminder_days', 30, 'integer', 'membership_settings', 'Days before renewal to send reminder');
        Settings::set('membership_auto_suspend', true, 'boolean', 'membership_settings', 'Auto suspend unpaid members');
        Settings::set('membership_card_fee', 15, 'integer', 'membership_settings', 'Membership card fee in SAR');

        // Notification Settings
        Settings::set('notification_email', true, 'boolean', 'notification_settings', 'Enable email notifications');
        Settings::set('notification_sms', true, 'boolean', 'notification_settings', 'Enable SMS notifications');
        Settings::set('notification_push', true, 'boolean', 'notification_settings', 'Enable push notifications');
        Settings::set('notification_daily_reports', true, 'boolean', 'notification_settings', 'Enable daily reports');
        Settings::set('notification_weekly_reports', true, 'boolean', 'notification_settings', 'Enable weekly reports');

        // System Settings
        Settings::set('system_maintenance_mode', false, 'boolean', 'system_settings', 'Enable maintenance mode');
        Settings::set('system_backup_frequency', 'daily', 'string', 'system_settings', 'Backup frequency');
        Settings::set('system_data_retention_days', 365, 'integer', 'system_settings', 'Data retention period in days');
        Settings::set('system_max_file_size_mb', 10, 'integer', 'system_settings', 'Maximum file size in MB');

        echo "✅ Settings seeded successfully!\n";
    }
}
