<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'غذاء الحمام',
                'slug' => 'pigeon-food',
                'description' => 'أفضل أنواع الأعلاف والغذاء للحمام',
                'icon' => '🍞',
                'sort_order' => 1,
            ],
            [
                'name' => 'أدوية وعلاج',
                'slug' => 'medicine-treatment',
                'description' => 'أدوية بيطرية وعلاجات للحمام',
                'icon' => '💊',
                'sort_order' => 2,
            ],
            [
                'name' => 'أجهزة تتبع',
                'slug' => 'tracking-devices',
                'description' => 'أجهزة GPS وتتبع للحمام',
                'icon' => '📡',
                'sort_order' => 3,
            ],
            [
                'name' => 'أقفاص ومساكن',
                'slug' => 'cages-housing',
                'description' => 'أقفاص ومساكن مريحة للحمام',
                'icon' => '🏠',
                'sort_order' => 4,
            ],
            [
                'name' => 'مكملات غذائية',
                'slug' => 'supplements',
                'description' => 'فيتامينات ومكملات غذائية',
                'icon' => '💊',
                'sort_order' => 5,
            ],
            [
                'name' => 'أدوات العناية',
                'slug' => 'care-tools',
                'description' => 'أدوات العناية والنظافة',
                'icon' => '🧽',
                'sort_order' => 6,
            ],
            [
                'name' => 'ألعاب وتسلية',
                'slug' => 'toys-entertainment',
                'description' => 'ألعاب وأدوات تسلية للحمام',
                'icon' => '🎪',
                'sort_order' => 7,
            ],
            [
                'name' => 'كتب ومجلات',
                'slug' => 'books-magazines',
                'description' => 'كتب ومجلات عن تربية الحمام',
                'icon' => '📚',
                'sort_order' => 8,
            ],
        ];

        foreach ($categories as $categoryData) {
            Category::updateOrCreate(
                ['slug' => $categoryData['slug']],
                $categoryData
            );
        }

        echo "✅ Categories seeded successfully!\n";
    }
}