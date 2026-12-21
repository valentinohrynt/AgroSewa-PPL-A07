<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\RentLog;
use Illuminate\Http\Request;

class C_HalRiwayatPenyewaanPemerintah extends Controller
{
    public function setHalRiwayatPenyewaanPemerintah(Request $request)
    {
        $validated = $request->validate([
            'lender_id' => ['required', 'integer', 'exists:lenders,id'],
        ]);

        $lender = Lender::getDataLenderbyId((int) $validated['lender_id']);
        $rentLogs = RentLog::getDataRentLogbyLenderId($lender->id);

        return view('government.V_HalRiwayatPenyewaanPemerintah', compact('rentLogs', 'lender'));
    }
}
