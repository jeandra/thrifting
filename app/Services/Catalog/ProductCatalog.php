<?php

namespace App\Services\Catalog;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductCatalog
{
    /**
     * @param  array{q?: string|null, category?: string|null, collection?: string|null, size?: string|null, condition?: string|null, sort?: string|null, per_page?: int|null}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->published()
            ->available()
            ->with(['images', 'categories']);

        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

            $query->where(function (Builder $query) use ($like) {
                $query->whereLike('name', $like)
                    ->orWhereLike('brand', $like)
                    ->orWhereLike('description', $like);
            });
        }

        foreach (['category' => 'categories', 'collection' => 'collections'] as $key => $relation) {
            $slug = $filters[$key] ?? null;

            if ($slug) {
                $query->whereHas($relation, fn (Builder $query) => $query->where('slug', $slug));
            }
        }

        if (! empty($filters['size'])) {
            $query->where('size_label', $filters['size']);
        }

        if (! empty($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->orderByDesc('published_at'),
        };

        return $query->paginate((int) ($filters['per_page'] ?? 12))->withQueryString();
    }

    public function related(Product $product, int $limit = 4): Collection
    {
        $base = Product::query()
            ->published()
            ->available()
            ->whereKeyNot($product->getKey())
            ->with('images');

        $categoryIds = $product->categories->modelKeys();

        $sameCategory = (clone $base)
            ->when($categoryIds, fn (Builder $query) => $query->whereHas(
                'categories',
                fn (Builder $query) => $query->whereIn('categories.id', $categoryIds),
            ))
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();

        if ($sameCategory->count() >= $limit) {
            return $sameCategory;
        }

        $fill = (clone $base)
            ->whereNotIn('id', $sameCategory->modelKeys())
            ->orderByDesc('published_at')
            ->limit($limit - $sameCategory->count())
            ->get();

        return $sameCategory->concat($fill);
    }
}
