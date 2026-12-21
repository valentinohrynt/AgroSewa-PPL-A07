<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use Illuminate\Http\Request;
use App\Models\EquipmentRequestLog;

class C_HalRiwayatPengajuanBantuanSA extends Controller
{
    public function setHalRiwayatPengajuanBantuanSA(Request $request)
    {
        $validated = $request->validate([
            'lender_id' => ['required', 'integer', 'exists:lenders,id'],
        ]);

        $lender = Lender::getDataLenderbyId((int) $validated['lender_id']);
        $equipmentRequestLogs = EquipmentRequestLog::getDataEquipmentRequestLogbyLenderId($lender->id);

        return view(
            'superadmin.V_HalRiwayatPengajuanBantuanSA',
            compact('equipmentRequestLogs', 'lender')
        );
    }
}
