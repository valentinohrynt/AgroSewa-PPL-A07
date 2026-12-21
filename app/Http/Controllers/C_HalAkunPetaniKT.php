<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Lender;
use App\Models\Borrower;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class C_HalAkunPetaniKT extends Controller
{
    public function setHalAkunPetaniKT()
    {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $borrowers = Borrower::getAllActiveDataBorrowerbyLenderId($lender->id);

        return view('lenders.V_HalAkunPetaniKT', compact('borrowers'));
    }

    public function HalDataAkunPetaniKT($borrower_id)
    {
        return redirect()->route('HalDataAkunPetaniKT', ['borrower_id' => $borrower_id]);
    }

    public function BlokirAkunPetani(Request $request, $borrower_id)
    {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $borrower = Borrower::query()
            ->where('lender_id', $lender->id)
            ->findOrFail($borrower_id);

        User::patchStatustoInactive($borrower->user_id);

        return back()->with('success', 'Akun petani berhasil diblokir.');
    }
}
