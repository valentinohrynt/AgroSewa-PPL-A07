<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Support\EncryptedRouteId;

class C_HalDataAkunPenggunaSA_KT extends Controller
{
    public function setHalDataAkunPenggunaSA_KT($lender_id)
    {
        $lenderId = EncryptedRouteId::resolve((string) $lender_id);

        $lender = Lender::query()
            ->with(['user', 'village.district'])
            ->findOrFail($lenderId);

        abort_unless($lender->user, 404, 'Akun pengguna kelompok tani tidak ditemukan.');

        $user = $lender->user;

        return view('superadmin.V_HalDataAkunPenggunaSA_KT', compact('lender', 'user'));
    }
}
