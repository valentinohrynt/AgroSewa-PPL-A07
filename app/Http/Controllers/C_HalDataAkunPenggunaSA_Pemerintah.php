<?php

namespace App\Http\Controllers;

use App\Models\Government;
use App\Support\EncryptedRouteId;

class C_HalDataAkunPenggunaSA_Pemerintah extends Controller
{
    public function setHalDataAkunPenggunaSA_Pemerintah($government_id)
    {
        $governmentId = EncryptedRouteId::resolve((string) $government_id);

        $government = Government::query()
            ->with(['user', 'village.district'])
            ->findOrFail($governmentId);

        abort_unless($government->user, 404, 'Akun pemerintah tidak ditemukan.');

        $user = $government->user;

        return view(
            'superadmin.V_HalDataAkunPenggunaSA_Pemerintah',
            compact('government', 'user')
        );
    }
}
