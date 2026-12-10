<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\MasterAuditService;
use App\Services\MasterCodeService;
use App\Services\MasterUsageService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

class MasterFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    // ---------- Data terpakai ----------

    public function test_usage_references_match_every_foreign_key_to_master_tables(): void
    {
        $masterTables = [];
        foreach (array_keys(MasterUsageService::REFERENCES) as $class) {
            $masterTables[$class] = (new $class)->getTable();
        }

        $actual = [];
        foreach (Schema::getTables() as $table) {
            $tableName = Str::afterLast($table['name'], '.');

            foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
                $foreignTable = Str::afterLast($foreignKey['foreign_table'], '.');

                if (! in_array($foreignTable, $masterTables, true)) {
                    continue;
                }

                foreach ($foreignKey['columns'] as $column) {
                    $actual[$foreignTable][] = "{$tableName}.{$column}";
                }
            }
        }

        foreach (MasterUsageService::REFERENCES as $class => $references) {
            $expected = array_map(fn (array $ref): string => "{$ref[0]}.{$ref[1]}", $references);
            $found = $actual[$masterTables[$class]] ?? [];

            sort($expected);
            sort($found);

            $this->assertSame($found, $expected, "Daftar referensi {$class} tidak sama dengan foreign key di skema.");
        }
    }

    public function test_unused_record_is_not_used_and_can_be_deleted(): void
    {
        $supplier = Supplier::where('code', 'SUP-001')->firstOrFail();
        $service = app(MasterUsageService::class);

        $this->assertFalse($service->isUsed($supplier));
        $service->assertDeletable($supplier, 'Supplier');
        $this->addToAssertionCount(1);
    }

    public function test_used_customer_group_is_rejected_for_delete(): void
    {
        $group = CustomerGroup::where('code', 'MEMBER')->firstOrFail();
        $service = app(MasterUsageService::class);

        $this->assertTrue($service->isUsed($group));

        try {
            $service->assertDeletable($group, 'Grup pelanggan');
            $this->fail('Seharusnya ditolak karena grup dipakai pelanggan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('delete', $e->errors());
            $this->assertStringContainsString('Nonaktifkan saja', $e->errors()['delete'][0]);
        }
    }

    public function test_warehouse_assigned_to_a_user_is_used(): void
    {
        $warehouse = Warehouse::where('code', 'GD-UTAMA')->firstOrFail();

        $this->assertTrue(app(MasterUsageService::class)->isUsed($warehouse));
    }

    public function test_parent_category_with_child_is_used(): void
    {
        $parent = Category::create(['code' => 'JNS-901', 'name' => 'Induk', 'is_active' => true]);
        $service = app(MasterUsageService::class);

        $this->assertFalse($service->isUsed($parent));

        Category::create(['code' => 'JNS-902', 'name' => 'Anak', 'parent_id' => $parent->id, 'is_active' => true]);

        $this->assertTrue($service->isUsed($parent));
    }

    public function test_usage_service_rejects_unregistered_model(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(MasterUsageService::class)->isUsed(User::where('username', 'admin')->firstOrFail());
    }

    // ---------- Kode otomatis ----------

    public function test_next_code_continues_after_highest_matching_code(): void
    {
        $service = app(MasterCodeService::class);

        $this->assertSame('SUP-002', $service->next(Supplier::class));
        $this->assertSame('PLG-0001', $service->next(Customer::class));
        $this->assertSame('SAT-001', $service->next(Unit::class));

        Customer::create(['code' => 'PLG-0009', 'name' => 'Tes', 'is_active' => true]);

        $this->assertSame('PLG-0010', $service->next(Customer::class));
    }

    public function test_next_code_rejects_model_without_format(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(MasterCodeService::class)->next(User::class);
    }

    public function test_with_retry_recovers_from_duplicate_code(): void
    {
        $service = app(MasterCodeService::class);
        $attempt = 0;

        $supplier = $service->withRetry(function () use ($service, &$attempt): Supplier {
            $attempt++;

            // Percobaan pertama sengaja bentrok dengan SUP-001 yang sudah ada.
            $code = $attempt === 1 ? 'SUP-001' : $service->next(Supplier::class);

            return Supplier::create(['code' => $code, 'name' => 'Supplier Baru', 'is_active' => true]);
        });

        $this->assertSame(2, $attempt);
        $this->assertSame('SUP-002', $supplier->code);
        $this->assertSame(1, Supplier::where('name', 'Supplier Baru')->count());
    }

    public function test_with_retry_gives_up_after_max_attempts(): void
    {
        $this->expectException(UniqueConstraintViolationException::class);

        app(MasterCodeService::class)->withRetry(
            fn () => Supplier::create(['code' => 'SUP-001', 'name' => 'Dobel', 'is_active' => true]),
            attempts: 2,
        );
    }

    // ---------- Audit ----------

    public function test_audit_records_create_update_activation_and_delete(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $audit = app(MasterAuditService::class);

        $supplier = Supplier::create(['code' => 'SUP-050', 'name' => 'PT Uji', 'term_days' => 7, 'is_active' => true]);
        $audit->created($supplier, $admin);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'supplier.create',
            'auditable_type' => Supplier::class,
            'auditable_id' => $supplier->id,
            'user_id' => $admin->id,
        ]);

        // Tanpa perubahan: tidak ada log.
        $old = $audit->snapshot($supplier);
        $this->assertNull($audit->updated($supplier, $old, $admin));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'supplier.update']);

        // Ada perubahan: tercatat dengan nilai lama dan baru.
        $supplier->update(['term_days' => 30]);
        $log = $audit->updated($supplier, $old, $admin);
        $this->assertSame('supplier.update', $log->action);
        $this->assertSame(7, $log->old_values['term_days']);
        $this->assertSame(30, $log->new_values['term_days']);

        $supplier->update(['is_active' => false]);
        $audit->activationChanged($supplier, true, $admin);
        $this->assertDatabaseHas('audit_logs', ['action' => 'supplier.deactivate', 'auditable_id' => $supplier->id]);

        $snapshot = $audit->snapshot($supplier);
        $supplier->delete();
        $audit->deleted($supplier, $snapshot, $admin);
        $this->assertDatabaseHas('audit_logs', ['action' => 'supplier.delete', 'auditable_id' => $supplier->id]);
    }

    public function test_audit_rejects_unregistered_model(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(MasterAuditService::class)->created(User::where('username', 'admin')->firstOrFail());
    }
}