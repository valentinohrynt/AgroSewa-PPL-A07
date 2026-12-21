<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\RentLog;
use Illuminate\Http\Request;

class C_HalRiwayatPenyewaanSA extends Controller
{
    public function setHalRiwayatPenyewaanSA(Request $request)
    {
        $validated = $request->validate([
            'lender_id' => ['required', 'integer', 'exists:lenders,id'],
        ]);

        $lender = Lender::getDataLenderbyId((int) $validated['lender_id']);
        $rentLogs = RentLog::getDataRentLogbyLenderId($lender->id);

        return view('superadmin.V_HalRiwayatPenyewaanSA', compact('rentLogs', 'lender'));
    }

    public function getDynamicContent(Request $request)
    {
        $validated = $request->validate([
            'itemId' => ['required', 'integer', 'exists:rent_logs,id'],
        ]);

        $rentLog = RentLog::query()
            ->with(['rentTransaction.product', 'rentTransaction.borrower'])
            ->findOrFail((int) $validated['itemId']);

        abort_unless(
            $rentLog->rentTransaction
                && $rentLog->rentTransaction->product
                && $rentLog->rentTransaction->borrower,
            404
        );

        $transaction = $rentLog->rentTransaction;
        $dynamicContent = [
            'productName' => $transaction->product->name,
            'borrowerName' => $transaction->borrower->name,
            'landArea' => $transaction->borrower->land_area,
            'rentDate' => $transaction->rent_date,
            'returnDate' => $transaction->return_date,
            'totalPrice' => $rentLog->total_price,
            'productImage' => asset('storage/product_img/' . $transaction->product->product_img),
        ];

        return response()
            ->json($dynamicContent)
            ->header('Cache-Control', 'no-store, private');
    }
}
