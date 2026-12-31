<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GetTransactionsRequest extends FormRequest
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
            'search' => 'nullable|string',
            'limit' => 'nullable|integer|min:1|max:100',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'status' => 'nullable|in:menunggu_pembayaran,dibayar,diproses,dikirim,sampai,pengembalian_diajukan,dikembalikan,selesai,dibatalkan',
            'sort_by' => 'nullable|in:created_at,total',
            'sort_order' => 'nullable|in:asc,desc',
        ];
    }
}
