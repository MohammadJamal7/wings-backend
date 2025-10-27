<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class CompanyProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a company user with profile data
        User::create([
            'first_name' => 'شركة',
            'last_name' => 'وينجز للتكنولوجيا',
            'email' => 'info@wings-tech.com',
            'password' => Hash::make('password123'),
            'phone_number' => '+966 50 123 4567',
            'role' => 'company',
            'status' => 'active',
            'subscription_type' => 'premium',
            'address' => 'الرياض، المملكة العربية السعودية',
            'website' => 'www.wings-tech.com',
            'tax_number' => '300012345600003',
            'commercial_register' => 'CR123456789',
            'founded_year' => 2020,
            'employees_count' => 25,
            'description' => 'شركة متخصصة في تطوير حلول تكنولوجية لإدارة سباقات الحمام وتتبع الطيور باستخدام أحدث التقنيات.',
        ]);

        // Create additional company users for testing
        User::create([
            'first_name' => 'شركة',
            'last_name' => 'الطيران الذهبي',
            'email' => 'info@golden-aviation.com',
            'password' => Hash::make('password123'),
            'phone_number' => '+966 50 987 6543',
            'role' => 'company',
            'status' => 'active',
            'subscription_type' => 'basic',
            'address' => 'جدة، المملكة العربية السعودية',
            'website' => 'www.golden-aviation.com',
            'tax_number' => '300098765400003',
            'commercial_register' => 'CR987654321',
            'founded_year' => 2018,
            'employees_count' => 15,
            'description' => 'شركة رائدة في مجال إدارة سباقات الحمام وتنظيم الفعاليات الرياضية.',
        ]);

        User::create([
            'first_name' => 'شركة',
            'last_name' => 'أجنحة النجاح',
            'email' => 'info@success-wings.com',
            'password' => Hash::make('password123'),
            'phone_number' => '+966 50 555 7777',
            'role' => 'company',
            'status' => 'active',
            'subscription_type' => 'enterprise',
            'address' => 'الدمام، المملكة العربية السعودية',
            'website' => 'www.success-wings.com',
            'tax_number' => '300055577700003',
            'commercial_register' => 'CR555777999',
            'founded_year' => 2015,
            'employees_count' => 50,
            'description' => 'شركة متخصصة في تطوير أنظمة تتبع الطيور وإدارة النوادي الرياضية.',
        ]);
    }
}
