<?php

namespace App\Http\Controllers;

use App\Models\Lender;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class C_FormEditDataAlat extends Controller
{
    public function EditDataAlat(Request $request, $id)
    {
        $lender = Lender::getDataLenderbyUserId(Auth::id());
        abort_unless($lender, 403, 'Profil kelompok tani tidak ditemukan.');

        // Never trust a product ID supplied by the browser without checking ownership.
        $product = Product::query()
            ->where('lender_id', $lender->id)
            ->findOrFail($id);

        $validated = $request->validate([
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

        $data = [
            'name' => $validated['name'],
            'product_description' => $validated['product_description'] ?? null,
            'price' => $validated['price'],
        ];

        try {
            if ($request->hasFile('product_img')) {
                $image = $request->file('product_img');
                $imageData = file_get_contents($image->getPathname());
                $imageResource = imagecreatefromstring($imageData);

                if ($imageResource === false) {
                    return back()->withInput()->with('error', 'Gambar tidak dapat diproses. Silakan gunakan file gambar lain.');
                }

                $directory = storage_path('app/public/product_img');
                if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                    imagedestroy($imageResource);
                    throw new \RuntimeException('Unable to create product image directory.');
                }

                if (function_exists('imagewebp')) {
                    // Preserve transparency when converting uploaded PNG images to WebP.
                    imagealphablending($imageResource, false);
                    imagesavealpha($imageResource, true);
                    $imageName = $product->product_code . '.webp';
                    $saved = imagewebp(
                        $imageResource,
                        $directory . DIRECTORY_SEPARATOR . $imageName,
                        75
                    );
                } else {
                    $imageName = $product->product_code . '.' . strtolower($image->getClientOriginalExtension());
                    $saved = $image->move($directory, $imageName);
                }

                imagedestroy($imageResource);

                if (!$saved) {
                    throw new \RuntimeException('Unable to save product image.');
                }

                $data['product_img'] = $imageName;
            }

            $product->update($data);

            return back()->with('success', 'Sukses, data berhasil diedit.');
        } catch (\Throwable $exception) {
            Log::error('Product update failed.', [
                'product_id' => $product->id,
                'lender_id' => $lender->id,
                'exception' => $exception,
            ]);

            return back()->withInput()->with('error', 'Gagal menyimpan perubahan alat. Silakan coba kembali.');
        }
    }
}
