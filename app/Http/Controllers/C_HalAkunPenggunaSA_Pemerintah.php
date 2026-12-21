<?php

namespace App\Http\Controllers;

use App\Models\Government;
use Illuminate\Http\Request;

class C_HalAkunPenggunaSA_Pemerintah extends Controller
{
    public function setHalAkunPenggunaSA_Pemerintah(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $government = Government::query()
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

        return view('superadmin.V_HalAkunPenggunaSA_Pemerintah', compact('government', 'search'));
    }

    public function HalDataAkunPenggunaSA_Pemerintah($government_id)
    {
        return redirect()->route('HalDataAkunPenggunaSA_Pemerintah', ['government_id' => $government_id]);
    }

    public function TambahAkunPemerintah()
    {
        return redirect()->route('TambahAkunPemerintah');
    }
}
