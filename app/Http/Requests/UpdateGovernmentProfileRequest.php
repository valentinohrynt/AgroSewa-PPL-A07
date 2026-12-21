<?php

namespace App\Http\Requests;

use App\Models\Government;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGovernmentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && (int) $this->user()->role_id === 2
            && Government::where('user_id', $this->user()->id)->exists();
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($userId)],
            'phone' => ['required', 'regex:/^(\+62|0)\d{9,12}$/'],
            'street' => ['required', 'string', 'max:255'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'village_id' => [
                'required',
                'integer',
                Rule::exists('villages', 'id')->where('district_id', $this->input('district_id')),
            ],
            'oldPassword' => ['required', 'string'],
            'newPassword' => ['nullable', 'string', 'min:8'],
        ];
    }
}
