<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\Borrower;
use App\Models\EquipmentRequest;
use App\Models\EquipmentRequestLog;

class C_DashboardPemerintah extends Controller
{
    public function setDashboardPemerintah() // set dashboard pemerintah
    {
        $countofApply = EquipmentRequest::query()->where('is_approved', 'process')->count();
        $countofDoneApply = EquipmentRequestLog::query()
            ->whereHas('equipmentRequest', function ($query) {
                $query->whereIn('is_approved', ['accepted', 'rejected']);
            })
            ->count();
        $countofBorrowers = Borrower::query()->count();
        $countofLenders = Lender::query()->count();

        return view('government.V_DashboardPemerintah', compact('countofApply', 'countofDoneApply', 'countofBorrowers', 'countofLenders')); // mengembalikan view bersama dengan data - data di atas
    }
    public function HalPengajuanBantuanPemerintah() // set halaman pengajuan bantuan pemerintah
    {
        return redirect('HalPengajuanBantuanPemerintah');
    }
    public function HalRiwayatPemerintah() // set halaman riwayat pemerintah
    {
        return redirect('HalRiwayatPemerintah');
    }
    public function HalProfilPemerintah() // set halaman profil pemerintah
    {
        return redirect('HalProfilPemerintah');
    }
    public function HalAkunKelompokTaniPemerintah() // set halaman akun kelompok tani pemerintah
    {
        return redirect('HalAkunKelompokTaniPemerintah');
    }
}
