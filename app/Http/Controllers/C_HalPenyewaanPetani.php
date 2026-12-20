<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Lender;
use App\Models\Product;
use App\Models\RentLog;
use App\Models\Borrower;
use Illuminate\Http\Request;
use App\Models\RentTransaction;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Encryption\DecryptException;

class C_HalPenyewaanPetani extends Controller
{
    public function setHalPenyewaanPetani()
    {
        $user = Auth::user();
        $userId = $user->id;
        $borrower = Borrower::getDataBorrowerbyUserId($userId);
        $borrowerId = $borrower->id;
        $borrowerLenderId = $borrower->lender_id;

        $lender = Lender::getDataLenderbyId($borrowerLenderId);
        $products = Product::getDataProductsbyLenderId($borrowerLenderId);
        $rentTransactions = RentTransaction::getDataRentTransactionbyBorrowerId($borrowerId);

        Session::put('borrower_id', $borrowerId);
        return view('borrowers.V_HalPenyewaanPetani',compact('lender', 'products', 'rentTransactions') );
    }

    public function BatalPenyewaanPetani(Request $request, $id)
    {
        $borrower = Borrower::getDataBorrowerbyUserId(Auth::id());

        abort_unless($borrower, 403, 'Profil petani tidak ditemukan.');

        $request->validate([
            'total_price' => ['required', 'string'],
        ]);

        try {
            $totalPrice = Crypt::decrypt($request->input('total_price'));
        } catch (DecryptException $exception) {
            return back()->with('error', 'Terjadi kesalahan, silakan coba kembali.');
        }

        DB::transaction(function () use ($id, $borrower, $totalPrice) {
            $rentTransaction = RentTransaction::query()
                ->where('borrower_id', $borrower->id)
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($rentTransaction->is_completed === 'no', 409, 'Transaksi ini sudah tidak aktif.');

            $rentDate = Carbon::parse($rentTransaction->rent_date);
            if (now()->greaterThanOrEqualTo($rentDate->copy()->startOfDay()->subDay())) {
                abort(422, 'Pembatalan hanya dapat dilakukan paling lambat satu hari sebelum tanggal mulai penyewaan.');
            }

            $product = Product::query()->where('lender_id', $borrower->lender_id)->lockForUpdate()->findOrFail($rentTransaction->product_id);

            $rentTransaction->update(['is_completed' => 'cancelled']);

            $isCurrentlyRented = RentTransaction::query()
                ->where('product_id', $product->id)
                ->where('is_completed', 'no')
                ->where('rent_date', '<=', now()->toDateString())
                ->where('return_date', '>=', now()->toDateString())
                ->exists();

            $product->is_rented = $isCurrentlyRented ? 'yes' : 'no';
            $product->save();

            RentLog::firstOrCreate(
                ['rent_transaction_id' => $rentTransaction->id],
                [
                    'total_price' => $totalPrice,
                    'actual_return_date' => now(),
                ]
            );
        }, 3);

        return back()->with('success', 'Penyewaan berhasil dibatalkan!');
    }

    public function SewaAlat(Request $request)
    {
        $encryptedProductId = $request-> product_id;
        return redirect()->route('FormSewaAlat',['product_id'=>$encryptedProductId]);
    }
}
