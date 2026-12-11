<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertCatalogRequest extends FormRequest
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
        $type = $this->route('type');
        $id = $this->route('record');

        return match ($type) {
            'categories' => [
                'name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')->ignore($id)],
                'slug' => ['required', 'string', 'max:140', Rule::unique('categories', 'slug')->ignore($id)],
                'description' => ['nullable', 'string', 'max:2000'],
                'is_active' => ['required', 'boolean'],
            ],
            'subcategories' => [
                'category_id' => ['required', 'integer', 'exists:categories,id'],
                'name' => [
                    'required',
                    'string',
                    'max:120',
                    Rule::unique('subcategories', 'name')->where('category_id', $this->input('category_id'))->ignore($id),
                ],
                'slug' => [
                    'required',
                    'string',
                    'max:140',
                    Rule::unique('subcategories', 'slug')->where('category_id', $this->input('category_id'))->ignore($id),
                ],
                'description' => ['nullable', 'string', 'max:2000'],
                'is_active' => ['required', 'boolean'],
            ],
            'colors' => [
                'name' => ['required', 'string', 'max:80', Rule::unique('colors', 'name')->ignore($id)],
                'hex_code' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            ],
            'sizes' => [
                'eu_size' => ['required', 'numeric', 'between:20,60', Rule::unique('sizes', 'eu_size')->ignore($id)],
                'uk_size' => ['required', 'numeric', 'between:1,20'],
                'us_size' => ['required', 'numeric', 'between:1,20'],
                'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
            ],
            default => [],
        };
    }
}
