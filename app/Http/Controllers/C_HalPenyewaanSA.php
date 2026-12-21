<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use Illuminate\Http\Request;

class C_HalPenyewaanSA extends Controller
{
    public function setHalPenyewaanSA(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $lenders = Lender::query()
            ->with('village.district')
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

        return view('superadmin.V_HalPenyewaanSA', compact('lenders', 'search'));
    }

    public function HalDataPenyewaanSA()
    {
        return view('superadmin.V_HalDataPenyewaanSA');
    }
}
