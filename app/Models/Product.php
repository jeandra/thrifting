<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'compare_at_price',
        'brand',
        'size_label',
        'measurements',
        'material',
        'color',
        'condition',
        'defects',
        'care_instructions',
        'is_one_of_one',
        'quantity',
        'is_published',
        'published_at',
        'seo_title',
        'seo_description',
    ];

    protected $casts = [
        'price' => 'integer',
        'compare_at_price' => 'integer',
        'measurements' => 'array',
        'condition' => ProductCondition::class,
        'is_one_of_one' => 'boolean',
        'quantity' => 'integer',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * @return BelongsToMany<Collection, $this>
     */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->where('quantity', '>', 0);
    }

    public function availableQuantity(): int
    {
        return $this->quantity;
    }

    public function isPurchasable(): bool
    {
        return $this->is_published === true
            && $this->published_at?->isPast() === true
            && $this->availableQuantity() > 0;
    }

    public function isSoldOut(): bool
    {
        return $this->availableQuantity() <= 0;
    }

    public function priceMoney(): Money
    {
        return Money::fromRupiah($this->price);
    }

    public function primaryImage(): ?ProductImage
    {
        return $this->images->firstWhere('is_primary', true) ?? $this->images->first();
    }
}
