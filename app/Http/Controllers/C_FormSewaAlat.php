<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Product;
use App\Models\Borrower;
use Illuminate\Http\Request;
use App\Models\RentTransaction;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Encryption\DecryptException;

class C_FormSewaAlat extends Controller
{
    public function setFormSewaAlat(Request $request, $product_id) // fungsi ini digunakan untuk set form sewa alat
    {
        $user = Auth::user(); // mendapatkan data user yang sedang login
        $userId = $user->id; // mendapatkan id user yang sedang login
        $borrower = Borrower::getDataBorrowerbyUserId($userId); // mendapatkan data borrower berdasarkan id
        $productId = Crypt::decrypt($product_id); // mendapatkan id product

        $rentTransactions = RentTransaction::getDataRentTransactionByProductId($productId)->get(); // mendapatkan data rent transaction berdasarkan id
        $events = []; // inisialisasi array events, ini digunakan untuk mengisi kalender di halaman FormSewaAlat
        if (!$rentTransactions->isEmpty()) { // jika data rent transaction tidak kosong 
            foreach ($rentTransactions as $transaction) { // looping data rent transaction
                $endDate = Carbon::createFromFormat('Y-m-d', $transaction->return_date)->addDay()->format('Y-m-d'); // mendapatkan tanggal pengembalian + 1 hari
                $events[] = [ // menambahkan data ke array events
                    'title' => 'Disewa', // ini adalah tulisan yang muncul di kalender
                    'start' => $transaction->rent_date, // ini adalah tanggal awal 
                    'end' => $endDate, // ini adalah tanggal akhir
                    'product_id' => $transaction->product_id, // ini adalah id product
                ];
            }
        }
        $product = Product::getDataProductsbyId($productId); // mendapatkan data product berdasarkan id

        return view('borrowers.V_FormSewaAlat', compact('product', 'events', 'borrower')); // mengembalikan view V_FormSewaAlat dengan $product, $events, $borrower
    }

    public function SewaAlatPetani(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'string'],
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
            'return_date.after_or_equal' => 'Tanggal pengembalian hanya boleh sama dengan atau lebih dari tanggal awal.',
        ]);

        try {
            $productId = Crypt::decrypt($validated['product_id']);
        } catch (DecryptException $exception) {
            return back()->withInput()->with('error', 'Data alat tidak valid. Silakan pilih alat kembali.');
        }

        $borrower = Borrower::getDataBorrowerbyUserId(Auth::id());

        if (!$borrower) {
            abort(403, 'Profil petani tidak ditemukan.');
        }

        $rentDate = Carbon::parse($validated['rent_date'])->toDateString();
        $returnDate = Carbon::parse($validated['return_date'])->toDateString();

        $result = DB::transaction(function () use ($productId, $borrower, $rentDate, $returnDate) {
            // Lock the product row so concurrent booking attempts for the same
            // equipment are serialized before checking the requested date range.
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            abort_unless(
                (int) $product->lender_id === (int) $borrower->lender_id,
                403,
                'Alat tidak tersedia untuk kelompok tani Anda.'
            );

            $hasOverlap = RentTransaction::query()
                ->where('product_id', $product->id)
                ->where('is_completed', 'no')
                ->whereDate('rent_date', '<=', $returnDate)
                ->whereDate('return_date', '>=', $rentDate)
                ->exists();

            if ($hasOverlap) {
                return false;
            }

            RentTransaction::postDataRentTransaction(
                $borrower->id,
                $product->id,
                $rentDate,
                $returnDate
            );

            if (Carbon::parse($rentDate)->isToday()) {
                $product->is_rented = 'yes';
                $product->save();
            }

            return true;
        }, 3);

        if (!$result) {
            return back()
                ->withInput()
                ->with('status', 'error')
                ->with('message', 'Maaf, alat ini sudah dibooking oleh pengguna lain pada tanggal tersebut. Silakan pilih tanggal lainnya.');
        }

        return redirect('HalPenyewaanPetani')->with('success', 'Penyewaan berhasil dibuat!');
    }
}
