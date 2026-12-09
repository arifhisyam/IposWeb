<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\CompanySettingSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GeneralAndAppearanceSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->seed([
            SuperAdminSeeder::class,
            RolePermissionSeeder::class,
            CompanySettingSeeder::class,
            MasterDataSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'admin')->firstOrFail();
    }

    public function test_user_without_general_permission_cannot_view_or_update_general_settings(): void
    {
        $cashierRole = Role::query()->where('code', 'cashier')->firstOrFail();
        $cashier = User::factory()->create(['username' => 'kasir01']);
        $cashier->roles()->attach($cashierRole->id);

        $this->actingAs($cashier)
            ->get('/settings/general')
            ->assertForbidden();

        $this->actingAs($cashier)
            ->post('/settings/general/company', ['name' => 'Unauthorized Co'])
            ->assertForbidden();

        $this->actingAs($cashier)
            ->put('/settings/general/preferences', [
                'default_warehouse_id' => 1,
                'allow_negative_stock' => true,
                'pos_rounding_unit' => 100,
                'pos_rounding_mode' => 'up',
            ])
            ->assertForbidden();

        $this->actingAs($cashier)
            ->post('/settings/general/appearance', [
                'theme_color' => 'emerald',
                'theme_mode' => 'dark',
            ])
            ->assertForbidden();
    }

    public function test_view_only_user_can_view_but_cannot_update_general_settings(): void
    {
        $viewerRole = Role::query()->create([
            'code' => 'settings-viewer',
            'name' => 'Settings Viewer',
            'max_discount_percent' => '0.00',
            'can_view_hpp' => false,
        ]);
        $viewerRole->permissions()->sync(
            \App\Models\Permission::query()->whereIn('code', ['settings.view', 'settings.general.view'])->pluck('id')
        );

        $viewer = User::factory()->create(['username' => 'viewer01']);
        $viewer->roles()->attach($viewerRole->id);

        $this->actingAs($viewer)
            ->get('/settings/general')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/general/index')
                ->where('general.allow_negative_stock', false)
                ->where('general.pos_rounding_unit', 0)
                ->where('general.pos_rounding_mode', 'nearest')
            );

        $this->actingAs($viewer)
            ->post('/settings/general/company', ['name' => 'Blocked Update'])
            ->assertForbidden();
    }

    public function test_company_profile_and_logo_can_be_updated_immediately_without_license_activation(): void
    {
        $company = Company::query()->where('code', 'MAIN')->firstOrFail();
        $this->assertNull($company->license_key);
        $this->assertNull($company->activated_at);

        $logo = UploadedFile::fake()->image('logo-toko.png', 240, 240);

        $response = $this->actingAs($this->admin)
            ->post('/settings/general/company', [
                'name' => 'Toko Berkah Sentosa',
                'legal_name' => 'PT Berkah Sentosa Abadi',
                'address' => 'Jl. Sudirman No. 88',
                'city' => 'Bandung',
                'phone' => '022-7001234',
                'email' => 'kontak@berkah.local',
                'website' => 'https://berkah.local',
                'npwp' => '01.234.567.8-901.000',
                'logo' => $logo,
            ]);

        $response->assertRedirect('/settings/general');

        $company->refresh();
        $this->assertSame('Toko Berkah Sentosa', $company->name);
        $this->assertSame('Jl. Sudirman No. 88', $company->address);
        $this->assertSame('022-7001234', $company->phone);
        $this->assertNotNull($company->logo_path);
        $this->assertNull($company->license_key);
        $this->assertNull($company->activated_at);
        Storage::disk('public')->assertExists($company->logo_path);

        // Changes are immediately visible in Inertia shared props across pages
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('company.name', 'Toko Berkah Sentosa')
                ->where('company.address', 'Jl. Sudirman No. 88')
                ->where('company.phone', '022-7001234')
                ->where('company.logo_url', '/storage/'.$company->logo_path)
            );

        $oldLogoPath = $company->logo_path;

        // Removing logo deletes stored file and clears shared logo_url
        $this->actingAs($this->admin)
            ->post('/settings/general/company', [
                'name' => 'Toko Berkah Sentosa',
                'remove_logo' => true,
            ])
            ->assertRedirect('/settings/general');

        $company->refresh();
        $this->assertNull($company->logo_path);
        Storage::disk('public')->assertMissing($oldLogoPath);

        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'settings.company.updated',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_logo_and_background_reject_svg_and_oversized_uploads(): void
    {
        $svgFile = UploadedFile::fake()->createWithContent(
            'malicious.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        );

        $this->actingAs($this->admin)
            ->post('/settings/general/company', [
                'name' => 'Toko Valid',
                'logo' => $svgFile,
            ])
            ->assertSessionHasErrors('logo');

        $tooBigLogo = UploadedFile::fake()->create('huge.png', 2500, 'image/png');
        $this->actingAs($this->admin)
            ->post('/settings/general/company', [
                'name' => 'Toko Valid',
                'logo' => $tooBigLogo,
            ])
            ->assertSessionHasErrors('logo');

        $this->actingAs($this->admin)
            ->post('/settings/general/appearance', [
                'theme_color' => 'blue',
                'theme_mode' => 'light',
                'background' => $svgFile,
            ])
            ->assertSessionHasErrors('background');

        $tooBigBg = UploadedFile::fake()->create('huge-bg.webp', 4500, 'image/webp');
        $this->actingAs($this->admin)
            ->post('/settings/general/appearance', [
                'theme_color' => 'blue',
                'theme_mode' => 'light',
                'background' => $tooBigBg,
            ])
            ->assertSessionHasErrors('background');
    }

    public function test_general_settings_update_warehouse_negative_stock_rounding_and_receipt_text(): void
    {
        $branchWarehouse = Warehouse::query()->create([
            'code' => 'GD-CABANG',
            'name' => 'Gudang Cabang Selatan',
            'is_default' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->put('/settings/general/preferences', [
                'default_warehouse_id' => $branchWarehouse->id,
                'allow_negative_stock' => true,
                'pos_rounding_unit' => 500,
                'pos_rounding_mode' => 'up',
                'receipt_header' => "SELAMAT BERBELANJA\nPROMO AKHIR TAHUN",
                'receipt_footer' => 'Simpan struk ini untuk garansi.',
            ]);

        $response->assertRedirect('/settings/general');

        $this->assertTrue($branchWarehouse->fresh()->is_default);
        $this->assertFalse(Warehouse::query()->where('code', 'GD-UTAMA')->firstOrFail()->is_default);

        $this->assertSame('true', Setting::query()->where('key', 'allow_negative_stock')->value('value'));
        $this->assertSame('500', Setting::query()->where('key', 'pos_rounding_unit')->value('value'));
        $this->assertSame('up', Setting::query()->where('key', 'pos_rounding_mode')->value('value'));

        $this->actingAs($this->admin)
            ->get('/settings/general')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('generalSettings.default_warehouse_id', $branchWarehouse->id)
                ->where('generalSettings.default_warehouse_name', 'Gudang Cabang Selatan')
                ->where('generalSettings.allow_negative_stock', true)
                ->where('generalSettings.pos_rounding_unit', 500)
                ->where('generalSettings.pos_rounding_mode', 'up')
                ->where('company.receipt_header', "SELAMAT BERBELANJA\nPROMO AKHIR TAHUN")
                ->where('company.receipt_footer', 'Simpan struk ini untuk garansi.')
            );
    }

    public function test_appearance_settings_update_theme_mode_color_and_background_immediately(): void
    {
        $bgImage = UploadedFile::fake()->image('wallpaper.jpg', 1280, 720);

        $this->actingAs($this->admin)
            ->post('/settings/general/appearance', [
                'theme_color' => 'emerald',
                'theme_mode' => 'dark',
                'background' => $bgImage,
            ])
            ->assertRedirect('/settings/general');

        $bgPath = Setting::query()->where('key', 'background_path')->value('value');
        $this->assertNotEmpty($bgPath);
        Storage::disk('public')->assertExists($bgPath);

        // Immediately visible across main app, POS, and login props
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('appearance.theme_color', 'emerald')
                ->where('appearance.theme_mode', 'dark')
                ->where('appearance.background_url', '/storage/'.$bgPath)
            );

        $this->actingAs($this->admin)
            ->get('/pos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('appearance.theme_color', 'emerald')
                ->where('appearance.theme_mode', 'dark')
            );

        // Remove background clears stored file
        $this->actingAs($this->admin)
            ->post('/settings/general/appearance', [
                'theme_color' => 'indigo',
                'theme_mode' => 'light',
                'remove_background' => true,
            ])
            ->assertRedirect('/settings/general');

        Storage::disk('public')->assertMissing($bgPath);

        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('appearance.theme_color', 'indigo')
                ->where('appearance.theme_mode', 'light')
                ->where('appearance.background_url', null)
            );
    }
}
