<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductImagesSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $imageMapping = [
            'vintage-levis-501-rigid-blue' => 'leather racing jacket.jpg',
            'oversized-leather-jacket-brown' => 'Custom leather jacket gril.jpg',
            'slip-dress-black-satin' => 'ceongsam.jpg',
            'dr-martens-combat-boot-black' => 'leather jacket.jpg',
            'baggy-jeans-wash-light-blue' => 'sweet pants.jpg',
            'polka-dot-dress-red-vintage' => 'sweet pants 2.jpg',
        ];

        foreach ($imageMapping as $productSlug => $imageName) {
            $product = Product::where('slug', $productSlug)->first();
            
            if (!$product) {
                continue;
            }

            $imagePath = 'public/build/assets/' . $imageName;
            $fullPath = base_path($imagePath);

            if (!file_exists($fullPath)) {
                continue;
            }

            // Delete existing images
            $product->images()->delete();

            // Add new image - gunakan path langsung dari public
            ProductImage::create([
                'product_id' => $product->id,
                'path' => 'build/assets/' . $imageName,
                'alt_text' => $product->name,
                'is_primary' => true,
                'sort_order' => 1,
            ]);

            $this->command->line("Added image for: {$product->name}");
        }
    }
}
