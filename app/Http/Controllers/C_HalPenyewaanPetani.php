<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\Lender;
use App\Models\Product;
use App\Models\RentLog;
use App\Models\RentTransaction;
use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class C_HalPenyewaanPetani extends Controller
{
    public function setHalPenyewaanPetani()
    {
        $borrower = Borrower::getDataBorrowerbyUserId(Auth::id());
        abort_unless($borrower, 403, 'Profil petani tidak ditemukan.');

        $lender = Lender::with('village.district')->findOrFail($borrower->lender_id);
        $products = Product::query()
            ->withCurrentRentalStatus()
            ->where('lender_id', $borrower->lender_id)
            ->orderBy('name')
            ->paginate(12, ['*'], 'product_page')
            ->withQueryString();
        $rentTransactions = RentTransaction::query()
            ->with('product')
            ->where('borrower_id', $borrower->id)
            ->where('is_completed', 'no')
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'rent_page')
            ->withQueryString();

        Session::put('borrower_id', $borrower->id);

        return view(
            'borrowers.V_HalPenyewaanPetani',
            compact('lender', 'products', 'rentTransactions')
        );
    }

    public function BatalPenyewaanPetani(
        Request $request,
        $id,
        RentalService $rentalService
    ) {
        $borrower = Borrower::getDataBorrowerbyUserId(Auth::id());
        abort_unless($borrower, 403, 'Profil petani tidak ditemukan.');

        $transaction = RentTransaction::query()->findOrFail($id);
        $this->authorize('cancelByBorrower', $transaction);

        $rentalService->cancelByBorrower($borrower, (int) $id);

        return back()->with('success', 'Penyewaan berhasil dibatalkan.');
    }

    public function SewaAlat(Request $request)
    {
        $encryptedProductId = $request->input('product_id');

        return redirect()->route('FormSewaAlat', [
            'product_id' => $encryptedProductId,
        ]);
    }
}
