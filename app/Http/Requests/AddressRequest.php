<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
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
        $required = $this->isMethod('post') ? 'required' : 'sometimes|required';

        return [
            'label' => "$required|string|max:50",
            'recipient_name' => "$required|string|max:255",
            'phone' => "$required|string|max:20",
            'address' => "$required|string|max:500",
            'city' => "$required|string|max:100",
            'province' => "$required|string|max:100",
            'postal_code' => "$required|string|max:10",
            'is_default' => 'sometimes|boolean',
        ];
    }
}
