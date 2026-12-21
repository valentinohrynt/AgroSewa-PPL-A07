<?php

namespace App\\Http\\Requests;

use App\\Models\\Lender;
use Illuminate\\Foundation\\Http\\FormRequest;
use Illuminate\\Validation\\Rule;

class UpdateLenderProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && (int) $this->user()->role_id === 4
            && Lender::where('user_id', $this->user()->id)->exists();
    }

    public function rules(): array
    {
        $lender = Lender::where('user_id', $this->user()->id)->firstOrFail();
        $userId = $this->user()->id;

        return [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($userId)],
            'phone' => ['required', 'regex:/^(\\+62|0)\\d{9,12}$/'],
            'nik' => ['required', 'digits_between:8,20', Rule::unique('lenders', 'nik')->ignore($lender->id)],
            'street' => ['required', 'string', 'max:255'],
            'village_id' => ['required', 'integer', 'exists:villages,id'],
            'oldPassword' => ['required', 'string'],
            'newPassword' => ['nullable', 'string', 'min:8'],
        ];
    }
}
