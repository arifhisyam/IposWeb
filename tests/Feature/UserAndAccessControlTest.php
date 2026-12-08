<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AuditLogService;
use App\Support\CostSanitizer;
use App\Support\PermissionRegistry;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserAndAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_super_admin_can_crud_user_reset_password_and_toggle_status_with_audit_logs(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $cashierRole = Role::where('code', 'cashier')->firstOrFail();
        $warehouseRole = Role::where('code', 'warehouse')->firstOrFail();
        $mainWarehouse = Warehouse::where('code', 'GD-UTAMA')->firstOrFail();
        $branchWarehouse = Warehouse::create([
            'code' => 'GD-CAB1',
            'name' => 'Gudang Cabang 1',
            'is_default' => false,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        // 1. Create user
        $this->post('/settings/users', [
            'username' => 'budi.kasir',
            'name' => 'Budi Santoso',
            'email' => 'budi@iposweb.local',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'is_active' => true,
            'is_super_admin' => false,
            'role_ids' => [$cashierRole->id],
            'warehouse_ids' => [$mainWarehouse->id],
            'default_warehouse_id' => $mainWarehouse->id,
        ])->assertRedirect('/settings/users');

        $budi = User::where('username', 'budi.kasir')->firstOrFail();
        $this->assertTrue($budi->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.create',
            'auditable_id' => $budi->id,
            'user_id' => $admin->id,
        ]);

        // 2. Update user with multiple roles and specific warehouse
        $this->put("/settings/users/{$budi->id}", [
            'username' => 'budi.kasir',
            'name' => 'Budi Santoso Updated',
            'email' => 'budi.baru@iposweb.local',
            'is_active' => true,
            'is_super_admin' => false,
            'role_ids' => [$cashierRole->id, $warehouseRole->id],
            'warehouse_ids' => [$branchWarehouse->id],
            'default_warehouse_id' => $branchWarehouse->id,
        ])->assertRedirect('/settings/users');

        $budi->refresh();
        $this->assertSame('Budi Santoso Updated', $budi->name);
        $this->assertTrue($budi->canAccessWarehouse($branchWarehouse->id));
        $this->assertFalse($budi->canAccessWarehouse($mainWarehouse->id));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.update',
            'auditable_id' => $budi->id,
        ]);

        // 3. Reset password
        $this->patch("/settings/users/{$budi->id}/reset-password", [
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertRedirect('/settings/users');

        $budi->refresh();
        $this->assertTrue(Hash::check('baru12345', $budi->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.reset_password',
            'auditable_id' => $budi->id,
        ]);

        // 4. Deactivate user -> cannot login
        $this->patch("/settings/users/{$budi->id}/toggle-status", [
            'is_active' => false,
        ])->assertRedirect('/settings/users');

        $budi->refresh();
        $this->assertFalse($budi->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deactivate',
            'auditable_id' => $budi->id,
        ]);

        // Logout admin, attempt login as deactivated budi
        $this->post('/logout');
        $this->post('/login', [
            'username' => 'budi.kasir',
            'password' => 'baru12345',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // Reactivate and verify login works with new password
        $this->actingAs($admin);
        $this->patch("/settings/users/{$budi->id}/toggle-status", [
            'is_active' => true,
        ])->assertRedirect('/settings/users');

        $this->post('/logout');
        $this->post('/login', [
            'username' => 'budi.kasir',
            'password' => 'baru12345',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($budi);
    }

    public function test_already_logged_in_user_is_kicked_out_immediately_when_deactivated(): void
    {
        $cashierRole = Role::where('code', 'cashier')->firstOrFail();
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($cashierRole->id);

        $this->actingAs($user);
        $this->get('/pos')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/pos')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_user_cannot_deactivate_self_or_last_active_super_admin(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $this->patch("/settings/users/{$admin->id}/toggle-status", [
            'is_active' => false,
        ])->assertSessionHasErrors('is_active');

        $admin->refresh();
        $this->assertTrue($admin->is_active);
    }

    public function test_two_different_groups_see_different_menus_and_are_rejected_without_permission(): void
    {
        $cashierRole = Role::where('code', 'cashier')->firstOrFail();
        $warehouseRole = Role::where('code', 'warehouse')->firstOrFail();
        $accountingRole = Role::where('code', 'accounting')->firstOrFail();

        $cashier = User::factory()->create(['username' => 'kasir_uji']);
        $cashier->roles()->attach($cashierRole->id);

        $warehouseUser = User::factory()->create(['username' => 'gudang_uji']);
        $warehouseUser->roles()->attach($warehouseRole->id);

        $accountant = User::factory()->create(['username' => 'akuntan_uji']);
        $accountant->roles()->attach($accountingRole->id);

        // Cashier: allowed POS, rejected from Inventory Opname, Accounting, Settings
        $this->actingAs($cashier);
        $this->get('/pos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.permissions', fn ($perms) => in_array('pos.view', $perms->toArray(), true)
                    && ! in_array('inventory.opname.view', $perms->toArray(), true)
                    && ! in_array('accounting.journals.view', $perms->toArray(), true)
                )
            );
        $this->get('/inventory/opname')->assertForbidden();
        $this->get('/accounting/journals')->assertForbidden();
        $this->get('/settings/users')->assertForbidden();
        $this->post('/settings/users', [])->assertForbidden();

        // Warehouse: allowed Inventory Opname & Transfer, rejected from POS & Accounting & Settings
        $this->actingAs($warehouseUser);
        $this->get('/inventory/opname')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.permissions', fn ($perms) => in_array('inventory.opname.view', $perms->toArray(), true)
                    && ! in_array('pos.view', $perms->toArray(), true)
                    && ! in_array('accounting.journals.view', $perms->toArray(), true)
                )
            );
        $this->get('/inventory/transfer')->assertOk();
        $this->get('/pos')->assertForbidden();
        $this->get('/accounting/cash-in')->assertForbidden();
        $this->get('/settings/roles')->assertForbidden();

        // Accountant: allowed Accounting & Profit-Loss, rejected from POS & Inventory
        $this->actingAs($accountant);
        $this->get('/accounting/journals')->assertOk();
        $this->get('/accounting/cash-in')->assertOk();
        $this->get('/reports/profit-loss')->assertOk();
        $this->get('/pos')->assertForbidden();
        $this->get('/inventory/in')->assertForbidden();
    }

    public function test_custom_role_crud_and_multi_role_merging_and_highest_discount(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Create custom role with special permissions and 15% discount
        $this->post('/settings/roles', [
            'code' => 'supervisor',
            'name' => 'Supervisor Toko',
            'description' => 'Bisa ubah harga dan beri diskon 15%',
            'max_discount_percent' => '15.00',
            'permission_codes' => [
                'dashboard.view',
                'pos.view',
                'pos.create',
                'pos.cancel',
                PermissionRegistry::SPECIAL_EDIT_PRICE,
                PermissionRegistry::SPECIAL_GIVE_DISCOUNT,
                PermissionRegistry::SPECIAL_SELL_BELOW_COST,
            ],
        ])->assertRedirect('/settings/roles');

        $supervisorRole = Role::where('code', 'supervisor')->firstOrFail();
        $this->assertFalse($supervisorRole->is_system);
        $this->assertSame('15.0000', (string) $supervisorRole->max_discount_percent);

        // Create second custom role with 35% discount but WITHOUT give_discount permission -> normalized to 0
        $this->post('/settings/roles', [
            'code' => 'tanpa_diskon',
            'name' => 'Tanpa Diskon',
            'description' => 'Tidak boleh diskon',
            'max_discount_percent' => '35',
            'permission_codes' => ['dashboard.view', 'inventory.in.view'],
        ])->assertRedirect('/settings/roles');

        $noDiscountRole = Role::where('code', 'tanpa_diskon')->firstOrFail();
        $this->assertSame('0.0000', (string) $noDiscountRole->max_discount_percent);

        // User with Cashier (10%) + Supervisor (15%) + Warehouse (0%) -> union of permissions & max 15%
        $cashierRole = Role::where('code', 'cashier')->firstOrFail();
        $warehouseRole = Role::where('code', 'warehouse')->firstOrFail();

        $multiUser = User::factory()->create(['username' => 'multi_user']);
        $multiUser->roles()->attach([$cashierRole->id, $warehouseRole->id, $supervisorRole->id]);

        $this->assertTrue($multiUser->hasPermission('pos.view'));
        $this->assertTrue($multiUser->hasPermission('inventory.opname.view'));
        $this->assertTrue($multiUser->canEditPrice());
        $this->assertTrue($multiUser->canGiveDiscount());
        $this->assertTrue($multiUser->canSellBelowCost());
        $this->assertFalse($multiUser->canViewCost());
        $this->assertSame('15.0000', $multiUser->maxDiscountPercent());
    }

    public function test_privilege_escalation_is_blocked_for_non_super_admin(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $superAdminRole = Role::where('code', 'super_admin')->firstOrFail();
        $cashierRole = Role::where('code', 'cashier')->firstOrFail();
        $accountingRole = Role::where('code', 'accounting')->firstOrFail();
        $mainWarehouse = Warehouse::where('code', 'GD-UTAMA')->firstOrFail();
        $otherWarehouse = Warehouse::create([
            'code' => 'GD-LAIN',
            'name' => 'Gudang Lain',
            'is_default' => false,
            'is_active' => true,
        ]);

        // Create a sub-admin role that can manage users & roles, has 20% discount, NO view_cost, NO accounting
        $subAdminRole = Role::create([
            'code' => 'sub_admin',
            'name' => 'Sub Admin',
            'max_discount_percent' => '20.0000',
            'is_system' => false,
        ]);
        $subPermIds = Permission::whereIn('code', [
            'dashboard.view',
            'settings.users.view',
            'settings.users.create',
            'settings.users.edit',
            'settings.roles.view',
            'settings.roles.create',
            'settings.roles.edit',
            'pos.view',
            PermissionRegistry::SPECIAL_GIVE_DISCOUNT,
        ])->pluck('id')->all();
        $subAdminRole->permissions()->sync($subPermIds);

        $subAdmin = User::factory()->create(['username' => 'subadmin']);
        $subAdmin->roles()->attach($subAdminRole->id);
        $subAdmin->warehouses()->attach($mainWarehouse->id, ['is_default' => true]);

        $this->actingAs($subAdmin);

        // 1. Cannot edit super_admin role
        $this->put("/settings/roles/{$superAdminRole->id}", [
            'name' => 'Hacked Super Admin',
            'description' => 'x',
            'max_discount_percent' => '20',
            'permission_codes' => ['dashboard.view'],
        ])->assertForbidden();

        // 2. Cannot create a role with a permission subAdmin lacks (e.g. special.view_cost)
        $this->post('/settings/roles', [
            'code' => 'escalated_role',
            'name' => 'Escalated',
            'description' => '',
            'max_discount_percent' => '10',
            'permission_codes' => ['dashboard.view', PermissionRegistry::SPECIAL_VIEW_COST],
        ])->assertForbidden();

        // 3. Cannot create a role with discount higher than subAdmin's 20%
        $this->post('/settings/roles', [
            'code' => 'high_disc',
            'name' => 'High Discount',
            'description' => '',
            'max_discount_percent' => '25',
            'permission_codes' => ['dashboard.view', PermissionRegistry::SPECIAL_GIVE_DISCOUNT],
        ])->assertForbidden();

        // 4. Cannot assign super_admin flag or super_admin role to new user
        $this->post('/settings/users', [
            'username' => 'hacker01',
            'name' => 'Hacker',
            'email' => null,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_active' => true,
            'is_super_admin' => true,
            'role_ids' => [$cashierRole->id],
            'warehouse_ids' => [$mainWarehouse->id],
        ])->assertForbidden();

        $this->post('/settings/users', [
            'username' => 'hacker02',
            'name' => 'Hacker 2',
            'email' => null,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_active' => true,
            'is_super_admin' => false,
            'role_ids' => [$superAdminRole->id],
            'warehouse_ids' => [$mainWarehouse->id],
        ])->assertForbidden();

        // 5. Cannot assign a role containing permissions subAdmin lacks (accountingRole) even to self
        $this->put("/settings/users/{$subAdmin->id}", [
            'username' => 'subadmin',
            'name' => 'Sub Admin',
            'email' => $subAdmin->email,
            'is_active' => true,
            'is_super_admin' => false,
            'role_ids' => [$subAdminRole->id, $accountingRole->id],
            'warehouse_ids' => [$mainWarehouse->id],
            'default_warehouse_id' => $mainWarehouse->id,
        ])->assertForbidden();

        // 6. Cannot assign a warehouse subAdmin lacks
        $this->post('/settings/users', [
            'username' => 'wh_escalate',
            'name' => 'WH Escalate',
            'email' => null,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_active' => true,
            'is_super_admin' => false,
            'role_ids' => [$cashierRole->id],
            'warehouse_ids' => [$otherWarehouse->id],
            'default_warehouse_id' => $otherWarehouse->id,
        ])->assertForbidden();

        // 7. Cannot edit or reset password of Super Admin user
        $this->patch("/settings/users/{$admin->id}/reset-password", [
            'password' => 'hacked123',
            'password_confirmation' => 'hacked123',
        ])->assertForbidden();

        $this->patch("/settings/users/{$admin->id}/toggle-status", [
            'is_active' => false,
        ])->assertForbidden();
    }

    public function test_hpp_fields_are_removed_from_server_response_when_user_lacks_view_cost_permission(): void
    {
        $auditService = app(AuditLogService::class);
        $auditService->record(
            action: 'item.update',
            auditable: User::class,
            summary: 'Ubah harga dan HPP item contoh',
            oldValues: [
                'name' => 'Mouse',
                'avg_cost' => '50000.0000',
                'last_purchase_cost' => '52000.0000',
                'lines' => [
                    ['item_id' => 1, 'unit_cost' => '50000.0000', 'sale_price' => '75000.00'],
                ],
            ],
            newValues: [
                'name' => 'Mouse',
                'avg_cost' => '55000.0000',
                'total_cogs' => '110000.00',
            ],
        );

        // Role with settings.audit-logs.view WITHOUT special.view_cost
        $auditorNoCostRole = Role::create([
            'code' => 'auditor_no_cost',
            'name' => 'Auditor Tanpa HPP',
            'max_discount_percent' => '0.0000',
            'is_system' => false,
        ]);
        $auditViewPerm = Permission::where('code', 'settings.audit-logs.view')->firstOrFail();
        $auditorNoCostRole->permissions()->attach($auditViewPerm->id);

        $auditorNoCost = User::factory()->create(['username' => 'auditor_no_hpp']);
        $auditorNoCost->roles()->attach($auditorNoCostRole->id);

        $this->actingAs($auditorNoCost)
            ->get('/settings/audit-logs')
            ->assertOk()
            ->assertInertia(function (Assert $page): void {
                $page->component('settings/audit-logs/index');
                $props = $page->toArray()['props'];
                $logRow = collect($props['logs'])->firstWhere('action', 'item.update');
                $this->assertNotNull($logRow);
                $this->assertArrayNotHasKey('avg_cost', $logRow['old_values']);
                $this->assertArrayNotHasKey('last_purchase_cost', $logRow['old_values']);
                $this->assertArrayNotHasKey('unit_cost', $logRow['old_values']['lines'][0]);
                $this->assertSame('75000.00', $logRow['old_values']['lines'][0]['sale_price']);
                $this->assertArrayNotHasKey('avg_cost', $logRow['new_values']);
                $this->assertArrayNotHasKey('total_cogs', $logRow['new_values']);
            });

        // Super admin (has special.view_cost) still receives HPP fields
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->get('/settings/audit-logs')
            ->assertOk()
            ->assertInertia(function (Assert $page): void {
                $props = $page->toArray()['props'];
                $logRow = collect($props['logs'])->firstWhere('action', 'item.update');
                $this->assertSame('50000.0000', $logRow['old_values']['avg_cost']);
                $this->assertSame('55000.0000', $logRow['new_values']['avg_cost']);
            });

        // Direct CostSanitizer unit verification
        $sanitized = CostSanitizer::sanitizeArray([
            'sale_price' => '100000.00',
            'avg_cost' => '60000.0000',
            'total_cost' => '120000.00',
        ], $auditorNoCost);

        $this->assertSame(['sale_price' => '100000.00'], $sanitized);
    }
}
