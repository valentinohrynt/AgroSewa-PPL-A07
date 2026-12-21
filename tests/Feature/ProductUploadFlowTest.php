<?php

namespace Tests\Feature;

use App\Models\Lender;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductUploadFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $lenderUser;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insert([
            'id' => 4,
            'name' => 'lender',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $districtId = DB::table('districts')->insertGetId([
            'name' => 'Product Upload District',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $villageId = DB::table('villages')->insertGetId([
            'name' => 'Product Upload Village',
            'district_id' => $districtId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->lenderUser = User::create([
            'username' => 'product-upload-lender',
            'email' => 'product-upload-lender@example.test',
            'password' => 'password',
            'role_id' => 4,
            'status' => 'active',
        ]);

        Lender::create([
            'name' => 'Product Upload Lender',
            'phone' => '081234567890',
            'street' => 'Product Upload Street',
            'village_id' => $villageId,
            'user_id' => $this->lenderUser->id,
        ]);
    }

    public function test_extreme_image_dimensions_are_rejected_before_product_or_file_creation(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->lenderUser)
            ->from('/HalPenyewaanKT/HalDataAlatKT')
            ->post('/HalPenyewaanKT/HalDataAlatKT/HalDataAlatKT', [
                'name' => 'Oversized Image Product',
                'product_description' => 'Dimension validation test',
                'price' => 25000,
                'product_img' => UploadedFile::fake()->image('oversized.png', 3001, 1),
            ]);

        $response->assertRedirect('/HalPenyewaanKT/HalDataAlatKT');
        $response->assertSessionHasErrors(['product_img']);

        self::assertDatabaseCount('products', 0);
        self::assertSame([], Storage::disk('public')->allFiles('product_img'));
    }

    public function test_valid_product_upload_creates_product_and_unique_image_file(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->lenderUser)->post(
            '/HalPenyewaanKT/HalDataAlatKT/HalDataAlatKT',
            [
                'name' => 'Tractor Upload Test',
                'product_description' => 'Validated image upload',
                'price' => 25000,
                'product_img' => UploadedFile::fake()->image('tractor.png', 64, 64),
            ]
        );

        $response->assertRedirect();

        $product = Product::where('name', 'Tractor Upload Test')->firstOrFail();

        self::assertSame(25000, (int) $product->price);
        self::assertNotSame('', (string) $product->product_code);
        self::assertNotSame('', (string) $product->product_img);
        Storage::disk('public')->assertExists('product_img/' . $product->product_img);
        self::assertContains(
            strtolower(pathinfo($product->product_img, PATHINFO_EXTENSION)),
            ['webp', 'png']
        );
    }
}
