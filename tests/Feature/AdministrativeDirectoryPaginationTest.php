<?php

namespace Tests\Feature;

use App\Models\Borrower;
use App\Models\Government;
use App\Models\Lender;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdministrativeDirectoryPaginationTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;
    private User $governmentUser;
    private Lender $lender;
    private int $villageId;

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
            'name' => 'Pagination District',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->villageId = DB::table('villages')->insertGetId([
            'name' => 'Pagination Village',
            'district_id' => $districtId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->superadmin = $this->createUser('pagination-superadmin', 1);
        $this->governmentUser = $this->createUser('pagination-government', 2);
        $lenderUser = $this->createUser('pagination-lender', 4);

        $this->lender = Lender::create([
            'name' => 'Pagination Base Lender',
            'phone' => '081234567890',
            'street' => 'Pagination Street',
            'village_id' => $this->villageId,
            'user_id' => $lenderUser->id,
        ]);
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

    public function test_administrative_account_directories_are_server_paginated_and_searchable(): void
    {
        for ($i = 1; $i <= 26; $i++) {
            $suffix = str_pad((string) $i, 2, '0', STR_PAD_LEFT);

            $lenderUser = $this->createUser('directory-lender-' . $suffix, 4);
            Lender::create([
                'name' => 'Directory Lender ' . $suffix,
                'phone' => '081234567890',
                'street' => 'Lender Street',
                'village_id' => $this->villageId,
                'user_id' => $lenderUser->id,
            ]);

            $governmentUser = $this->createUser('directory-government-' . $suffix, 2);
            Government::create([
                'name' => 'Directory Government ' . $suffix,
                'phone' => '081234567890',
                'street' => 'Government Street',
                'village_id' => $this->villageId,
                'user_id' => $governmentUser->id,
            ]);

            $borrowerUser = $this->createUser('directory-borrower-' . $suffix, 3);
            Borrower::create([
                'name' => 'Directory Borrower ' . $suffix,
                'nik' => '9876543210' . str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'phone' => '081234567890',
                'street' => 'Borrower Street',
                'land_area' => 1.25,
                'village_id' => $this->villageId,
                'user_id' => $borrowerUser->id,
                'lender_id' => $this->lender->id,
            ]);
        }

        $this->actingAs($this->governmentUser)
            ->get('/HalAkunKelompokTaniPemerintah')
            ->assertOk()
            ->assertSee('page=2')
            ->assertDontSee('Directory Lender 26');

        $this->actingAs($this->governmentUser)
            ->get('/HalAkunKelompokTaniPemerintah?search=Directory%20Lender%2026')
            ->assertOk()
            ->assertSee('Directory Lender 26')
            ->assertDontSee('Directory Lender 01');

        $this->actingAs($this->superadmin)
            ->get('/HalAkunPenggunaSA/AkunPemerintah')
            ->assertOk()
            ->assertSee('page=2')
            ->assertDontSee('Directory Government 26');

        $this->actingAs($this->superadmin)
            ->get('/HalAkunPenggunaSA/AkunPemerintah?search=Directory%20Government%2026')
            ->assertOk()
            ->assertSee('Directory Government 26')
            ->assertDontSee('Directory Government 01');

        $this->actingAs($this->superadmin)
            ->get('/HalAkunPenggunaSA/AkunPetani')
            ->assertOk()
            ->assertSee('page=2')
            ->assertDontSee('Directory Borrower 26');

        $this->actingAs($this->superadmin)
            ->get('/HalAkunPenggunaSA/AkunPetani?search=Directory%20Borrower%2026')
            ->assertOk()
            ->assertSee('Directory Borrower 26')
            ->assertDontSee('Directory Borrower 01');
    }
}
