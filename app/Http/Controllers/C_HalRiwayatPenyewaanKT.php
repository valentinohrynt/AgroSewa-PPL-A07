<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Lender;
use App\Models\RentLog;
use Illuminate\Support\Facades\Auth;

class C_HalRiwayatPenyewaanKT extends Controller
{
    public function setHalRiwayatPenyewaanKT()
    {
        $user = Auth::user();
        $userId = $user->id;
        $lender = Lender::getDataLenderbyUserId($userId);
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $lenderId = $lender->id;
        $rentLogs = RentLog::getDataRentLogbyLenderId($lenderId);

        $monthStart = Carbon::now()->startOfMonth();
        $nextMonth = $monthStart->copy()->addMonth();
        $income = RentLog::query()
            ->whereHas('rentTransaction', function ($query) use ($lenderId) {
                $query->where('is_completed', 'yes')
                    ->whereHas('product', function ($productQuery) use ($lenderId) {
                        $productQuery->where('lender_id', $lenderId);
                    });
            })
            ->where('created_at', '>=', $monthStart)
            ->where('created_at', '<', $nextMonth)
            ->sum('total_price');
        return view('lenders.V_HalRiwayatPenyewaanKT', compact('rentLogs', 'income'));
    }

    public function RiwayatPengajuanBantuanKT()
    {
        return redirect('HalRiwayatPenyewaanKT/HalRiwayatPengajuanBantuanKT');
    }
}
