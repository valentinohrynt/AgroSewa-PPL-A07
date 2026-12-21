<?php

namespace Tests\Feature;

use App\Models\Lender;
use App\Models\User;
use App\Services\ProfileUpdateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileUpdateServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Lender $lender;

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
            'name' => 'Profile District',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $villageId = DB::table('villages')->insertGetId([
            'name' => 'Profile Village',
            'district_id' => $districtId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->user = User::create([
            'username' => 'profile-lender',
            'email' => 'profile@example.test',
            'password' => 'old-password',
            'role_id' => 4,
            'status' => 'active',
        ]);

        $this->lender = Lender::create([
            'name' => 'Profile Lender',
            'nik' => '1234567890123456',
            'phone' => '081234567890',
            'street' => 'Old Street',
            'village_id' => $villageId,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_profile_and_credentials_are_updated_atomically(): void
    {
        app(ProfileUpdateService::class)->update(
            $this->user,
            $this->lender,
            [
                'phone' => '081234567899',
                'street' => 'New Street',
            ],
            [
                'username' => 'profile-lender-new',
                'email' => 'profile-new@example.test',
                'password' => 'new-password',
            ]
        );

        $this->user->refresh();
        $this->lender->refresh();

        self::assertSame('profile-lender-new', $this->user->username);
        self::assertSame('profile-new@example.test', $this->user->email);
        self::assertTrue(Hash::check('new-password', $this->user->password));
        self::assertSame('081234567899', $this->lender->phone);
        self::assertSame('New Street', $this->lender->street);
    }

    public function test_duplicate_account_email_rolls_back_profile_changes(): void
    {
        User::create([
            'username' => 'other-account',
            'email' => 'taken@example.test',
            'password' => 'password',
            'role_id' => 4,
            'status' => 'active',
        ]);

        try {
            app(ProfileUpdateService::class)->update(
                $this->user,
                $this->lender,
                [
                    'phone' => '081234567899',
                    'street' => 'Must Roll Back',
                ],
                [
                    'username' => 'profile-lender',
                    'email' => 'taken@example.test',
                ]
            );

            self::fail('The duplicate email should violate the unique constraint.');
        } catch (QueryException) {
            // Expected database constraint violation.
        }

        $this->user->refresh();
        $this->lender->refresh();

        self::assertSame('profile@example.test', $this->user->email);
        self::assertSame('081234567890', $this->lender->phone);
        self::assertSame('Old Street', $this->lender->street);
    }
}
