<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\Product;
use Illuminate\Http\Request;

class C_HalDataAlatSA extends Controller
{
    public function setHalDataAlatSA(Request $request)
    {
        $validated = $request->validate([
            'lender_id' => ['required', 'integer', 'exists:lenders,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $lender = Lender::getDataLenderbyId((int) $validated['lender_id']);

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

        return view('superadmin.V_HalDataAlatSA', compact('products', 'lender', 'search'));
    }
}
