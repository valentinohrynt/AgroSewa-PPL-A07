<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class C_HalDataAlatSA extends Controller
{
    public function setHalDataAlatSA(Request $request){ // set halaman data alat
        
        $validated = $request->validate([
            'lender_id' => ['required', 'integer', 'exists:lenders,id'],
        ]);

        $lender = Lender::getDataLenderbyId((int) $validated['lender_id']);
        $products = Product::getDataProductsbyLenderId($lender->id);
        return view('superadmin.V_HalDataAlatSA', compact('products', 'lender')); // mengembalikan view V_HalDataAlatSA beserta data product dan data lender
    }
}
