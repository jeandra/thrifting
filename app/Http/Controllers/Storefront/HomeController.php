<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Collection;
use App\Models\Product;
use Illuminate\View\View;

class HomeController
{
    public function __invoke(): View
    {
        return view('storefront.home', [
            'collections' => Collection::published()
                ->where('is_featured', true)
                ->orderBy('name')
                ->get(),
            'products' => Product::published()
                ->available()
                ->with('images')
                ->orderByDesc('published_at')
                ->limit(8)
                ->get(),
        ]);
    }
}
