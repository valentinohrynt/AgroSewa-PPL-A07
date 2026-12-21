<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class ProductImageStorage
{
    private const MAX_DIMENSION = 1600;
    private const WEBP_QUALITY = 76;

    /**
     * Store a validated image with a collision-safe filename.
     *
     * Images are converted to WebP and downscaled when GD/WebP support exists.
     * The validated original image format is retained as a compatibility
     * fallback on hosts without GD or WebP support.
     */
    public function store(UploadedFile $image, string $productCode): string
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('product_img');

        $suffix = Str::uuid()->toString();

        if (
            function_exists('imagecreatefromstring')
            && function_exists('imagewebp')
            && function_exists('imagecreatetruecolor')
            && function_exists('imagecopyresampled')
        ) {
            $imageData = file_get_contents($image->getPathname());

            if ($imageData === false) {
                throw new RuntimeException('Unable to read the uploaded product image.');
            }

            $source = @imagecreatefromstring($imageData);

            if ($source === false) {
                throw new RuntimeException('Unable to decode the uploaded product image.');
            }

            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            $largestDimension = max($sourceWidth, $sourceHeight);
            $scale = min(1, self::MAX_DIMENSION / max(1, $largestDimension));

            $targetWidth = max(1, (int) round($sourceWidth * $scale));
            $targetHeight = max(1, (int) round($sourceHeight * $scale));
            $imageToSave = $source;
            $resizedImage = null;

            if ($targetWidth !== $sourceWidth || $targetHeight !== $sourceHeight) {
                $resizedImage = imagecreatetruecolor($targetWidth, $targetHeight);

                if ($resizedImage === false) {
                    imagedestroy($source);
                    throw new RuntimeException('Unable to allocate an optimized product image.');
                }

                imagealphablending($resizedImage, false);
                imagesavealpha($resizedImage, true);
                $transparent = imagecolorallocatealpha($resizedImage, 0, 0, 0, 127);
                imagefilledrectangle(
                    $resizedImage,
                    0,
                    0,
                    $targetWidth,
                    $targetHeight,
                    $transparent
                );

                $resampled = imagecopyresampled(
                    $resizedImage,
                    $source,
                    0,
                    0,
                    0,
                    0,
                    $targetWidth,
                    $targetHeight,
                    $sourceWidth,
                    $sourceHeight
                );

                if (!$resampled) {
                    imagedestroy($resizedImage);
                    imagedestroy($source);
                    throw new RuntimeException('Unable to resize the uploaded product image.');
                }

                $imageToSave = $resizedImage;
            }

            $fileName = $productCode . '-' . $suffix . '.webp';
            ob_start();
            $saved = @imagewebp($imageToSave, null, self::WEBP_QUALITY);
            $webpBytes = ob_get_clean();

            if ($resizedImage !== null) {
                imagedestroy($resizedImage);
            }

            imagedestroy($source);

            if (!$saved || !is_string($webpBytes) || $webpBytes === '') {
                throw new RuntimeException('Unable to convert product image to WebP.');
            }

            if (!$disk->put('product_img/' . $fileName, $webpBytes)) {
                throw new RuntimeException('Unable to store optimized product image.');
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
