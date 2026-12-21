<?php

namespace Tests\Feature;

use App\Models\EquipmentRequest;
use App\Models\EquipmentRequestLog;
use App\Models\Lender;
use App\Models\User;
use App\Services\EquipmentRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EquipmentRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    private Lender $lender;
    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insert([
            ['id' => 2, 'name' => 'government', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'lender', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $districtId = DB::table('districts')->insertGetId([
            'name' => 'District Test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $villageId = DB::table('villages')->insertGetId([
            'name' => 'Village Test',
            'district_id' => $districtId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::create([
            'username' => 'lender-proposal-test',
            'password' => 'password',
            'role_id' => 4,
            'status' => 'active',
        ]);

        $this->lender = Lender::create([
            'name' => 'Proposal Lender',
            'phone' => '081234567890',
            'street' => 'Proposal Street',
            'village_id' => $villageId,
            'user_id' => $user->id,
        ]);

        $this->categoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Tractor',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_proposal_file_and_audit_log_are_created_together(): void
    {
        Storage::fake('public');

        $proposal = UploadedFile::fake()->createWithContent(
            'proposal.pdf',
            "%PDF-1.4\nAgroSewa test proposal"
        );

        $request = app(EquipmentRequestService::class)->create(
            $this->lender,
            $proposal,
            $this->categoryId
        );

        self::assertSame('process', $request->is_approved);
        self::assertStringStartsWith('PB', $request->equipment_request_number);
        self::assertStringEndsWith('.pdf', $request->pdf_file_name);
        Storage::disk('public')->assertExists('pdf_files/' . $request->pdf_file_name);
        self::assertDatabaseHas('equipment_request_logs', [
            'equipment_request_id' => $request->id,
        ]);
    }

    public function test_a_lender_cannot_create_a_second_pending_proposal(): void
    {
        Storage::fake('public');

        $service = app(EquipmentRequestService::class);
        $firstProposal = UploadedFile::fake()->createWithContent(
            'first-proposal.pdf',
            "%PDF-1.4\\nFirst proposal"
        );

        $service->create($this->lender, $firstProposal, $this->categoryId);

        $secondProposal = UploadedFile::fake()->createWithContent(
            'second-proposal.pdf',
            "%PDF-1.4\\nSecond proposal"
        );

        try {
            $service->create($this->lender, $secondProposal, $this->categoryId);
            self::fail('A second pending proposal must be rejected.');
        } catch (HttpException $exception) {
            self::assertSame(409, $exception->getStatusCode());
        }

        self::assertDatabaseCount('equipment_requests', 1);
        self::assertDatabaseCount('equipment_request_logs', 1);
        self::assertCount(1, Storage::disk('public')->allFiles('pdf_files'));
    }

    public function test_equipment_request_histories_are_paginated_and_eager_loaded(): void
    {
        for ($index = 0; $index < 26; $index++) {
            $request = EquipmentRequest::create([
                'lender_id' => $this->lender->id,
                'product_category_id' => $this->categoryId,
                'is_approved' => $index % 2 === 0 ? 'accepted' : 'rejected',
            ]);

            EquipmentRequestLog::create([
                'equipment_request_id' => $request->id,
            ]);
        }

        $lenderHistory = EquipmentRequestLog::getDataEquipmentRequestLogbyLenderId($this->lender->id);
        $allHistory = EquipmentRequestLog::getDataEquipmentRequestLog();

        self::assertCount(25, $lenderHistory);
        self::assertSame(26, $lenderHistory->total());
        self::assertCount(25, $allHistory);
        self::assertSame(26, $allHistory->total());

        $log = $lenderHistory->getCollection()->first();
        self::assertTrue($log->relationLoaded('equipmentRequest'));
        self::assertTrue($log->equipmentRequest->relationLoaded('productCategory'));
        self::assertTrue($log->equipmentRequest->relationLoaded('lender'));
    }

    public function test_a_proposal_can_only_be_decided_once(): void
    {
        $request = EquipmentRequest::create([
            'lender_id' => $this->lender->id,
            'product_category_id' => $this->categoryId,
            'is_approved' => 'process',
        ]);

        $service = app(EquipmentRequestService::class);
        $service->decide($request->id, 'accepted');

        self::assertSame('accepted', $request->fresh()->is_approved);

        try {
            $service->decide($request->id, 'rejected');
            self::fail('A decided proposal must not be decided again.');
        } catch (HttpException $exception) {
            self::assertSame(409, $exception->getStatusCode());
        }

        self::assertSame('accepted', $request->fresh()->is_approved);
    }
}
