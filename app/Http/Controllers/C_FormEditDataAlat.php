<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Support\ProductImageStorage;
use Illuminate\Support\Facades\Log;
use Throwable;

class C_FormEditDataAlat extends Controller
{
    public function EditDataAlat(
        UpdateProductRequest $request,
        $id,
        ProductImageStorage $imageStorage
    ) {
        $product = Product::query()->findOrFail($id);
        $this->authorize('update', $product);

        $validated = $request->validated();
        $data = [
            'name' => $validated['name'],
            'product_description' => $validated['product_description'] ?? null,
            'price' => (int) $validated['price'],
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
                'lender_id' => $product->lender_id,
                'exception' => $exception,
            ]);

            return back()
                ->withInput()
                ->with('editItemErrors', true)
                ->with('editItemId', $id)
                ->with('error', 'Gagal menyimpan perubahan alat. Silakan coba kembali.');
        }

        if ($newImageName !== null && $oldImageName !== $newImageName) {
            $imageStorage->delete($oldImageName);
        }

        return back()->with('success', 'Data alat berhasil diperbarui.');
    }
}
