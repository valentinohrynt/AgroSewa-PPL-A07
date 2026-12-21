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
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $lenderId = EncryptedRouteId::resolve((string) $lender_id);
        $lender = Lender::getDataLenderbyId($lenderId);

        $equipmentRequest = EquipmentRequest::query()
            ->with(['productCategory', 'lender', 'equipmentRequestLog'])
            ->where('lender_id', $lenderId)
            ->where('is_approved', 'process')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($filter) use ($search): void {
                    $filter->where('equipment_request_number', 'like', '%' . $search . '%')
                        ->orWhereHas('productCategory', function ($categoryQuery) use ($search): void {
                            $categoryQuery->where('name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view(
            'government.V_HalDataPengajuanBantuanPemerintah',
            compact('lender', 'equipmentRequest', 'search')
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
