<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$p = App\Models\Product::latest('id')->first();
if ($p) {
    echo "Latest Product: ID {$p->id} - {$p->name}\n";
    $imgCount = $p->images()->count();
    echo "Image count: {$imgCount}\n";
    foreach($p->images as $img) {
        echo " - Image path: {$img->path}\n";
    }
} else {
    echo "No products found.\n";
}
