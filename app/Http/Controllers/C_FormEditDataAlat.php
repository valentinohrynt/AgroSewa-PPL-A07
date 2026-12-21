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

class C_FormEditDataAlat extends Controller
{
    public function EditDataAlat(
        Request $request,
        $id,
        ProductImageStorage $imageStorage
    ) {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        // Never trust a product ID supplied by the browser without checking ownership.
        $product = Product::query()
            ->where('lender_id', $lender->id)
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'product_description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'product_img' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ], [
            'name.required' => 'Nama alat harus diisi.',
            'price.required' => 'Harga sewa alat harus diisi.',
            'price.integer' => 'Harga sewa alat harus berupa bilangan bulat.',
            'price.min' => 'Harga sewa alat minimal Rp1.',
            'product_img.image' => 'File harus berupa gambar.',
            'product_img.mimes' => 'Format gambar yang didukung adalah JPEG, PNG, atau JPG.',
            'product_img.max' => 'Ukuran maksimal gambar alat adalah 2MB.',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('editItemErrors', true)
                ->with('editItemId', $id);
        }

        $validated = $validator->validated();

        $data = [
            'name' => $validated['name'],
            'product_description' => $validated['product_description'] ?? null,
            'price' => $validated['price'],
        ];

        $newImageName = null;
        $oldImageName = $product->product_img;

        try {
            if ($request->hasFile('product_img')) {
                $newImageName = $imageStorage->store(
                    $request->file('product_img'),
                    $product->product_code
                );
                $data['product_img'] = $newImageName;
            }

            $product->update($data);
        } catch (Throwable $exception) {
            $imageStorage->delete($newImageName);

            Log::error('Product update failed.', [
                'product_id' => $product->id,
                'lender_id' => $lender->id,
                'exception' => $exception,
            ]);

            return back()->withInput()->with('error', 'Gagal menyimpan perubahan alat. Silakan coba kembali.');
        }

        if ($newImageName !== null && $oldImageName !== $newImageName) {
            $imageStorage->delete($oldImageName);
        }

        return back()->with('success', 'Sukses, data berhasil diedit.');
    }
}
