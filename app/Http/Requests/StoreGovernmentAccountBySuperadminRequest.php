<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGovernmentAccountBySuperadminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (int) $this->user()->role_id === 1;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'regex:/^(\+62|0)\d{9,12}$/'],
            'street' => ['required', 'string', 'max:255'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'village_id' => [
                'required',
                'integer',
                Rule::exists('villages', 'id')->where('district_id', $this->input('district_id')),
            ],
            'password' => ['required', 'string', 'min:8'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pemerintah harus diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Alamat email sudah digunakan.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.regex' => 'Masukkan nomor HP yang valid.',
            'street.required' => 'Alamat wajib diisi.',
            'district_id.required' => 'Kecamatan wajib dipilih.',
            'district_id.exists' => 'Kecamatan yang dipilih tidak valid.',
            'village_id.required' => 'Desa wajib dipilih.',
            'village_id.exists' => 'Desa harus berada di kecamatan yang dipilih.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
        ];
    }
}
