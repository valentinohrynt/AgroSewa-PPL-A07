<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\Product;
use App\Support\ProductImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class C_FormTambahDataAlat extends Controller
{
    public function TambahDataAlat(
        Request $request,
        ProductImageStorage $imageStorage
    ) {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'product_description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'product_img' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ], [
            'name.required' => 'Nama alat harus diisi.',
            'price.required' => 'Harga sewa alat harus diisi.',
            'price.integer' => 'Harga sewa alat harus berupa bilangan bulat.',
            'price.min' => 'Harga sewa alat minimal Rp1.',
            'product_img.required' => 'Gambar alat harus diisi.',
            'product_img.image' => 'File harus berupa gambar.',
            'product_img.mimes' => 'Format gambar yang didukung adalah JPEG, PNG, atau JPG.',
            'product_img.max' => 'Ukuran maksimal gambar alat adalah 2MB.',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('addItemErrors', true);
        }

        $validated = $validator->validated();

        $product = null;
        $imageName = null;

        try {
            $product = Product::postDataProducts(
                $validated['name'],
                $validated['product_description'] ?? null,
                $validated['price'],
                $lender->id
            );

            $imageName = $imageStorage->store(
                $request->file('product_img'),
                $product->product_code
            );

            $product->update(['product_img' => $imageName]);
        } catch (Throwable $exception) {
            $imageStorage->delete($imageName);

            if ($product !== null) {
                $product->delete();
            }

            Log::error('Product creation failed.', [
                'lender_id' => $lender->id,
                'exception' => $exception,
            ]);

            return back()->withInput()->with('error', 'Gagal menambahkan alat. Silakan coba kembali.');
        }

        return back()->with('success', 'Sukses, data berhasil ditambah.');
    }
}
