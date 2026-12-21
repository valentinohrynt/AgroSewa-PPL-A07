<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use Illuminate\Http\Request;

class C_HalPengajuanBantuanPemerintah extends Controller
{
    public function setHalPengajuanBantuanPemerintah(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $lenders = Lender::query()
            ->with('village.district')
            ->whereHas('equipmentRequests', function ($query): void {
                $query->where('is_approved', 'process');
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($filter) use ($search): void {
                    $filter->where('name', 'like', '%' . $search . '%')
                        ->orWhereHas('village.district', function ($districtQuery) use ($search): void {
                            $districtQuery->where('name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('government.V_HalPengajuanBantuanPemerintah', compact('lenders', 'search'));
    }

    public function HalDataPengajuanBantuanPemerintah(Request $request, $lender_id)
    {
        return redirect()->route('HalDataPengajuanBantuanPemerintah', ['lender_id' => $lender_id]);
    }
}
