<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use Illuminate\Http\Request;

class C_HalAkunPenggunaSA_Petani extends Controller
{
    public function setHalAkunPenggunaSA_Petani(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $borrowers = Borrower::query()
            ->with(['lender', 'village.district'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($filter) use ($search): void {
                    $filter->where('name', 'like', '%' . $search . '%')
                        ->orWhereHas('lender', function ($lenderQuery) use ($search): void {
                            $lenderQuery->where('name', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('village.district', function ($districtQuery) use ($search): void {
                            $districtQuery->where('name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('superadmin.V_HalAkunPenggunaSA_Petani', compact('borrowers', 'search'));
    }

    public function HalDataAkunPenggunaSA_Petani($borrower_id)
    {
        return redirect()->route('HalDataAkunPenggunaSA_Petani', ['borrower_id' => $borrower_id]);
    }
}
