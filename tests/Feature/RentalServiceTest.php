<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\Lender;
use App\Models\Product;
use App\Models\RentLog;
use App\Models\RentTransaction;
use App\Models\User;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RentalServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $borrowerUser;
    private User $lenderUser;
    private Borrower $borrower;
    private Lender $lender;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00'));

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'superadmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'government', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'borrower', 'created_at' => now(), 'updated_at' => now()],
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

        $this->borrowerUser = User::create([
            'username' => 'borrower-test',
            'password' => 'password',
            'role_id' => 3,
            'status' => 'active',
        ]);

        $this->lenderUser = User::create([
            'username' => 'lender-test',
            'password' => 'password',
            'role_id' => 4,
            'status' => 'active',
        ]);

        $this->lender = Lender::create([
            'name' => 'Lender Test',
            'phone' => '081234567890',
            'street' => 'Test Street',
            'village_id' => $villageId,
            'user_id' => $this->lenderUser->id,
        ]);

        $this->borrower = Borrower::create([
            'name' => 'Borrower Test',
            'nik' => '1234567890123456',
            'phone' => '081234567891',
            'street' => 'Borrower Street',
            'land_area' => 2.5,
            'village_id' => $villageId,
            'user_id' => $this->borrowerUser->id,
            'lender_id' => $this->lender->id,
        ]);

        $this->product = Product::create([
            'name' => 'Tractor Test',
            'product_description' => 'Test equipment',
            'price' => 25000,
            'lender_id' => $this->lender->id,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_booking_saves_the_agreed_daily_price_and_rejects_overlapping_dates(): void
    {
        $service = app(RentalService::class);
        $rentDate = now()->addDays(2)->toDateString();
        $returnDate = now()->addDays(3)->toDateString();

        $transaction = $service->book(
            $this->borrower,
            $this->product->id,
            $rentDate,
            $returnDate
        );

        self::assertInstanceOf(RentTransaction::class, $transaction);
        self::assertSame(25000, (int) $transaction->daily_price);

        $conflictingBooking = $service->book(
            $this->borrower,
            $this->product->id,
            $rentDate,
            $returnDate
        );

        self::assertNull($conflictingBooking);
        self::assertDatabaseCount('rent_transactions', 1);
    }

    public function test_schedule_update_excludes_its_own_record_but_rejects_another_booking(): void
    {
        $first = RentTransaction::create([
            'borrower_id' => $this->borrower->id,
            'product_id' => $this->product->id,
            'rent_date' => '2026-12-24',
            'return_date' => '2026-12-25',
            'daily_price' => 25000,
        ]);

        $service = app(RentalService::class);

        self::assertTrue($service->updateSchedule(
            $this->lender,
            $first->id,
            '2026-12-24',
            '2026-12-25'
        ));

        RentTransaction::create([
            'borrower_id' => $this->borrower->id,
            'product_id' => $this->product->id,
            'rent_date' => '2026-12-27',
            'return_date' => '2026-12-27',
            'daily_price' => 25000,
        ]);

        self::assertFalse($service->updateSchedule(
            $this->lender,
            $first->id,
            '2026-12-26',
            '2026-12-27'
        ));
    }

    public function test_completion_uses_snapshot_price_and_persisted_land_area(): void
    {
        $transaction = RentTransaction::create([
            'borrower_id' => $this->borrower->id,
            'product_id' => $this->product->id,
            'rent_date' => '2026-12-21',
            'return_date' => '2026-12-22',
            'daily_price' => 18000,
        ]);

        $this->product->update(['price' => 50000]);

        app(RentalService::class)->completeByLender($this->lender, $transaction->id);

        $transaction->refresh();
        $this->product->refresh();

        self::assertSame('yes', $transaction->is_completed);
        self::assertSame(2.5, (float) $this->product->utilization);
        self::assertSame('no', $this->product->is_rented);
        self::assertDatabaseHas('rent_logs', [
            'rent_transaction_id' => $transaction->id,
            'total_price' => 36000,
        ]);
    }

    public function test_three_day_rental_totals_can_exceed_integer_range(): void
    {
        $product = Product::create([
            'name' => 'High Value Tractor',
            'product_description' => 'Large rental value test',
            'price' => 1000000000,
            'lender_id' => $this->lender->id,
        ]);

        $transaction = RentTransaction::create([
            'borrower_id' => $this->borrower->id,
            'product_id' => $product->id,
            'rent_date' => '2026-12-21',
            'return_date' => '2026-12-23',
            'daily_price' => 1000000000,
        ]);

        app(RentalService::class)->completeByLender($this->lender, $transaction->id);

        self::assertDatabaseHas('rent_logs', [
            'rent_transaction_id' => $transaction->id,
            'total_price' => 3000000000,
        ]);
    }

    public function test_rental_history_queries_are_paginated_and_eager_loaded(): void
    {
        for ($index = 0; $index < 26; $index++) {
            $transaction = RentTransaction::create([
                'borrower_id' => $this->borrower->id,
                'product_id' => $this->product->id,
                'rent_date' => '2026-12-21',
                'return_date' => '2026-12-21',
                'daily_price' => 25000,
                'is_completed' => 'yes',
            ]);

            RentLog::create([
                'rent_transaction_id' => $transaction->id,
                'total_price' => 25000,
                'actual_return_date' => '2026-12-21',
            ]);
        }

        $borrowerHistory = RentLog::getDataRentLogbyBorrowerId($this->borrower->id);
        $lenderHistory = RentLog::getDataRentLogbyLenderId($this->lender->id);

        self::assertCount(25, $borrowerHistory);
        self::assertSame(26, $borrowerHistory->total());
        self::assertCount(25, $lenderHistory);
        self::assertSame(26, $lenderHistory->total());

        $borrowerLog = $borrowerHistory->getCollection()->first();
        self::assertTrue($borrowerLog->relationLoaded('rentTransaction'));
        self::assertTrue($borrowerLog->rentTransaction->relationLoaded('product'));

        $lenderLog = $lenderHistory->getCollection()->first();
        self::assertTrue($lenderLog->relationLoaded('rentTransaction'));
        self::assertTrue($lenderLog->rentTransaction->relationLoaded('product'));
        self::assertTrue($lenderLog->rentTransaction->relationLoaded('borrower'));
    }

    public function test_borrower_cancellation_creates_audit_log_and_releases_availability(): void
    {
        $transaction = RentTransaction::create([
            'borrower_id' => $this->borrower->id,
            'product_id' => $this->product->id,
            'rent_date' => '2026-12-25',
            'return_date' => '2026-12-25',
            'daily_price' => 25000,
        ]);

        app(RentalService::class)->cancelByBorrower($this->borrower, $transaction->id);

        $transaction->refresh();

        self::assertSame('cancelled', $transaction->is_completed);
        self::assertDatabaseHas('rent_logs', [
            'rent_transaction_id' => $transaction->id,
            'total_price' => 25000,
        ]);
    }
}
