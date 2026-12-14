<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $attributes = [
        'is_published' => true,
    ];

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'price',
        'compare_at_price',
        'quantity',
        'condition_grade',
        'material',
        'color',
        'size_label',
        'actual_measurements',
        'material_care',
        'color_fade_notes',
        'brand',
        'condition_notes',
        'defects_visible',
        'shipping_notes',
        'is_published',
        'published_at',
        'category_id',
    ];

    protected $casts = [
        'price' => 'integer',
        'compare_at_price' => 'integer',
        'actual_measurements' => 'array',
    ];

    public function is_one_of_one(): bool
    {
        return is_null($this->quantity) || $this->quantity == 1;
    }

    public function is_available(): bool
    {
        if (is_null($this->quantity)) {
            return $this->is_published;
        }
        return $this->is_published && $this->quantity > 0;
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_published', true)->where('quantity', '>', 0);
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}