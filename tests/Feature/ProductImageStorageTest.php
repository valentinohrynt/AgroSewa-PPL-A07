<?php

namespace Tests\Feature;

use App\Support\ProductImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageStorageTest extends TestCase
{
    public function test_product_images_are_stored_with_unique_names_and_can_be_deleted(): void
    {
        Storage::fake('public');

        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j7uoAAAAASUVORK5CYII=',
            true
        );

        self::assertNotFalse($pngBytes);

        $storage = app(ProductImageStorage::class);
        $first = $storage->store(
            UploadedFile::fake()->createWithContent('first.png', $pngBytes),
            'PTEST'
        );
        $second = $storage->store(
            UploadedFile::fake()->createWithContent('second.png', $pngBytes),
            'PTEST'
        );

        self::assertNotSame($first, $second);
        Storage::disk('public')->assertExists('product_img/' . $first);
        Storage::disk('public')->assertExists('product_img/' . $second);

        $storage->delete($first);

        Storage::disk('public')->assertMissing('product_img/' . $first);
        Storage::disk('public')->assertExists('product_img/' . $second);
    }
}
