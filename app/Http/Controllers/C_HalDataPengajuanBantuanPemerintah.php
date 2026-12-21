<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\EquipmentRequest;
use App\Services\EquipmentRequestService;
use App\Support\EncryptedRouteId;
use Illuminate\Http\Request;

class C_HalDataPengajuanBantuanPemerintah extends Controller
{
    public function setHalDataPengajuanBantuanPemerintah(Request $request, $lender_id)
    {
        $lenderId = EncryptedRouteId::resolve((string) $lender_id);
        $lender = Lender::getDataLenderbyId($lenderId);

        $equipmentRequest = EquipmentRequest::query()
            ->with(['productCategory', 'lender', 'equipmentRequestLog'])
            ->where('lender_id', $lenderId)
            ->where('is_approved', 'process')
            ->latest()
            ->get();

        return view(
            'government.V_HalDataPengajuanBantuanPemerintah',
            compact('lender', 'equipmentRequest')
        );
    }

    public function SetujuiPengajuanBantuan(
        Request $request,
        $id,
        EquipmentRequestService $equipmentRequestService
    ) {
        $equipmentRequest = EquipmentRequest::query()->findOrFail($id);
        $this->authorize('review', $equipmentRequest);

        $equipmentRequestService->decide((int) $id, 'accepted');

        return back()->with('success', 'Pengajuan bantuan berhasil disetujui.');
    }

    public function TolakPengajuanBantuan(
        Request $request,
        $id,
        EquipmentRequestService $equipmentRequestService
    ) {
        $equipmentRequest = EquipmentRequest::query()->findOrFail($id);
        $this->authorize('review', $equipmentRequest);

        $equipmentRequestService->decide((int) $id, 'rejected');

        return back()->with('success', 'Pengajuan bantuan berhasil ditolak.');
    }
}
