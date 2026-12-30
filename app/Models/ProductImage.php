<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'path',
        'alt_text',
        'sort_order',
        'is_primary',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_primary' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function url(): string
    {
        if (str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://')) {
            return $this->path;
        }

        // If path starts with 'build/assets/', serve directly from public
        if (str_starts_with($this->path, 'build/assets/')) {
            return '/' . $this->path;
        }

        // Handle Railway storage / local storage
        if (str_starts_with($this->path, 'products/')) {
            return asset('storage/' . $this->path);
        }
        
        return Storage::disk(config('filesystems.product_media_disk'))->url($this->path);
    }
}
