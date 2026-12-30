<?php

namespace Database\Seeders;

use App\Enums\ProductCondition;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Create categories
        $categories = [
            [
                'name' => 'Denim',
                'slug' => 'denim',
                'description' => 'Koleksi denim vintage dan reworked',
            ],
            [
                'name' => 'Jacket',
                'slug' => 'jacket',
                'description' => 'Jaket kulit, denim, dan vintage',
            ],
            [
                'name' => 'Dress',
                'slug' => 'dress',
                'description' => 'Gaun dan dress vintage untuk segala acara',
            ],
            [
                'name' => 'Shoes',
                'slug' => 'shoes',
                'description' => 'Sepatu vintage dan limited edition',
            ],
        ];

        foreach ($categories as $data) {
            Category::updateOrCreate(['slug' => $data['slug']], $data);
        }

        // Create collections
        $collections = [
            [
                'name' => 'Holiday Drop',
                'slug' => 'holiday-drop',
                'description' => 'Limited edition untuk musim liburan',
                'is_featured' => true,
            ],
            [
                'name' => 'Y2K Vibes',
                'slug' => 'y2k-vibes',
                'description' => 'Fashion tahun 2000an yang iconic',
                'is_featured' => true,
            ],
            [
                'name' => 'Minimal Essentials',
                'slug' => 'minimal-essentials',
                'description' => 'Basics yang timeless dan versatile',
                'is_featured' => true,
            ],
        ];

        foreach ($collections as $data) {
            Collection::updateOrCreate(['slug' => $data['slug']], $data);
        }

        // Create sample products
        $products = [
            [
                'name' => 'Vintage Levi\'s 501 Rigid Blue',
                'slug' => 'vintage-levis-501-rigid-blue',
                'description' => 'Classic 1990s Levi\'s 501 dalam kondisi sangat baik. Original label masih intact. Warna biru tua yang indah.',
                'price' => 450000,
                'compare_at_price' => 600000,
                'brand' => 'Levi\'s',
                'size_label' => 'W32 L34',
                'measurements' => [
                    'waist' => '82',
                    'inseam' => '84',
                    'length' => '104',
                ],
                'material' => '100% Cotton',
                'color' => 'Dark Blue',
                'condition' => ProductCondition::Excellent,
                'defects' => 'Tidak ada cacat.',
                'care_instructions' => 'Cuci dengan air dingin. Hindari pemutih.',
                'is_one_of_one' => true,
                'quantity' => 1,
                'is_published' => true,
                'published_at' => now()->subHours(2),
                'categories' => ['denim'],
                'collections' => ['minimal-essentials'],
            ],
            [
                'name' => 'Oversized Leather Jacket Brown',
                'slug' => 'oversized-leather-jacket-brown',
                'description' => 'Jaket kulit cokelat oversized dari era 80an. Perfect untuk layering dan statement piece.',
                'price' => 850000,
                'brand' => 'Vintage Import',
                'size_label' => 'L',
                'measurements' => [
                    'chest' => '102',
                    'length' => '72',
                    'sleeve' => '64',
                ],
                'material' => '100% Leather',
                'color' => 'Brown',
                'condition' => ProductCondition::Good,
                'defects' => 'Minimal wear di sleeve kanan. Tidak terlihat jika dipakai.',
                'care_instructions' => 'Dry clean recommended.',
                'is_one_of_one' => true,
                'quantity' => 1,
                'is_published' => true,
                'published_at' => now()->subHours(5),
                'categories' => ['jacket'],
                'collections' => ['y2k-vibes'],
            ],
            [
                'name' => 'Slip Dress Black Satin',
                'slug' => 'slip-dress-black-satin',
                'description' => 'Slip dress satin hitam yang elegan. Cocok untuk acara formal atau casual styling.',
                'price' => 320000,
                'compare_at_price' => 450000,
                'brand' => 'Vintage Boutique',
                'size_label' => 'S',
                'measurements' => [
                    'bust' => '76',
                    'waist' => '64',
                    'length' => '92',
                ],
                'material' => '100% Silk',
                'color' => 'Black',
                'condition' => ProductCondition::LikeNew,
                'defects' => 'Tidak ada cacat. Seperti baru.',
                'care_instructions' => 'Hand wash atau dry clean.',
                'is_one_of_one' => false,
                'quantity' => 3,
                'is_published' => true,
                'published_at' => now()->subHours(1),
                'categories' => ['dress'],
                'collections' => ['minimal-essentials'],
            ],
            [
                'name' => 'Dr. Martens Combat Boot Black',
                'slug' => 'dr-martens-combat-boot-black',
                'description' => 'Classic Dr. Martens combat boot hitam. Comfort dan durability yang legendaris.',
                'price' => 550000,
                'brand' => 'Dr. Martens',
                'size_label' => 'EU 39',
                'measurements' => [
                    'heel_width' => '8',
                    'toe_width' => '10',
                ],
                'material' => 'Leather Upper',
                'color' => 'Black',
                'condition' => ProductCondition::Excellent,
                'defects' => 'Minimal scuff marks di heel. Sole masih bagus.',
                'care_instructions' => 'Gunakan leather conditioner secara berkala.',
                'is_one_of_one' => false,
                'quantity' => 2,
                'is_published' => true,
                'published_at' => now()->subHours(3),
                'categories' => ['shoes'],
                'collections' => ['y2k-vibes'],
            ],
            [
                'name' => 'Baggy Jeans Wash Light Blue',
                'slug' => 'baggy-jeans-wash-light-blue',
                'description' => 'Baggy jeans light wash yang trending. Perfect untuk aesthetic Y2K yang sedang hits.',
                'price' => 380000,
                'compare_at_price' => 500000,
                'brand' => 'Gap',
                'size_label' => 'W28 L32',
                'measurements' => [
                    'waist' => '72',
                    'inseam' => '82',
                ],
                'material' => '100% Cotton',
                'color' => 'Light Blue',
                'condition' => ProductCondition::Excellent,
                'defects' => 'Tidak ada cacat.',
                'care_instructions' => 'Cuci dingin, jangan bleach.',
                'is_one_of_one' => false,
                'quantity' => 5,
                'is_published' => true,
                'published_at' => now()->subHours(4),
                'categories' => ['denim'],
                'collections' => ['holiday-drop'],
            ],
            [
                'name' => 'Polka Dot Dress Red Vintage',
                'slug' => 'polka-dot-dress-red-vintage',
                'description' => 'Polka dot dress merah vintage dengan detail button down. Sempurna untuk summer atau casual.',
                'price' => 280000,
                'brand' => 'Vintage 70s',
                'size_label' => 'M',
                'measurements' => [
                    'bust' => '84',
                    'waist' => '72',
                    'length' => '96',
                ],
                'material' => '65% Polyester 35% Cotton',
                'color' => 'Red with White Dots',
                'condition' => ProductCondition::Good,
                'defects' => 'Fading minimal di area shoulder dari sun exposure. Sangat natural untuk item vintage.',
                'care_instructions' => 'Gentle wash recommended.',
                'is_one_of_one' => true,
                'quantity' => 1,
                'is_published' => true,
                'published_at' => now()->subDays(1),
                'categories' => ['dress'],
                'collections' => [],
            ],
        ];

        foreach ($products as $data) {
            $categories = $data['categories'];
            $collections = $data['collections'];
            unset($data['categories'], $data['collections']);

            $product = Product::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );

            $product->categories()->sync(
                Category::whereIn('slug', $categories)->pluck('id')->toArray()
            );

            $product->collections()->sync(
                Collection::whereIn('slug', $collections)->pluck('id')->toArray()
            );
        }
    }
}
