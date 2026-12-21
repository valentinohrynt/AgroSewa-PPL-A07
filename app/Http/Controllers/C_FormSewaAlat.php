<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRentalBookingRequest;
use App\Models\Borrower;
use App\Models\Product;
use App\Models\RentTransaction;
use App\Services\RentalService;
use App\Support\EncryptedRouteId;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class C_FormSewaAlat extends Controller
{
    public function setFormSewaAlat(Request $request, $product_id)
    {
        $borrower = Borrower::getDataBorrowerbyUserId(Auth::id());
        abort_unless($borrower, 403, 'Profil petani tidak ditemukan.');

        $productId = EncryptedRouteId::resolve((string) $product_id);
        $product = Product::query()
            ->where('lender_id', $borrower->lender_id)
            ->findOrFail($productId);

        $rentTransactions = RentTransaction::getDataRentTransactionbyProductId($productId)->get();
        $events = [];

        foreach ($rentTransactions as $transaction) {
            $events[] = [
                'title' => 'Disewa',
                'start' => $transaction->rent_date,
                'end' => Carbon::parse($transaction->return_date)->addDay()->toDateString(),
                'product_id' => $transaction->product_id,
            ];
        }

        return view('borrowers.V_FormSewaAlat', compact('product', 'events', 'borrower'));
    }

    public function SewaAlatPetani(
        StoreRentalBookingRequest $request,
        RentalService $rentalService
    ) {
        $borrower = Borrower::getDataBorrowerbyUserId(Auth::id());
        abort_unless($borrower, 403, 'Profil petani tidak ditemukan.');

        $validated = $request->validated();
        $productId = EncryptedRouteId::resolve($validated['product_id']);
        $rentDate = Carbon::parse($validated['rent_date'])->toDateString();
        $returnDate = Carbon::parse($validated['return_date'])->toDateString();

        $transaction = $rentalService->book(
            $borrower,
            $productId,
            $rentDate,
            $returnDate
        );

        if ($transaction === null) {
            return back()
                ->withInput()
                ->with('status', 'error')
                ->with('message', 'Alat sudah dibooking pada tanggal tersebut. Silakan pilih tanggal lain.');
        }

        return redirect('HalPenyewaanPetani')
            ->with('success', 'Penyewaan berhasil dibuat.');
    }
}
