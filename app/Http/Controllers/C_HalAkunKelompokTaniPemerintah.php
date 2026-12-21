<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use Illuminate\Http\Request;

class C_HalAkunKelompokTaniPemerintah extends Controller
{
    public function setHalAkunKelompokTaniPemerintah(Request $request)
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

        return view(
            'government.V_HalAkunKelompokTaniPemerintah',
            compact('lenders', 'search')
        );
    }

    public function HalDataAkunKelompokTaniPemerintah($lender_id)
    {
        return redirect()->route('HalDataAkunKelompokTaniPemerintah', ['lender_id' => $lender_id]);
    }

    public function TambahAkunKelompokTaniPemerintah()
    {
        return redirect()->route('TambahAkunKelompokTaniPemerintah');
    }

    public function EditAkunKelompokTaniPemerintah($lender_id)
    {
        return redirect()->route('EditAkunKelompokTaniPemerintah', ['lender_id' => $lender_id]);
    }
}
