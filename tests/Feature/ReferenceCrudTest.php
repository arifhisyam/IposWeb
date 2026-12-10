<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Category;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReferenceCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function listUrl(string $tab): string
    {
        return route('master-data.references', ['tab' => $tab]);
    }

    // ---------- Tambah ----------

    public function test_create_generates_code_and_logs_audit_for_each_type(): void
    {
        $cases = [
            ['units', ['name' => 'Meter'], 'SAT-001', 'unit'],
            ['categories', ['name' => 'Makanan'], 'JNS-001', 'category'],
            ['banks', ['name' => 'Bank Mandiri', 'type' => 'bank'], 'BNK-001', 'bank'],
            ['warehouses', ['name' => 'Gudang Cabang'], 'GD-001', 'warehouse'],
        ];

        foreach ($cases as [$type, $payload, $expectedCode, $auditKey]) {
            $this->post("/master-data/references/{$type}", $payload)
                ->assertRedirect($this->listUrl($type));

            $this->assertDatabaseHas($type, [
                'code' => $expectedCode,
                'name' => $payload['name'],
                'is_active' => true,
            ]);
            $this->assertDatabaseHas('audit_logs', ['action' => "{$auditKey}.create"]);
        }
    }

    public function test_manual_code_is_uppercased(): void
    {
        $this->post('/master-data/references/units', ['code' => 'dus', 'name' => 'Dus Besar'])
            ->assertRedirect($this->listUrl('units'));

        $this->assertDatabaseHas('units', ['code' => 'DUS', 'name' => 'Dus Besar']);
    }

    public function test_duplicate_code_is_rejected_for_each_type(): void
    {
        $cases = [
            ['units', 'PCS'],
            ['categories', 'UMUM'],
            ['banks', 'KAS'],
            ['warehouses', 'GD-UTAMA'],
        ];

        foreach ($cases as [$type, $existingCode]) {
            $before = DB::table($type)->count();

            // Huruf kecil juga harus ditolak karena kode dijadikan huruf besar.
            $this->post("/master-data/references/{$type}", [
                'code' => strtolower($existingCode),
                'name' => 'Dobel',
                'type' => 'bank',
            ])->assertSessionHasErrors('code');

            $this->assertSame($before, DB::table($type)->count(), "Data {$type} bertambah padahal kode dobel.");
        }
    }

    // ---------- Ubah ----------

    public function test_update_changes_fields_but_never_the_code(): void
    {
        $unit = Unit::where('code', 'PCS')->firstOrFail();

        $this->put("/master-data/references/units/{$unit->id}", ['name' => 'Pieces', 'code' => 'ZZZ'])
            ->assertRedirect($this->listUrl('units'));

        $unit->refresh();
        $this->assertSame('Pieces', $unit->name);
        $this->assertSame('PCS', $unit->code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'unit.update', 'auditable_id' => $unit->id]);
    }

    public function test_toggle_status_is_logged(): void
    {
        $unit = Unit::where('code', 'PCS')->firstOrFail();

        $this->patch("/master-data/references/units/{$unit->id}/toggle-status", ['is_active' => false])
            ->assertRedirect($this->listUrl('units'));
        $this->assertFalse($unit->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'unit.deactivate', 'auditable_id' => $unit->id]);

        $this->patch("/master-data/references/units/{$unit->id}/toggle-status", ['is_active' => true])
            ->assertRedirect($this->listUrl('units'));
        $this->assertTrue($unit->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'unit.activate', 'auditable_id' => $unit->id]);
    }

    // ---------- Hapus ----------

    public function test_unused_record_can_be_deleted(): void
    {
        $unit = Unit::create(['code' => 'TMP', 'name' => 'Sementara', 'is_active' => true]);

        $this->delete("/master-data/references/units/{$unit->id}")
            ->assertRedirect($this->listUrl('units'));

        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'unit.delete', 'auditable_id' => $unit->id]);
    }

    public function test_used_record_cannot_be_deleted(): void
    {
        $parent = Category::create(['code' => 'JNS-901', 'name' => 'Induk', 'is_active' => true]);
        Category::create(['code' => 'JNS-902', 'name' => 'Anak', 'parent_id' => $parent->id, 'is_active' => true]);

        $this->delete("/master-data/references/categories/{$parent->id}")
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('categories', ['id' => $parent->id]);

        $warehouse = Warehouse::create(['code' => 'GD-X', 'name' => 'Gudang X', 'is_default' => false, 'is_active' => true]);
        $this->admin->warehouses()->attach($warehouse->id);

        $this->delete("/master-data/references/warehouses/{$warehouse->id}")
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('warehouses', ['id' => $warehouse->id]);
    }

    // ---------- Gudang utama ----------

    public function test_only_one_default_warehouse_and_it_is_protected(): void
    {
        $main = Warehouse::where('code', 'GD-UTAMA')->firstOrFail();

        $this->post('/master-data/references/warehouses', ['name' => 'Gudang Baru', 'is_default' => true])
            ->assertRedirect($this->listUrl('warehouses'));

        $new = Warehouse::where('name', 'Gudang Baru')->firstOrFail();
        $this->assertTrue($new->is_default);
        $this->assertFalse($main->fresh()->is_default);
        $this->assertSame(1, Warehouse::where('is_default', true)->count());

        $this->patch("/master-data/references/warehouses/{$new->id}/toggle-status", ['is_active' => false])
            ->assertSessionHasErrors('is_active');
        $this->assertTrue($new->fresh()->is_active);

        $this->delete("/master-data/references/warehouses/{$new->id}")
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('warehouses', ['id' => $new->id]);

        $this->put("/master-data/references/warehouses/{$new->id}", ['name' => 'Gudang Baru', 'is_default' => false])
            ->assertSessionHasErrors('is_default');
        $this->assertTrue($new->fresh()->is_default);
    }

    // ---------- Bank ----------

    public function test_bank_fee_is_stored_as_decimal_and_validated(): void
    {
        $cash = Account::where('is_cash_bank', true)->where('is_header', false)->firstOrFail();
        $nonCash = Account::where('is_cash_bank', false)->where('is_header', false)->firstOrFail();

        $this->post('/master-data/references/banks', [
            'name' => 'EDC BCA',
            'type' => 'edc',
            'card_fee_percent' => '1.5',
            'account_id' => $cash->id,
        ])->assertRedirect($this->listUrl('banks'));

        $bank = Bank::where('name', 'EDC BCA')->firstOrFail();
        $this->assertSame('1.5000', $bank->card_fee_percent);
        $this->assertSame($cash->id, $bank->account_id);

        $this->post('/master-data/references/banks', ['name' => 'A', 'type' => 'edc', 'card_fee_percent' => '101'])
            ->assertSessionHasErrors('card_fee_percent');
        $this->post('/master-data/references/banks', ['name' => 'B', 'type' => 'edc', 'card_fee_percent' => '1.23456'])
            ->assertSessionHasErrors('card_fee_percent');
        $this->post('/master-data/references/banks', ['name' => 'C', 'type' => 'edc', 'account_id' => $nonCash->id])
            ->assertSessionHasErrors('account_id');
        $this->post('/master-data/references/banks', ['name' => 'D', 'type' => 'tunai'])
            ->assertSessionHasErrors('type');
    }

    // ---------- Hak akses ----------

    public function test_user_with_view_only_permission_cannot_change_references(): void
    {
        $role = Role::create([
            'code' => 'ref_viewer',
            'name' => 'Ref Viewer',
            'max_discount_percent' => '0.0000',
            'is_system' => false,
        ]);
        $role->permissions()->attach(Permission::where('code', 'master-data.references.view')->value('id'));

        $viewer = User::factory()->create();
        $viewer->roles()->attach($role->id);

        $unit = Unit::where('code', 'PCS')->firstOrFail();
        $this->actingAs($viewer);

        $this->post('/master-data/references/units', ['name' => 'Baru'])->assertForbidden();
        $this->put("/master-data/references/units/{$unit->id}", ['name' => 'Ubah'])->assertForbidden();
        $this->patch("/master-data/references/units/{$unit->id}/toggle-status", ['is_active' => false])->assertForbidden();
        $this->delete("/master-data/references/units/{$unit->id}")->assertForbidden();

        $this->assertDatabaseMissing('units', ['name' => 'Baru']);
        $this->assertSame('Pcs', $unit->fresh()->name);
        $this->assertTrue($unit->fresh()->is_active);
    }

    public function test_unknown_reference_type_returns_not_found(): void
    {
        $this->post('/master-data/references/gudang-lain', ['name' => 'X'])->assertNotFound();
    }
}
