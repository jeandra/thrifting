<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Category;
use App\Services\Catalog\ProductCatalog;
use Illuminate\View\View;

class CategoryController
{
    public function show(string $slug, ProductCatalog $catalog): View
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        return view('storefront.categories.show', [
            'category' => $category,
            'products' => $catalog->paginate(['category' => $slug]),
        ]);
    }
}
