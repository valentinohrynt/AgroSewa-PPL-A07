<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\RentTransaction;
use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class C_HalPenyewaanKT extends Controller
{
    public function setHalPenyewaanKT(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $rentTransactions = RentTransaction::query()
            ->with(['product', 'borrower.village.district'])
            ->where('is_completed', 'no')
            ->whereHas('product', function ($query) use ($lender): void {
                $query->where('lender_id', $lender->id);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($filter) use ($search): void {
                    $filter->where('transaction_number', 'like', '%' . $search . '%')
                        ->orWhereHas('product', function ($productQuery) use ($search): void {
                            $productQuery->where('name', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('borrower', function ($borrowerQuery) use ($search): void {
                            $borrowerQuery->where('name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('lenders.V_HalPenyewaanKT', compact('rentTransactions', 'search'));
    }

    public function SelesaiPenyewaan(
        Request $request,
        $id,
        RentalService $rentalService
    ) {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $transaction = RentTransaction::query()
            ->with('product')
            ->findOrFail($id);
        $this->authorize('completeByLender', $transaction);

        $rentalService->completeByLender($lender, (int) $id);

        return redirect('HalPenyewaanKT')->with('success', 'Penyewaan berhasil diselesaikan.');
    }

    public function BatalPenyewaan(
        Request $request,
        $id,
        RentalService $rentalService
    ) {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $transaction = RentTransaction::query()
            ->with('product')
            ->findOrFail($id);
        $this->authorize('cancelByLender', $transaction);

        $rentalService->cancelByLender($lender, (int) $id);

        return redirect('HalPenyewaanKT')->with('success', 'Penyewaan berhasil dibatalkan.');
    }

    public function DataAlatKT()
    {
        return redirect('HalPenyewaanKT/HalDataAlatKT');
    }
}
