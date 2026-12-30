<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Product;
use App\Services\Catalog\ProductCatalog;
use App\Support\Seo\ProductSchema;
use Illuminate\View\View;

class ProductController
{
    public function show(string $slug, ProductCatalog $catalog): View
    {
        $product = Product::published()
            ->with(['images', 'categories'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('storefront.products.show', [
            'product' => $product,
            'related' => $catalog->related($product),
            'productSchema' => ProductSchema::product($product),
            'breadcrumbSchema' => ProductSchema::breadcrumbs($product),
        ]);
    }
}
