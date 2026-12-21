<?php

namespace Tests\Feature;

use App\Models\Government;
use App\Models\Lender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministrativeAccountCreationTest extends TestCase
{
    use RefreshDatabase;

    private int $villageId;
    private User $governmentUser;
    private User $superadminUser;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'superadmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'government', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'borrower', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'lender', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $districtId = DB::table('districts')->insertGetId([
            'name' => 'Admin Account District',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->villageId = DB::table('villages')->insertGetId([
            'name' => 'Admin Account Village',
            'district_id' => $districtId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->governmentUser = $this->createUser('account-government', 2);
        $this->superadminUser = $this->createUser('account-superadmin', 1);
    }

    private function createUser(string $username, int $roleId): User
    {
        return User::create([
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => 'password',
            'role_id' => $roleId,
            'status' => 'active',
        ]);
    }

    public function test_government_can_create_a_lender_account_atomically(): void
    {
        $response = $this->actingAs($this->governmentUser)->post(
            '/HalAkunKelompokTaniPemerintah/FormTambahAkunKelompokTaniPemerintah/SimpanTambahAkunKelompokTani',
            [
                'name' => 'Poktan Test',
                'nik' => '1234567890123456',
                'email' => 'poktan-new@example.test',
                'phone' => '081234567890',
                'street' => 'Jalan Uji',
                'district_id' => DB::table('villages')->where('id', $this->villageId)->value('district_id'),
                'village_id' => $this->villageId,
                'password' => 'secure-password',
                'username' => 'poktan-new',
            ]
        );

        $response->assertRedirect();

        $createdUser = User::where('username', 'poktan-new')->firstOrFail();
        $lender = Lender::where('user_id', $createdUser->id)->firstOrFail();

        self::assertSame(4, (int) $createdUser->role_id);
        self::assertTrue(Hash::check('secure-password', $createdUser->password));
        self::assertSame('Poktan Test', $lender->name);
    }

    public function test_only_government_can_create_lender_accounts(): void
    {
        $this->actingAs($this->superadminUser)
            ->post('/HalAkunKelompokTaniPemerintah/FormTambahAkunKelompokTaniPemerintah/SimpanTambahAkunKelompokTani', [])
            ->assertForbidden();

        self::assertDatabaseCount('lenders', 0);
    }

    public function test_superadmin_can_create_a_government_account_atomically(): void
    {
        $response = $this->actingAs($this->superadminUser)->post(
            '/HalAkunPenggunaSA/AkunPemerintah/FormTambahAkunPemerintah/SimpanAkunPemerintah',
            [
                'name' => 'Dinas Test',
                'email' => 'dinas-new@example.test',
                'phone' => '081234567890',
                'street' => 'Jalan Pemerintah',
                'district_id' => DB::table('villages')->where('id', $this->villageId)->value('district_id'),
                'village_id' => $this->villageId,
                'password' => 'secure-password',
                'username' => 'dinas-new',
            ]
        );

        $response->assertRedirect();

        $createdUser = User::where('username', 'dinas-new')->firstOrFail();
        $government = Government::where('user_id', $createdUser->id)->firstOrFail();

        self::assertSame(2, (int) $createdUser->role_id);
        self::assertTrue(Hash::check('secure-password', $createdUser->password));
        self::assertSame('Dinas Test', $government->name);
    }

    public function test_only_superadmin_can_create_government_accounts(): void
    {
        $this->actingAs($this->governmentUser)
            ->post('/HalAkunPenggunaSA/AkunPemerintah/FormTambahAkunPemerintah/SimpanAkunPemerintah', [])
            ->assertForbidden();

        self::assertDatabaseCount('governments', 0);
    }
}
