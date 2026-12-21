<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\RentTransaction;
use Illuminate\Http\Request;

class C_HalDataPenyewaanSA extends Controller
{
    public function setHalDataPenyewaanSA(Request $request)
    {
        $validated = $request->validate([
            'lender_id' => ['required', 'integer', 'exists:lenders,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $lender = Lender::getDataLenderbyId((int) $validated['lender_id']);

        $rentTransactions = RentTransaction::query()
            ->with(['product', 'borrower.village.district'])
            ->where('is_completed', 'no')
            ->whereHas('product', function ($query) use ($lender): void {
                $query->where('lender_id', $lender->id);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($filter) use ($search): void {
                    $filter->where('transaction_number', 'like', '%' . $search . '%')
                        ->orWhereHas('product', function ($productQuery) use ($search): void {
                            $productQuery->where('name', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('borrower', function ($borrowerQuery) use ($search): void {
                            $borrowerQuery->where('name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view(
            'superadmin.V_HalDataPenyewaanSA',
            compact('rentTransactions', 'lender', 'search')
        );
    }
}
