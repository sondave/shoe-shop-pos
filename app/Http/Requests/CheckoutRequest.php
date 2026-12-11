<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (float) $this->input('discount', 0) <= 0
            || $this->user()?->can('pos.apply_discount') === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'discount' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'discount_reason' => ['nullable', 'string', 'max:1000'],
            'mpesa_reference' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.price_mode' => ['required', 'in:retail,wholesale'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'payments' => ['required', 'array', 'min:1', 'max:2'],
            'payments.*.method' => ['required', 'in:cash,mpesa', 'distinct'],
            'payments.*.amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
        ];
    }
}
