<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use Illuminate\Http\Request;

class C_HalRiwayatSA extends Controller
{
    public function setHalRiwayatSA(Request $request)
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

        return view('superadmin.V_HalRiwayatSA', compact('lenders', 'search'));
    }
}
