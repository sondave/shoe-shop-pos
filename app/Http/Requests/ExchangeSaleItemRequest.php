<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ExchangeSaleItemRequest extends FormRequest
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
            'to_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'price_adjustment' => ['nullable', 'numeric', 'between:-99999999.99,99999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
