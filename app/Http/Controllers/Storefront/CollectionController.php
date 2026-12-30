<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Collection;
use App\Services\Catalog\ProductCatalog;
use Illuminate\View\View;

class CollectionController
{
    public function index(): View
    {
        return view('storefront.collections.index', [
            'collections' => Collection::published()->orderBy('name')->get(),
        ]);
    }

    public function show(string $slug, ProductCatalog $catalog): View
    {
        $collection = Collection::published()->where('slug', $slug)->firstOrFail();

        return view('storefront.collections.show', [
            'collection' => $collection,
            'products' => $catalog->paginate(['collection' => $slug]),
        ]);
    }
}
