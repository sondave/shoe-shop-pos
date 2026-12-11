<?php

namespace App\Http\Requests;

use App\Models\ProductVariant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', 'exists:subcategories,id'],
            'name' => ['required', 'string', 'max:180'],
            'brand' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*' => ['array:id,color_id,size_id,sku,barcode,cost_price,retail_price,wholesale_price,reorder_level'],
            'variants.*.id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'variants.*.color_id' => ['required', 'integer', 'exists:colors,id'],
            'variants.*.size_id' => ['required', 'integer', 'exists:sizes,id'],
            'variants.*.sku' => ['required', 'string', 'max:120'],
            'variants.*.barcode' => ['nullable', 'string', 'max:120'],
            'variants.*.cost_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'variants.*.retail_price' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'variants.*.wholesale_price' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'variants.*.reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $product = $this->route('product');
                $categoryId = (int) $this->input('category_id');
                $subcategoryId = $this->input('subcategory_id');

                if ($subcategoryId !== null && (int) $this->input('subcategory_id') > 0) {
                    $subcategoryMatchesCategory = \App\Models\Subcategory::query()
                        ->whereKey($subcategoryId)
                        ->where('category_id', $categoryId)
                        ->exists();

                    if (! $subcategoryMatchesCategory) {
                        $validator->errors()->add('subcategory_id', 'The selected subcategory does not belong to this category.');
                    }
                }

                $combinations = [];
                $submittedValues = ['sku' => [], 'barcode' => []];

                foreach ($this->input('variants', []) as $index => $variant) {
                    $variantId = $variant['id'] ?? null;

                    if ($variantId !== null) {
                        $belongsToProduct = ProductVariant::query()
                            ->whereKey($variantId)
                            ->where('product_id', $product?->id)
                            ->exists();

                        if (! $belongsToProduct) {
                            $validator->errors()->add("variants.{$index}.id", 'The selected variant is not part of this product.');
                        }
                    }

                    foreach (['sku', 'barcode'] as $field) {
                        $value = $variant[$field] ?? null;

                        if ($value === null || $value === '') {
                            continue;
                        }

                        if (isset($submittedValues[$field][$value])) {
                            $validator->errors()->add("variants.{$index}.{$field}", "Each {$field} must be unique.");
                        }

                        $submittedValues[$field][$value] = true;

                        $duplicate = ProductVariant::query()
                            ->where($field, $value)
                            ->when($variantId, fn ($query) => $query->where('id', '!=', $variantId))
                            ->exists();

                        if ($duplicate) {
                            $validator->errors()->add("variants.{$index}.{$field}", "This {$field} is already in use.");
                        }
                    }

                    $combination = ($variant['color_id'] ?? '').':'.($variant['size_id'] ?? '');

                    if (isset($combinations[$combination])) {
                        $validator->errors()->add("variants.{$index}.size_id", 'Each color and size combination must be unique.');
                    }

                    $combinations[$combination] = true;
                }
            },
        ];
    }
}
