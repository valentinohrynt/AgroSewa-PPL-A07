<?php

namespace App\Http\Requests;

use App\Models\Lender;
use App\Support\EncryptedRouteId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLenderAccountByGovernmentRequest extends FormRequest
{
    private ?Lender $targetLender = null;

    public function authorize(): bool
    {
        return $this->user() !== null && (int) $this->user()->role_id === 2;
    }

    public function rules(): array
    {
        $lender = $this->targetLender();

        return [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($lender->user_id)],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($lender->user_id)],
            'phone' => ['required', 'regex:/^(\+62|0)\d{9,12}$/'],
            'street' => ['required', 'string', 'max:255'],
            'district_id' => ['required', 'integer', 'exists:districts,id'],
            'village_id' => [
                'required',
                'integer',
                Rule::exists('villages', 'id')->where('district_id', $this->input('district_id')),
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'governmentPassword' => ['required', 'string'],
        ];
    }

    private function targetLender(): Lender
    {
        if ($this->targetLender === null) {
            $lenderId = EncryptedRouteId::resolve((string) $this->route('lender_id'));
            $this->targetLender = Lender::query()->findOrFail($lenderId);
        }

        return $this->targetLender;
    }
}
