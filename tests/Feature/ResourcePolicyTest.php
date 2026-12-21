<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\EquipmentRequest;
use App\Models\Lender;
use App\Models\Product;
use App\Models\RentTransaction;
use App\Models\User;
use App\Policies\EquipmentRequestPolicy;
use App\Policies\ProductPolicy;
use App\Policies\RentTransactionPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResourcePolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $lenderUser;
    private User $otherLenderUser;
    private User $borrowerUser;
    private User $governmentUser;
    private Lender $lender;
    private Lender $otherLender;
    private Borrower $borrower;
    private Product $product;
    private RentTransaction $transaction;
    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insert([
            ['id' => 2, 'name' => 'government', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'borrower', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'lender', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->categoryId = DB::table('product_categories')->insertGetId([
            'name' => 'Policy Category',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $districtId = DB::table('districts')->insertGetId([
            'name' => 'Policy District',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $villageId = DB::table('villages')->insertGetId([
            'name' => 'Policy Village',
            'district_id' => $districtId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->lenderUser = $this->createUser('lender-policy', 4);
        $this->otherLenderUser = $this->createUser('other-lender-policy', 4);
        $this->borrowerUser = $this->createUser('borrower-policy', 3);
        $this->governmentUser = $this->createUser('government-policy', 2);

        $this->lender = $this->createLender('Lender Policy A', $this->lenderUser, $villageId);
        $this->otherLender = $this->createLender('Lender Policy B', $this->otherLenderUser, $villageId);

        $this->borrower = Borrower::create([
            'name' => 'Policy Borrower',
            'nik' => '1234567890123456',
            'phone' => '081234567890',
            'street' => 'Policy Street',
            'land_area' => 1.5,
            'village_id' => $villageId,
            'user_id' => $this->borrowerUser->id,
            'lender_id' => $this->lender->id,
        ]);

        $this->product = Product::create([
            'name' => 'Policy Product',
            'product_description' => 'Test',
            'price' => 10000,
            'lender_id' => $this->lender->id,
        ]);

        $this->transaction = RentTransaction::create([
            'borrower_id' => $this->borrower->id,
            'product_id' => $this->product->id,
            'rent_date' => now()->addDay()->toDateString(),
            'return_date' => now()->addDay()->toDateString(),
            'daily_price' => 10000,
            'is_completed' => 'no',
        ]);
    }

    private function createUser(string $username, int $roleId): User
    {
        return User::create([
            'username' => $username,
            'password' => 'password',
            'role_id' => $roleId,
            'status' => 'active',
        ]);
    }

    private function createLender(string $name, User $user, int $villageId): Lender
    {
        return Lender::create([
            'name' => $name,
            'phone' => '081234567890',
            'street' => 'Lender Street',
            'village_id' => $villageId,
            'user_id' => $user->id,
        ]);
    }

    public function test_only_the_owning_lender_can_update_its_product(): void
    {
        $policy = new ProductPolicy();

        self::assertTrue($policy->update($this->lenderUser, $this->product));
        self::assertFalse($policy->update($this->otherLenderUser, $this->product));
        self::assertFalse($policy->update($this->borrowerUser, $this->product));
    }

    public function test_lender_and_borrower_transaction_policies_enforce_ownership(): void
    {
        $policy = new RentTransactionPolicy();

        self::assertTrue($policy->updateByLender($this->lenderUser, $this->transaction));
        self::assertTrue($policy->completeByLender($this->lenderUser, $this->transaction));
        self::assertFalse($policy->updateByLender($this->otherLenderUser, $this->transaction));
        self::assertFalse($policy->completeByLender($this->otherLenderUser, $this->transaction));
        self::assertTrue($policy->cancelByBorrower($this->borrowerUser, $this->transaction));
        self::assertFalse($policy->cancelByBorrower($this->otherLenderUser, $this->transaction));
    }

    public function test_government_can_review_pending_proposals_only(): void
    {
        $request = EquipmentRequest::create([
            'lender_id' => $this->lender->id,
            'product_category_id' => $this->categoryId,
            'is_approved' => 'process',
        ]);

        $policy = new EquipmentRequestPolicy();

        self::assertTrue($policy->viewAny($this->governmentUser));
        self::assertTrue($policy->review($this->governmentUser, $request));
        self::assertFalse($policy->review($this->lenderUser, $request));

        $request->update(['is_approved' => 'accepted']);

        self::assertFalse($policy->review($this->governmentUser, $request));
    }
}
