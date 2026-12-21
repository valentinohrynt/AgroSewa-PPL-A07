<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private function createRole(int $id, string $name): void
    {
        DB::table('roles')->insert([
            'id' => $id,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_a_lender_cannot_access_borrower_routes(): void
    {
        $this->createRole(4, 'lender');
        $user = User::create([
            'username' => 'lender-test',
            'password' => 'password',
            'role_id' => 4,
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get('/HomepagePetani')
            ->assertForbidden();
    }

    public function test_inactive_users_are_redirected_out_of_role_routes(): void
    {
        $this->createRole(3, 'borrower');
        $user = User::create([
            'username' => 'inactive-borrower',
            'password' => 'password',
            'role_id' => 3,
            'status' => 'inactive',
        ]);

        $this->actingAs($user)
            ->get('/HomepagePetani')
            ->assertRedirect(route('blocked'));
    }
}
