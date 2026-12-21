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
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'village_id' => [
                'required',
                'integer',
                Rule::exists('villages', 'id')->where('district_id', $this->input('district_id')),
            ],
            'lender_id' => [
                'required',
                'integer',
                Rule::exists('lenders', 'id')->where('village_id', $this->input('village_id')),
            ],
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
            'district_id.required' => 'Kecamatan wajib dipilih.',
            'district_id.exists' => 'Kecamatan yang dipilih tidak valid.',
            'village_id.required' => 'Desa wajib dipilih.',
            'village_id.exists' => 'Desa harus berada di kecamatan yang dipilih.',
            'lender_id.required' => 'Kelompok tani wajib dipilih.',
            'lender_id.exists' => 'Kelompok tani harus berada di desa yang dipilih.',
        ];
    }
}
