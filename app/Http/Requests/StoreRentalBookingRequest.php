<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StoreRentalBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (int) $this->user()->role_id === 3;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'string', 'max:2048'],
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

    public function messages(): array
    {
        return [
            'rent_date.required' => 'Tanggal mulai sewa wajib diisi.',
            'rent_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh berada di masa lalu.',
            'return_date.required' => 'Tanggal pengembalian wajib diisi.',
            'return_date.after_or_equal' => 'Tanggal pengembalian harus sama dengan atau setelah tanggal mulai.',
        ];
    }
}
