<?php

namespace App\Http\Requests\Admin;

class UpdateProductRequest extends ProductRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->productRules();
    }
}
