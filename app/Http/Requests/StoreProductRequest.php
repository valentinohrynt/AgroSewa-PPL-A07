<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (int) $this->user()->role_id === 4;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'product_description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'product_img' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('addItemErrors', true)
        );
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama alat wajib diisi.',
            'price.required' => 'Harga sewa wajib diisi.',
            'price.integer' => 'Harga sewa harus berupa bilangan bulat.',
            'price.min' => 'Harga sewa minimal Rp1.',
            'product_img.required' => 'Gambar alat wajib diunggah.',
            'product_img.image' => 'File harus berupa gambar.',
            'product_img.mimes' => 'Format gambar yang didukung adalah JPEG, PNG, atau JPG.',
            'product_img.max' => 'Ukuran gambar maksimal 2 MB.',
            'product_img.dimensions' => 'Dimensi gambar maksimal 3000 × 3000 piksel.',
        ];
    }
}
