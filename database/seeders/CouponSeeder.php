<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Coupon;

class CouponSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'WINGS10',
                'name' => 'خصم 10% على جميع المنتجات',
                'description' => 'خصم 10% على جميع المنتجات في المتجر',
                'type' => 'percentage',
                'value' => 10.00,
                'minimum_amount' => 100.00,
                'maximum_discount' => 50.00,
                'usage_limit' => 100,
                'starts_at' => now(),
                'expires_at' => now()->addMonths(3),
                'is_active' => true,
            ],
            [
                'code' => 'SAVE50',
                'name' => 'خصم 50 ريال',
                'description' => 'خصم 50 ريال على الطلبات أكثر من 200 ريال',
                'type' => 'fixed_amount',
                'value' => 50.00,
                'minimum_amount' => 200.00,
                'usage_limit' => 50,
                'starts_at' => now(),
                'expires_at' => now()->addMonths(2),
                'is_active' => true,
            ],
            [
                'code' => 'NEWUSER',
                'name' => 'خصم المستخدم الجديد',
                'description' => 'خصم 15% للمستخدمين الجدد',
                'type' => 'percentage',
                'value' => 15.00,
                'minimum_amount' => 50.00,
                'maximum_discount' => 100.00,
                'usage_limit' => 1,
                'starts_at' => now(),
                'expires_at' => now()->addYear(),
                'is_active' => true,
            ],
            [
                'code' => 'FOOD20',
                'name' => 'خصم على الأطعمة',
                'description' => 'خصم 20% على جميع منتجات الطعام',
                'type' => 'percentage',
                'value' => 20.00,
                'minimum_amount' => 80.00,
                'usage_limit' => 200,
                'starts_at' => now(),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ],
        ];

        foreach ($coupons as $couponData) {
            Coupon::updateOrCreate(
                ['code' => $couponData['code']],
                $couponData
            );
        }

        echo "✅ Coupons seeded successfully!\n";
    }
}