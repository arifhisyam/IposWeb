<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MenuAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guest_to_login_and_user_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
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
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_authenticated_user_can_access_all_main_menus_and_submenus(): void
    {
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
            ['/accounting', 'accounting', null],
            ['/data-process', 'data-process', null],
            ['/reports', 'reports', null],
            ['/reports/sales', 'reports', 'reports.sales'],
            ['/reports/payables-receivables', 'reports', 'reports.payables-receivables'],
            ['/reports/inventory', 'reports', 'reports.inventory'],
            ['/reports/profit-loss', 'reports', 'reports.profit-loss'],
            ['/settings', 'settings', null],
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
