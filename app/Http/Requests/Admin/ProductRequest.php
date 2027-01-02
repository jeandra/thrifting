<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductCondition;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function productRules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->getKey() : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash', Rule::unique('products', 'slug')->ignore($productId)],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'compare_at_price' => ['nullable', 'integer', 'min:0', 'max:1000000000', 'gt:price'],
            'condition' => ['required', Rule::enum(ProductCondition::class)],
            'brand' => ['nullable', 'string', 'max:80'],
            'size_label' => ['nullable', 'string', 'max:50'],
            'material' => ['nullable', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:50'],
            'defects' => ['nullable', 'string', 'max:2000'],
            'care_instructions' => ['nullable', 'string', 'max:2000'],
            'is_one_of_one' => ['sometimes', 'boolean'],
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
            'is_published' => ['sometimes', 'boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'collection_ids' => ['nullable', 'array'],
            'collection_ids.*' => ['integer', 'exists:collections,id'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_url' => ['nullable', 'string', 'max:500'],
        ];
    }
}
