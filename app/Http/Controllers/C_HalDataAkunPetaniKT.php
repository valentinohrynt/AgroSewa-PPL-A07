<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\Borrower;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class C_HalDataAkunPetaniKT extends Controller
{
    public function setHalDataAkunPetaniKT($borrower_id)
    {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        try {
            $borrowerId = Crypt::decrypt($borrower_id);
        } catch (DecryptException $exception) {
            abort(404);
        }

        $borrower = Borrower::query()
            ->with('user')
            ->where('lender_id', $lender->id)
            ->findOrFail($borrowerId);

        $user = $borrower->user;
        abort_unless($user, 404);

        return view('lenders.V_HalDataAkunPetaniKT', compact('borrower', 'user'));
    }
}
