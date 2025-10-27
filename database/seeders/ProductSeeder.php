<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get categories
        $foodCategory = Category::where('slug', 'pigeon-food')->first();
        $medicineCategory = Category::where('slug', 'medicine-treatment')->first();
        $trackingCategory = Category::where('slug', 'tracking-devices')->first();
        $cagesCategory = Category::where('slug', 'cages-housing')->first();
        $supplementsCategory = Category::where('slug', 'supplements')->first();
        $careCategory = Category::where('slug', 'care-tools')->first();
        $toysCategory = Category::where('slug', 'toys-entertainment')->first();
        $booksCategory = Category::where('slug', 'books-magazines')->first();

        $products = [
            // غذاء الحمام
            [
                'product_id' => 'FOOD-001',
                'name' => 'غذاء الحمام الممتاز',
                'slug' => 'premium-pigeon-food',
                'description' => 'غذاء متوازن غني بالبروتين والفيتامينات للحمام',
                'short_description' => 'غذاء صحي ومتوازن',
                'category_id' => $foodCategory->id,
                'price' => 120.00,
                'discount_price' => 99.00,
                'stock_quantity' => 50,
                'sku' => 'FOOD-001',
                'brand' => 'متجر الطيور الملكي',
                'is_featured' => true,
                'rating' => 4.5,
                'review_count' => 23,
                'main_image' => 'https://via.placeholder.com/400x300?text=Pigeon+Food',
            ],
            [
                'product_id' => 'FOOD-002',
                'name' => 'عليقة الحمام الرياضي',
                'slug' => 'sport-pigeon-feed',
                'description' => 'عليقة خاصة للحمام الرياضي والسباقات',
                'short_description' => 'غذاء للحمام الرياضي',
                'category_id' => $foodCategory->id,
                'price' => 150.00,
                'stock_quantity' => 30,
                'sku' => 'FOOD-002',
                'brand' => 'الرياضة للطيور',
                'is_featured' => true,
                'rating' => 4.8,
                'review_count' => 15,
                'main_image' => 'https://via.placeholder.com/400x300?text=Sport+Feed',
            ],
            [
                'product_id' => 'FOOD-003',
                'name' => 'بذور عباد الشمس',
                'slug' => 'sunflower-seeds',
                'description' => 'بذور عباد الشمس الطازجة للحمام',
                'short_description' => 'بذور طازجة',
                'category_id' => $foodCategory->id,
                'price' => 45.00,
                'stock_quantity' => 100,
                'sku' => 'FOOD-003',
                'brand' => 'البذور الذهبية',
                'rating' => 4.2,
                'review_count' => 8,
                'main_image' => 'https://via.placeholder.com/400x300?text=Sunflower+Seeds',
            ],

            // أدوية وعلاج
            [
                'product_id' => 'MED-001',
                'name' => 'مضاد حيوي للحمام',
                'slug' => 'pigeon-antibiotic',
                'description' => 'مضاد حيوي فعال لعلاج الالتهابات',
                'short_description' => 'مضاد حيوي فعال',
                'category_id' => $medicineCategory->id,
                'price' => 65.00,
                'stock_quantity' => 30,
                'sku' => 'MED-001',
                'brand' => 'الصيدلية البيطرية',
                'rating' => 4.3,
                'review_count' => 12,
                'main_image' => 'https://via.placeholder.com/400x300?text=Antibiotic',
            ],
            [
                'product_id' => 'MED-002',
                'name' => 'فيتامينات شاملة',
                'slug' => 'complete-vitamins',
                'description' => 'مجموعة فيتامينات شاملة للحمام',
                'short_description' => 'فيتامينات شاملة',
                'category_id' => $medicineCategory->id,
                'price' => 85.00,
                'discount_price' => 75.00,
                'stock_quantity' => 25,
                'sku' => 'MED-002',
                'brand' => 'الصحة للطيور',
                'is_featured' => true,
                'rating' => 4.6,
                'review_count' => 18,
                'main_image' => 'https://via.placeholder.com/400x300?text=Vitamins',
            ],

            // أجهزة تتبع
            [
                'product_id' => 'TRACK-001',
                'name' => 'جهاز تتبع الحمام الذكي',
                'slug' => 'smart-pigeon-tracker',
                'description' => 'جهاز GPS متطور لتتبع الحمام',
                'short_description' => 'جهاز تتبع ذكي',
                'category_id' => $trackingCategory->id,
                'price' => 350.00,
                'discount_price' => 299.00,
                'stock_quantity' => 15,
                'sku' => 'TRACK-001',
                'brand' => 'تكنولوجيا الطيور',
                'is_featured' => true,
                'rating' => 4.7,
                'review_count' => 31,
                'main_image' => 'https://via.placeholder.com/400x300?text=GPS+Tracker',
            ],
            [
                'product_id' => 'TRACK-002',
                'name' => 'سوار تتبع خفيف',
                'slug' => 'light-tracking-band',
                'description' => 'سوار تتبع خفيف الوزن للحمام',
                'short_description' => 'سوار خفيف',
                'category_id' => $trackingCategory->id,
                'price' => 180.00,
                'stock_quantity' => 20,
                'sku' => 'TRACK-002',
                'brand' => 'التتبع المتقدم',
                'rating' => 4.4,
                'review_count' => 9,
                'main_image' => 'https://via.placeholder.com/400x300?text=Tracking+Band',
            ],

            // أقفاص ومساكن
            [
                'product_id' => 'CAGE-001',
                'name' => 'قفص الحمام الفاخر',
                'slug' => 'luxury-pigeon-cage',
                'description' => 'قفص فاخر ومريح للحمام',
                'short_description' => 'قفص فاخر',
                'category_id' => $cagesCategory->id,
                'price' => 450.00,
                'stock_quantity' => 8,
                'sku' => 'CAGE-001',
                'brand' => 'المساكن الذهبية',
                'is_featured' => true,
                'rating' => 4.9,
                'review_count' => 7,
                'main_image' => 'https://via.placeholder.com/400x300?text=Luxury+Cage',
            ],
            [
                'product_id' => 'CAGE-002',
                'name' => 'بيت الحمام الخشبي',
                'slug' => 'wooden-pigeon-house',
                'description' => 'بيت خشبي طبيعي للحمام',
                'short_description' => 'بيت خشبي',
                'category_id' => $cagesCategory->id,
                'price' => 320.00,
                'stock_quantity' => 12,
                'sku' => 'CAGE-002',
                'brand' => 'الخشب الطبيعي',
                'rating' => 4.5,
                'review_count' => 14,
                'main_image' => 'https://via.placeholder.com/400x300?text=Wooden+House',
            ],

            // مكملات غذائية
            [
                'product_id' => 'SUPP-001',
                'name' => 'بروتين الحمام الرياضي',
                'slug' => 'sport-pigeon-protein',
                'description' => 'مكمل بروتيني للحمام الرياضي',
                'short_description' => 'بروتين رياضي',
                'category_id' => $supplementsCategory->id,
                'price' => 95.00,
                'stock_quantity' => 40,
                'sku' => 'SUPP-001',
                'brand' => 'الرياضة المتقدمة',
                'rating' => 4.6,
                'review_count' => 11,
                'main_image' => 'https://via.placeholder.com/400x300?text=Protein+Supplement',
            ],

            // أدوات العناية
            [
                'product_id' => 'CARE-001',
                'name' => 'فرشاة تنظيف الحمام',
                'slug' => 'pigeon-cleaning-brush',
                'description' => 'فرشاة خاصة لتنظيف الحمام',
                'short_description' => 'فرشاة تنظيف',
                'category_id' => $careCategory->id,
                'price' => 25.00,
                'stock_quantity' => 60,
                'sku' => 'CARE-001',
                'brand' => 'النظافة المثالية',
                'rating' => 4.1,
                'review_count' => 6,
                'main_image' => 'https://via.placeholder.com/400x300?text=Cleaning+Brush',
            ],
            [
                'product_id' => 'CARE-002',
                'name' => 'مطهر طبيعي للحمام',
                'slug' => 'natural-pigeon-disinfectant',
                'description' => 'مطهر طبيعي آمن للحمام',
                'short_description' => 'مطهر طبيعي',
                'category_id' => $careCategory->id,
                'price' => 35.00,
                'stock_quantity' => 45,
                'sku' => 'CARE-002',
                'brand' => 'الطبيعة النقية',
                'rating' => 4.3,
                'review_count' => 13,
                'main_image' => 'https://via.placeholder.com/400x300?text=Natural+Disinfectant',
            ],

            // ألعاب وتسلية
            [
                'product_id' => 'TOY-001',
                'name' => 'ألعاب الحمام التفاعلية',
                'slug' => 'interactive-pigeon-toys',
                'description' => 'مجموعة ألعاب تفاعلية للحمام',
                'short_description' => 'ألعاب تفاعلية',
                'category_id' => $toysCategory->id,
                'price' => 55.00,
                'stock_quantity' => 35,
                'sku' => 'TOY-001',
                'brand' => 'المرح للطيور',
                'rating' => 4.4,
                'review_count' => 9,
                'main_image' => 'https://via.placeholder.com/400x300?text=Interactive+Toys',
            ],

            // كتب ومجلات
            [
                'product_id' => 'BOOK-001',
                'name' => 'دليل تربية الحمام الشامل',
                'slug' => 'complete-pigeon-breeding-guide',
                'description' => 'كتاب شامل عن تربية الحمام',
                'short_description' => 'دليل شامل',
                'category_id' => $booksCategory->id,
                'price' => 75.00,
                'stock_quantity' => 20,
                'sku' => 'BOOK-001',
                'brand' => 'دار المعرفة',
                'is_featured' => true,
                'rating' => 4.8,
                'review_count' => 25,
                'main_image' => 'https://via.placeholder.com/400x300?text=Breeding+Guide',
            ],
            [
                'product_id' => 'MAG-001',
                'name' => 'مجلة هواة الحمام',
                'slug' => 'pigeon-hobby-magazine',
                'description' => 'مجلة شهرية لهواة تربية الحمام',
                'short_description' => 'مجلة شهرية',
                'category_id' => $booksCategory->id,
                'price' => 15.00,
                'stock_quantity' => 100,
                'sku' => 'MAG-001',
                'brand' => 'مجلة الهواة',
                'rating' => 4.2,
                'review_count' => 4,
                'main_image' => 'https://via.placeholder.com/400x300?text=Hobby+Magazine',
            ],
        ];

        foreach ($products as $productData) {
            Product::updateOrCreate(
                ['slug' => $productData['slug']],
                $productData
            );
        }

        echo "✅ Products seeded successfully!\n";
    }
}