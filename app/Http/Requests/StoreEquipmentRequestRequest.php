<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEquipmentRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (int) $this->user()->role_id === 4;
    }

    public function rules(): array
    {
        return [
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'product_category_id' => ['required', 'integer', 'exists:product_categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'pdf_file.required' => 'File proposal wajib diunggah.',
            'pdf_file.mimes' => 'File proposal harus berformat PDF.',
            'pdf_file.max' => 'Ukuran proposal maksimal 10 MB.',
            'product_category_id.required' => 'Jenis alat yang diajukan wajib dipilih.',
            'product_category_id.exists' => 'Jenis alat yang dipilih tidak valid.',
        ];
    }
}
