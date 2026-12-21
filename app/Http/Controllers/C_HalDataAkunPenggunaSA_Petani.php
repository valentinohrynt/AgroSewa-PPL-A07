<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Support\EncryptedRouteId;

class C_HalDataAkunPenggunaSA_Petani extends Controller
{
    public function setHalDataAkunPenggunaSA_Petani($borrower_id)
    {
        $borrowerId = EncryptedRouteId::resolve((string) $borrower_id);

        $borrower = Borrower::query()
            ->with(['user', 'lender', 'village.district'])
            ->findOrFail($borrowerId);

        abort_unless($borrower->user, 404, 'Akun petani tidak ditemukan.');

        $user = $borrower->user;

        return view(
            'superadmin.V_HalDataAkunPenggunaSA_Petani',
            compact('borrower', 'user')
        );
    }
}
