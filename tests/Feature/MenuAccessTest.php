<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MenuAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guest_to_login_and_user_to_first_accessible_menu(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->get('/')->assertRedirect('/login');

        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin)->get('/')->assertRedirect('/dashboard');

        $posOnlyRole = Role::create([
            'code' => 'pos_only',
            'name' => 'POS Only',
            'max_discount_percent' => '0.0000',
            'is_system' => false,
        ]);
        $posViewId = Permission::where('code', 'pos.view')->value('id');
        $posOnlyRole->permissions()->attach($posViewId);

        $cashier = User::factory()->create();
        $cashier->roles()->attach($posOnlyRole->id);

        $this->actingAs($cashier)->get('/')->assertRedirect('/pos');
    }

    public function test_guests_are_redirected_to_login_for_all_main_menus(): void
    {
        $urls = [
            '/dashboard',
            '/master-data',
            '/purchases',
            '/sales',
            '/pos',
            '/inventory',
            '/accounting',
            '/data-process',
            '/reports',
            '/settings',
            '/settings/users',
            '/settings/roles',
            '/settings/audit-logs',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_authenticated_super_admin_can_access_all_main_menus_and_submenus(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'is_super_admin' => true,
        ]);

        $this->actingAs($user);

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dashboard'));

        $this->get('/pos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('pos/index'));

        $this->get('/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/index'));

        $this->get('/settings/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/users/index'));

        $this->get('/settings/roles')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/roles/index'));

        $this->get('/settings/audit-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/audit-logs/index'));

        $this->get('/settings/general')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/general/index'));

        $this->get('/settings/number-formats')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/number-formats/index'));

        $placeholderRoutes = [
            ['/master-data', 'master-data', null],
            ['/master-data/items', 'master-data', 'master-data.items'],
            ['/master-data/suppliers', 'master-data', 'master-data.suppliers'],
            ['/master-data/customers', 'master-data', 'master-data.customers'],
            ['/master-data/salesmen', 'master-data', 'master-data.salesmen'],
            ['/master-data/references', 'master-data', 'master-data.references'],
            ['/purchases', 'purchases', null],
            ['/purchases/orders', 'purchases', 'purchases.orders'],
            ['/purchases/invoices', 'purchases', 'purchases.invoices'],
            ['/purchases/returns', 'purchases', 'purchases.returns'],
            ['/purchases/payments', 'purchases', 'purchases.payments'],
            ['/sales', 'sales', null],
            ['/sales/orders', 'sales', 'sales.orders'],
            ['/sales/invoices', 'sales', 'sales.invoices'],
            ['/sales/returns', 'sales', 'sales.returns'],
            ['/sales/payments', 'sales', 'sales.payments'],
            ['/inventory', 'inventory', null],
            ['/inventory/opening', 'inventory', 'inventory.opening'],
            ['/inventory/in', 'inventory', 'inventory.in'],
            ['/inventory/out', 'inventory', 'inventory.out'],
            ['/inventory/opname', 'inventory', 'inventory.opname'],
            ['/inventory/transfer', 'inventory', 'inventory.transfer'],
            ['/inventory/assembly', 'inventory', 'inventory.assembly'],
            ['/inventory/stock-card', 'inventory', 'inventory.stock-card'],
            ['/accounting', 'accounting', null],
            ['/accounting/accounts', 'accounting', 'accounting.accounts'],
            ['/accounting/account-settings', 'accounting', 'accounting.account-settings'],
            ['/accounting/journals', 'accounting', 'accounting.journals'],
            ['/accounting/cash-in', 'accounting', 'accounting.cash-in'],
            ['/accounting/cash-out', 'accounting', 'accounting.cash-out'],
            ['/accounting/cash-transfer', 'accounting', 'accounting.cash-transfer'],
            ['/data-process', 'data-process', null],
            ['/data-process/periods', 'data-process', 'data-process.periods'],
            ['/data-process/import', 'data-process', 'data-process.import'],
            ['/data-process/backup', 'data-process', 'data-process.backup'],
            ['/reports', 'reports', null],
            ['/reports/sales', 'reports', 'reports.sales'],
            ['/reports/payables-receivables', 'reports', 'reports.payables-receivables'],
            ['/reports/inventory', 'reports', 'reports.inventory'],
            ['/reports/profit-loss', 'reports', 'reports.profit-loss'],
        ];

        foreach ($placeholderRoutes as [$url, $activeMenu, $activeSubmenu]) {
            $this->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('module/placeholder')
                    ->where('activeMenu', $activeMenu)
                    ->where('activeSubmenu', $activeSubmenu)
                );
        }
    }
}
