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

    public function test_each_role_can_access_only_its_own_dashboard(): void
    {
        foreach ([
            1 => '/DashboardSA',
            2 => '/DashboardPemerintah',
            3 => '/HomepagePetani',
            4 => '/HomepageKT',
        ] as $allowedRole => $path) {
            $this->createRole($allowedRole, 'role-' . $allowedRole);
        }

        foreach ([
            1 => '/DashboardSA',
            2 => '/DashboardPemerintah',
            3 => '/HomepagePetani',
            4 => '/HomepageKT',
        ] as $allowedRole => $path) {
            for ($roleId = 1; $roleId <= 4; $roleId++) {
                $user = User::create([
                    'username' => 'role-' . $allowedRole . '-as-' . $roleId,
                    'password' => 'password',
                    'role_id' => $roleId,
                    'status' => 'active',
                ]);

                $response = $this->actingAs($user)->get($path);

                if ($roleId === $allowedRole) {
                    $response->assertOk();
                } else {
                    $response->assertForbidden();
                }

                auth()->logout();
            }
        }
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
