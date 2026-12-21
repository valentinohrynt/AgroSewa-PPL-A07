<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBorrowerAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^(\+62|0)\d{9,12}$/'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'nik' => ['required', 'digits_between:8,20', Rule::unique('borrowers', 'nik')],
            'street' => ['required', 'string', 'max:255'],
            'land_area' => ['required', 'numeric', 'min:0.00001', 'max:999.99999'],
            'lender_id' => ['required', 'integer', 'exists:lenders,id'],
            'village_id' => ['required', 'integer', 'exists:villages,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'phone.regex' => 'Masukkan nomor HP yang valid.',
            'nik.unique' => 'NIK sudah terdaftar. Gunakan NIK lain.',
            'username.unique' => 'Username sudah digunakan.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Alamat email sudah digunakan.',
            'land_area.min' => 'Luas lahan harus lebih besar dari nol.',
            'land_area.max' => 'Luas lahan melebihi batas maksimum.',
            'lender_id.exists' => 'Kelompok tani yang dipilih tidak valid.',
            'village_id.exists' => 'Desa yang dipilih tidak valid.',
        ];
    }
}
