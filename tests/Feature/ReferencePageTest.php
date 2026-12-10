<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReferencePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->actingAs(User::where('username', 'admin')->firstOrFail());
    }

    public function test_default_tab_is_units_and_lists_seeded_data(): void
    {
        $this->get('/master-data/references')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('master-data/references/index')
                ->where('tab', 'units')
                ->has('rows', 6)
                ->where('meta.total', 6)
                ->where('filters.status', 'all')
                ->where('filters.search', '')
                ->has('accounts', 0)
            );
    }

    public function test_unknown_tab_falls_back_to_units(): void
    {
        $this->get('/master-data/references?tab=xxx')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('tab', 'units'));
    }

    public function test_each_tab_returns_its_own_fields(): void
    {
        $this->get('/master-data/references?tab=categories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'categories')
                ->has('rows', 4)
                ->where('rows.0.code', 'ATK')
                ->has('rows.0.description')
            );

        $this->get('/master-data/references?tab=banks')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'banks')
                ->has('rows', 3)
                ->where('rows.0.code', 'BCA')
                ->where('rows.0.account_label', '1103 - Bank BCA')
                ->where('rows.0.card_fee_percent', '0.0000')
                ->where('accounts', fn ($accounts) => collect($accounts)->pluck('code')->contains('1101'))
            );

        $this->get('/master-data/references?tab=warehouses')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'warehouses')
                ->has('rows', 1)
                ->where('rows.0.code', 'GD-UTAMA')
                ->where('rows.0.is_default', true)
            );
    }

    public function test_search_status_sort_and_pagination(): void
    {
        $this->get('/master-data/references?tab=units&search=Kilo')
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows', 1)
                ->where('rows.0.code', 'KG')
                ->where('filters.search', 'Kilo')
            );

        Unit::where('code', 'PCS')->update(['is_active' => false]);

        $this->get('/master-data/references?tab=units&status=inactive')
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows', 1)
                ->where('rows.0.code', 'PCS')
            );

        $this->get('/master-data/references?tab=units&status=active')
            ->assertInertia(fn (Assert $page) => $page->has('rows', 5));

        // Kolom urut yang tidak diizinkan kembali ke kode.
        $this->get('/master-data/references?tab=units&sort=password')
            ->assertInertia(fn (Assert $page) => $page->where('filters.sort', 'code'));

        for ($i = 1; $i <= 12; $i++) {
            Unit::create(['code' => sprintf('T%02d', $i), 'name' => "Tes {$i}", 'is_active' => true]);
        }

        $this->get('/master-data/references?tab=units&per_page=10&page=2')
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows', 8)
                ->where('meta.current_page', 2)
                ->where('meta.total', 18)
            );
    }

    public function test_page_requires_view_permission(): void
    {
        $nobody = User::factory()->create();
        $this->actingAs($nobody)->get('/master-data/references')->assertForbidden();

        $role = Role::create([
            'code' => 'ref_viewer',
            'name' => 'Ref Viewer',
            'max_discount_percent' => '0.0000',
            'is_system' => false,
        ]);
        $role->permissions()->attach(Permission::where('code', 'master-data.references.view')->value('id'));

        $viewer = User::factory()->create();
        $viewer->roles()->attach($role->id);

        $this->actingAs($viewer)->get('/master-data/references')->assertOk();
    }
}
