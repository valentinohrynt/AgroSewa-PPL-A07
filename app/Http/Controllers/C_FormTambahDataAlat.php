<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\Lender;
use App\Models\Product;
use App\Support\ProductImageStorage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class C_FormTambahDataAlat extends Controller
{
    public function TambahDataAlat(
        StoreProductRequest $request,
        ProductImageStorage $imageStorage
    ) {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $validated = $request->validated();
        $product = null;
        $imageName = null;

        try {
            $product = Product::postDataProducts(
                $validated['name'],
                $validated['product_description'] ?? null,
                (int) $validated['price'],
                $lender->id
            );

            $imageName = $imageStorage->store(
                $validated['product_img'],
                $product->product_code
            );

            $product->update(['product_img' => $imageName]);
        } catch (Throwable $exception) {
            $imageStorage->delete($imageName);
            $product?->delete();

            Log::error('Product creation failed.', [
                'lender_id' => $lender->id,
                'exception' => $exception,
            ]);

            return back()
                ->withInput()
                ->with('addItemErrors', true)
                ->with('error', 'Gagal menambahkan alat. Silakan coba kembali.');
        }

        return back()->with('success', 'Data alat berhasil ditambahkan.');
    }
}
