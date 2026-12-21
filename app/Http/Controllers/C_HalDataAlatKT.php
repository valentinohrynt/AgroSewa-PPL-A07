<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class C_HalDataAlatKT extends Controller
{
    public function setHalDataAlatKT(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $products = Product::query()
            ->withCurrentRentalStatus()
            ->where('lender_id', $lender->id)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($filter) use ($search): void {
                    $filter->where('name', 'like', '%' . $search . '%')
                        ->orWhere('product_code', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('lenders.V_HalDataAlatKT', compact('products', 'search'));
    }
}
