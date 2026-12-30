<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class CheckProductStatus extends Command
{
    protected $signature = 'debug:check-product-status';

    public function handle(): int
    {
        $products = Product::all(['id', 'name', 'is_published', 'quantity', 'published_at']);

        $this->line('=== All Products ===');
        foreach ($products as $product) {
            $this->line(
                $product->name . 
                ' | Published: ' . ($product->is_published ? 'YES' : 'NO') . 
                ' | Qty: ' . $product->quantity . 
                ' | Published At: ' . $product->published_at
            );
        }

        return 0;
    }
}
