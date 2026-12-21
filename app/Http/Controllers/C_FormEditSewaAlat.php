<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Lender;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Models\RentTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class C_FormEditSewaAlat extends Controller
{
    public function EditSewaAlat(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'rent_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => [
                'required',
                'date',
                'after_or_equal:rent_date',
                function ($attribute, $value, $fail) use ($request) {
                    $rentDate = Carbon::parse($request->input('rent_date'));
                    $returnDate = Carbon::parse($value);

                    if ($rentDate->diffInDays($returnDate) > 2) {
                        $fail('Maaf, maksimal lama penyewaan atau peminjaman adalah 3 hari.');
                    }
                },
            ],
        ], [
            'rent_date.required' => 'Tanggal awal harus diisi.',
            'rent_date.after_or_equal' => 'Tanggal awal tidak boleh berada di masa lalu.',
            'return_date.required' => 'Tanggal pengembalian harus diisi.',
            'return_date.after_or_equal' => 'Tanggal pengembalian harus sama dengan atau lebih dari tanggal awal.',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('editTransactionErrors', true)
                ->with('editTransactionId', $id);
        }

        $validated = $validator->validated();

        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $rentDate = Carbon::parse($validated['rent_date'])->toDateString();
        $returnDate = Carbon::parse($validated['return_date'])->toDateString();

        $updated = DB::transaction(function () use ($id, $lender, $rentDate, $returnDate) {
            // The route ID is a rent transaction ID, not a product ID.
            $rentTransaction = RentTransaction::query()
                ->whereKey($id)
                ->where('is_completed', 'no')
                ->lockForUpdate()
                ->firstOrFail();

            // Lock the lender-owned product to serialize edits with new bookings.
            $product = Product::query()
                ->where('lender_id', $lender->id)
                ->lockForUpdate()
                ->findOrFail($rentTransaction->product_id);

            $hasOverlap = RentTransaction::query()
                ->where('product_id', $product->id)
                ->where('is_completed', 'no')
                ->where('id', '!=', $rentTransaction->id)
                ->where('rent_date', '<=', $returnDate)
                ->where('return_date', '>=', $rentDate)
                ->exists();

            if ($hasOverlap) {
                return false;
            }

            $rentTransaction->update([
                'rent_date' => $rentDate,
                'return_date' => $returnDate,
            ]);

            $isCurrentlyRented = RentTransaction::query()
                ->where('product_id', $product->id)
                ->where('is_completed', 'no')
                ->where('rent_date', '<=', now()->toDateString())
                ->where('return_date', '>=', now()->toDateString())
                ->exists();

            $product->is_rented = $isCurrentlyRented ? 'yes' : 'no';
            $product->save();

            return true;
        }, 3);

        if (!$updated) {
            return back()
                ->withInput()
                ->with('error', 'Maaf, alat ini sudah dibooking pada tanggal tersebut. Silakan pilih tanggal lain.');
        }

        return back()->with('success', 'Sukses, data berhasil diedit.');
    }
}
