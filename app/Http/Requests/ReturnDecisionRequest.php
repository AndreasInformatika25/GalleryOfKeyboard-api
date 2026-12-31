<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:approve,reject'],
            'return_note' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
            'restock' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'return_note.required_if' => 'Catatan alasan wajib diisi saat menolak pengembalian.',
        ];
    }
}
