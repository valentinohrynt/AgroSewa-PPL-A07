<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\Lender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BorrowerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private int $villageId;
    private Lender $lender;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insert([
            ['id' => 3, 'name' => 'borrower', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'lender', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $districtId = DB::table('districts')->insertGetId([
            'name' => 'Registration District',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->villageId = DB::table('villages')->insertGetId([
            'name' => 'Registration Village',
            'district_id' => $districtId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $lenderUser = User::create([
            'username' => 'registration-lender',
            'email' => 'registration-lender@example.test',
            'password' => 'password',
            'role_id' => 4,
            'status' => 'active',
        ]);

        $this->lender = Lender::create([
            'name' => 'Registration Lender',
            'nik' => '1234567890123456',
            'phone' => '081234567890',
            'street' => 'Lender Street',
            'village_id' => $this->villageId,
            'user_id' => $lenderUser->id,
        ]);
    }

    public function test_registration_creates_user_and_borrower_in_one_operation(): void
    {
        $response = $this->post('/register', [
            'username' => 'new-borrower',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'name' => 'New Borrower',
            'phone' => '081234567891',
            'email' => 'new-borrower@example.test',
            'nik' => '9876543210123456',
            'street' => 'Borrower Street',
            'land_area' => '1.25',
            'district_id' => DB::table('villages')->where('id', $this->villageId)->value('district_id'),
            'lender_id' => $this->lender->id,
            'village_id' => $this->villageId,
        ]);

        $response->assertRedirect('/login');

        $user = User::where('username', 'new-borrower')->firstOrFail();
        $borrower = Borrower::where('user_id', $user->id)->firstOrFail();

        self::assertSame(3, (int) $user->role_id);
        self::assertTrue(Hash::check('secure-password', $user->password));
        self::assertSame($this->lender->id, $borrower->lender_id);
        self::assertSame('1.25', (string) $borrower->land_area);
    }

    public function test_invalid_registration_does_not_create_an_account(): void
    {
        $response = $this->from('/register')->post('/register', [
            'username' => 'invalid-borrower',
            'password' => 'short',
            'password_confirmation' => 'different',
            'name' => 'Invalid Borrower',
            'phone' => '123',
            'email' => 'not-an-email',
            'nik' => '9876543210123456',
            'street' => 'Borrower Street',
            'land_area' => '0',
            'lender_id' => 999999,
            'village_id' => 999999,
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'password',
            'phone',
            'email',
            'land_area',
            'lender_id',
            'village_id',
        ]);

        self::assertDatabaseMissing('users', ['username' => 'invalid-borrower']);
        self::assertDatabaseCount('borrowers', 0);
    }
}
