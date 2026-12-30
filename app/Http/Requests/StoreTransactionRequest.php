<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'address_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('addresses', 'id')->where('user_id', $this->user()->id)],
            'courier' => ['required', \Illuminate\Validation\Rule::in(array_keys(config('shop.couriers')))],
            'payment_method' => ['required', \Illuminate\Validation\Rule::in(array_keys(config('shop.payment_methods')))],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.min' => 'At least one transaction item is required.',
            'items.*.product_id.distinct' => 'Duplicate products are not allowed. Combine quantities into a single item.',
        ];
    }
}
