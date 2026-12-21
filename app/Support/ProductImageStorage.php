<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class ProductImageStorage
{
    /**
     * Store a validated product image and return its filename.
     *
     * WebP is preferred when GD supports it. The original validated format is
     * retained as a fallback for hosts without WebP support.
     */
    public function store(UploadedFile $image, string $productCode): string
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('product_img');

        $suffix = Str::uuid()->toString();

        if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
            $imageData = file_get_contents($image->getPathname());
            $imageResource = @imagecreatefromstring($imageData);

            if ($imageResource === false) {
                throw new RuntimeException('Unable to decode uploaded product image.');
            }

            $fileName = $productCode . '-' . $suffix . '.webp';
            $absolutePath = $disk->path('product_img/' . $fileName);

            imagealphablending($imageResource, false);
            imagesavealpha($imageResource, true);

            $saved = @imagewebp($imageResource, $absolutePath, 75);
            imagedestroy($imageResource);

            if (!$saved) {
                throw new RuntimeException('Unable to convert product image to WebP.');
            }

            return $fileName;
        }

        $extension = strtolower($image->getClientOriginalExtension());
        $fileName = $productCode . '-' . $suffix . '.' . $extension;

        if (!$image->storeAs('product_img', $fileName, 'public')) {
            throw new RuntimeException('Unable to store uploaded product image.');
        }

        return $fileName;
    }

    public function delete(?string $fileName): void
    {
        if ($fileName !== null && $fileName !== '') {
            Storage::disk('public')->delete('product_img/' . $fileName);
        }
    }
}
