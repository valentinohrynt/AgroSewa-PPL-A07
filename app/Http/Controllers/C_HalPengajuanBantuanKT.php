<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\ProductCategory;
use App\Models\EquipmentRequest;
use App\Http\Requests\StoreEquipmentRequestRequest;
use App\Services\EquipmentRequestService;
use Illuminate\Support\Facades\Auth;

class C_HalPengajuanBantuanKT extends Controller
{
    public function setHalPengajuanBantuanKT()
    {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $productCategories = ProductCategory::query()->orderBy('name')->get();
        $equipmentRequests = EquipmentRequest::query()
            ->with('productCategory')
            ->where('lender_id', $lender->id)
            ->where('is_approved', 'process')
            ->latest()
            ->get();

        return view(
            'lenders.V_HalPengajuanBantuanKT',
            compact('equipmentRequests', 'productCategories')
        );
    }

    public function store(
        StoreEquipmentRequestRequest $request,
        EquipmentRequestService $equipmentRequestService
    ) {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $validated = $request->validated();

        $equipmentRequestService->create(
            $lender,
            $validated['pdf_file'],
            (int) $validated['product_category_id']
        );

        return redirect('HalPengajuanBantuanKT')->with(
            'success',
            'Pengajuan berhasil dibuat. Periksa halaman riwayat untuk melihat perkembangannya.'
        );
    }
}
