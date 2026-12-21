<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\Borrower;
use App\Support\EncryptedRouteId;
use Illuminate\Support\Facades\Auth;

class C_HalDataAkunPetaniKT extends Controller
{
    public function setHalDataAkunPetaniKT($borrower_id)
    {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $borrowerId = EncryptedRouteId::resolve((string) $borrower_id);

        $borrower = Borrower::query()
            ->with(['user', 'village.district'])
            ->where('lender_id', $lender->id)
            ->findOrFail($borrowerId);

        abort_unless($borrower->user, 404, 'Akun petani tidak ditemukan.');

        $user = $borrower->user;

        return view('lenders.V_HalDataAkunPetaniKT', compact('borrower', 'user'));
    }
}
