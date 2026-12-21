<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Support\EncryptedRouteId;

class C_HalDataAkunKelompokTaniPemerintah extends Controller
{
    public function setHalDataAkunKelompokTaniPemerintah($lender_id)
    {
        $lenderId = EncryptedRouteId::resolve((string) $lender_id);

        $lender = Lender::query()
            ->with(['user', 'village.district'])
            ->findOrFail($lenderId);

        abort_unless($lender->user, 404, 'Akun kelompok tani tidak ditemukan.');

        $user = $lender->user;

        return view(
            'government.V_HalDataAkunKelompokTaniPemerintah',
            compact('lender', 'user')
        );
    }
}
