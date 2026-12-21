<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateRentalDatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (int) $this->user()->role_id === 4;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('editTransactionErrors', true)
                ->with('editTransactionId', $this->route('id'))
        );
    }

    public function rules(): array
    {
        return [
            'rent_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => [
                'required',
                'date',
                'after_or_equal:rent_date',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    try {
                        $start = Carbon::parse($this->input('rent_date'))->startOfDay();
                        $end = Carbon::parse($value)->startOfDay();
                    } catch (\Throwable) {
                        return;
                    }

                    if ($start->diffInDays($end) > 2) {
                        $fail('Maksimal lama penyewaan adalah tiga hari kalender.');
                    }
                },
            ],
        ];
    }
}
