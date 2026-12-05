<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'min:3', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'category' => ['nullable', 'string', 'min:2', 'max:100', 'required_without:category_id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id', 'required_without:category'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'supplier_ids' => ['sometimes', 'array'],
            'supplier_ids.*' => ['integer', 'distinct', 'exists:suppliers,id'],
        ];
    }
}
