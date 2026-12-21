<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRentalDatesRequest;
use App\Models\Lender;
use App\Models\RentTransaction;
use App\Services\RentalService;
use Illuminate\Support\Facades\Auth;

class C_FormEditSewaAlat extends Controller
{
    public function EditSewaAlat(
        UpdateRentalDatesRequest $request,
        $id,
        RentalService $rentalService
    ) {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $transaction = RentTransaction::query()
            ->with('product')
            ->findOrFail($id);

        $this->authorize('updateByLender', $transaction);

        $validated = $request->validated();
        $updated = $rentalService->updateSchedule(
            $lender,
            (int) $id,
            $validated['rent_date'],
            $validated['return_date']
        );

        if (!$updated) {
            return back()
                ->withInput()
                ->with('error', 'Jadwal bentrok dengan transaksi lain. Silakan pilih tanggal berbeda.')
                ->with('editTransactionErrors', true)
                ->with('editTransactionId', $id);
        }

        return back()->with('success', 'Jadwal penyewaan berhasil diperbarui.');
    }
}
