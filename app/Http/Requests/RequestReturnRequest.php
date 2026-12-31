<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RequestReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'return_reason' => ['required', 'string', 'min:10', 'max:1000'],
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'return_reason.required' => 'Alasan pengembalian wajib diisi.',
            'return_reason.min' => 'Alasan pengembalian minimal 10 karakter.',
            'images.required' => 'Unggah minimal 1 foto bukti kerusakan/ketidaksesuaian.',
            'images.min' => 'Unggah minimal 1 foto bukti.',
            'images.max' => 'Maksimal 5 foto bukti pengembalian.',
            'images.*.image' => 'Setiap bukti harus berupa file gambar.',
            'images.*.mimes' => 'Format foto bukti harus JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran tiap foto bukti maksimal 2 MB.',
        ];
    }
}
