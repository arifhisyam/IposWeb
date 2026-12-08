<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_with_dashboard_permission_can_visit_the_dashboard(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $role = Role::create([
            'code' => 'viewer',
            'name' => 'Viewer',
            'max_discount_percent' => '0.0000',
            'is_system' => false,
        ]);
        $perm = Permission::where('code', 'dashboard.view')->firstOrFail();
        $role->permissions()->attach($perm->id);
        $user->roles()->attach($role->id);

        $this->actingAs($user);

        $this->get('/dashboard')->assertOk();
    }

    public function test_authenticated_users_without_dashboard_permission_are_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/dashboard')->assertForbidden();
    }
}
