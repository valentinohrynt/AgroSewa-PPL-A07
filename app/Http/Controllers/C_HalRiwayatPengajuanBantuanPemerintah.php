<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use Illuminate\Http\Request;
use App\Models\EquipmentRequestLog;

class C_HalRiwayatPengajuanBantuanPemerintah extends Controller
{
    public function setHalRiwayatPengajuanBantuanPemerintah(Request $request)
    {
        $validated = $request->validate([
            'lender_id' => ['required', 'integer', 'exists:lenders,id'],
        ]);

        $lender = Lender::getDataLenderbyId((int) $validated['lender_id']);
        $equipmentRequestLogs = EquipmentRequestLog::getDataEquipmentRequestLogbyLenderId($lender->id);

        return view(
            'government.V_HalRiwayatPengajuanBantuanPemerintah',
            compact('equipmentRequestLogs', 'lender')
        );
    }
}
