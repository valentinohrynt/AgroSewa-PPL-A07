<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Lender;
use App\Models\Product;
use App\Models\RentLog;
use Illuminate\Http\Request;
use App\Models\RentTransaction;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Encryption\DecryptException;

class C_HalPenyewaanKT extends Controller
{
    public function setHalPenyewaanKT()
    {
        $user = Auth::user();
        $userId = $user->id;
        $lender = Lender::getDataLenderbyUserId($userId);
        $lenderId = $lender->id;
        $product = Product::getDataProductsbyLenderId($lenderId);
        $productIds = $product->pluck('id');

        $rentTransactions = RentTransaction::getDataRentTransactionbyProductIds($productIds);

        return view('lenders.V_HalPenyewaanKT', ['rentTransactions' => $rentTransactions]);
    }

    public function SelesaiPenyewaan(Request $request, $id)
    {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        DB::transaction(function () use ($id, $lender) {
            $rentTransaction = RentTransaction::query()
                ->with('borrower')
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::query()
                ->where('lender_id', $lender->id)
                ->lockForUpdate()
                ->findOrFail($rentTransaction->product_id);

            abort_unless($rentTransaction->is_completed === 'no', 409, 'Transaksi ini sudah tidak aktif.');
            $totalPrice = RentalPricing::calculateTotal(
                (int) $product->price,
                $rentTransaction->rent_date,
                $rentTransaction->return_date
            );
            abort_unless($rentTransaction->borrower, 409, 'Data penyewa tidak ditemukan.');

            $rentTransaction->update(['is_completed' => 'yes']);

            $product->utilization = (float) $product->utilization + (float) $rentTransaction->borrower->land_area;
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

        return redirect('HalPenyewaanKT')->with('success', 'Penyewaan berhasil diselesaikan!');
    }

    public function BatalPenyewaan(Request $request, $id)
    {
        $request->validate(['total_price' => ['required', 'string']]);

        try {
            $totalPrice = Crypt::decrypt($request->input('total_price'));
        } catch (DecryptException $exception) {
            return back()->with('error', 'Terjadi kesalahan, silakan coba kembali.');
        }

        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        DB::transaction(function () use ($id, $lender, $totalPrice) {
            $rentTransaction = RentTransaction::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::query()
                ->where('lender_id', $lender->id)
                ->lockForUpdate()
                ->findOrFail($rentTransaction->product_id);

            abort_unless($rentTransaction->is_completed === 'no', 409, 'Transaksi ini sudah tidak aktif.');
            $totalPrice = RentalPricing::calculateTotal(
                (int) $product->price,
                $rentTransaction->rent_date,
                $rentTransaction->return_date
            );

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

        return redirect('HalPenyewaanKT')->with('success', 'Penyewaan berhasil dibatalkan!');
    }

    public function DataAlatKT()
    {
        return redirect('HalPenyewaanKT/HalDataAlatKT');
    }
}