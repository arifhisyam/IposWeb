<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\NumberFormat;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentNumberService;
use Database\Seeders\NumberFormatSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NumberFormatSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            SuperAdminSeeder::class,
            RolePermissionSeeder::class,
            NumberFormatSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'admin')->firstOrFail();
    }

    public function test_number_formats_page_requires_permission_and_displays_preview(): void
    {
        $cashierRole = Role::query()->where('code', 'cashier')->firstOrFail();
        $cashier = User::factory()->create(['username' => 'kasir02']);
        $cashier->roles()->attach($cashierRole->id);

        $this->actingAs($cashier)
            ->get('/settings/number-formats')
            ->assertForbidden();

        $format = NumberFormat::query()->where('doc_type', 'pos_sale')->firstOrFail();

        $this->actingAs($cashier)
            ->put("/settings/number-formats/{$format->id}", [
                'name' => 'Kasir',
                'prefix' => 'POS',
                'pattern' => '{PREFIX}/{YYYY}/{SEQ}',
                'seq_padding' => 4,
                'reset_period' => 'yearly',
                'is_active' => true,
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get('/settings/number-formats')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/number-formats/index')
                ->has('formats', 22)
                ->has('sampleDate.display')
            );
    }

    public function test_admin_can_customize_number_format_and_see_updated_preview_and_generated_number(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta'));

        $format = NumberFormat::query()->where('doc_type', 'sale')->firstOrFail();

        $this->actingAs($this->admin)
            ->put("/settings/number-formats/{$format->id}", [
                'name' => 'Penjualan Toko',
                'prefix' => 'jual',
                'pattern' => '{PREFIX}-{YYYY}{MM}{DD}-{SEQ}',
                'seq_padding' => 5,
                'reset_period' => 'daily',
                'is_active' => true,
            ])
            ->assertRedirect('/settings/number-formats');

        $format->refresh();
        $this->assertSame('JUAL', $format->prefix);
        $this->assertSame('{PREFIX}-{YYYY}{MM}{DD}-{SEQ}', $format->pattern);
        $this->assertSame(5, $format->seq_padding);
        $this->assertSame('daily', $format->reset_period);

        $expectedPreview = 'JUAL-20261209-00001';

        $this->actingAs($this->admin)
            ->get('/settings/number-formats')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/number-formats/index')
                ->where('formats', function ($formats) use ($format, $expectedPreview): bool {
                    $item = collect($formats)->firstWhere('id', $format->id);

                    return $item !== null
                        && $item['prefix'] === 'JUAL'
                        && $item['preview'] === $expectedPreview
                        && $item['reset_period'] === 'daily';
                })
            );

        $generated = app(DocumentNumberService::class)->generate('sale');
        $this->assertSame($expectedPreview, $generated);

        $this->assertDatabaseHas(AuditLog::class, [
            'action' => 'settings.number-format.updated',
            'user_id' => $this->admin->id,
        ]);

        Carbon::setTestNow();
    }

    public function test_invalid_pattern_without_sequence_or_unknown_token_is_rejected(): void
    {
        $format = NumberFormat::query()->where('doc_type', 'sale')->firstOrFail();

        $this->actingAs($this->admin)
            ->put("/settings/number-formats/{$format->id}", [
                'name' => 'Penjualan',
                'prefix' => 'PJ',
                'pattern' => '{PREFIX}/{YYYY}{MM}',
                'seq_padding' => 4,
                'reset_period' => 'monthly',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('pattern');

        $this->actingAs($this->admin)
            ->put("/settings/number-formats/{$format->id}", [
                'name' => 'Penjualan',
                'prefix' => 'PJ',
                'pattern' => '{PREFIX}/{FOO}/{SEQ}',
                'seq_padding' => 4,
                'reset_period' => 'monthly',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('pattern');
    }
}
