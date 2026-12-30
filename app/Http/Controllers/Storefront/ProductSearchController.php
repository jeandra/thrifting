<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductCondition;
use App\Http\Requests\Storefront\ProductSearchRequest;
use App\Models\Category;
use App\Services\Catalog\ProductCatalog;
use Illuminate\View\View;

class ProductSearchController
{
    public function __invoke(ProductSearchRequest $request, ProductCatalog $catalog): View
    {
        $filters = $request->validated();

        return view('storefront.search', [
            'products' => $catalog->paginate($filters),
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(),
            'conditions' => ProductCondition::cases(),
        ]);
    }
}
