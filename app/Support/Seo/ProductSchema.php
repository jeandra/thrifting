<?php

namespace App\Support\Seo;

use App\Models\Product;
use App\Models\ProductImage;

class ProductSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function product(Product $product): array
    {
        $url = route('products.show', $product->slug);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->description,
            'sku' => (string) $product->getKey(),
            'brand' => $product->brand === null ? null : [
                '@type' => 'Brand',
                'name' => $product->brand,
            ],
            'image' => $product->images->map(fn (ProductImage $image) => $image->url())->values()->all(),
            'url' => $url,
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => 'IDR',
                'price' => $product->price,
                'availability' => $product->isPurchasable() ? 'InStock' : 'OutOfStock',
            ],
        ], fn (mixed $value) => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public static function breadcrumbs(Product $product): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => route('home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $product->name,
                    'item' => route('products.show', $product->slug),
                ],
            ],
        ];
    }
}
