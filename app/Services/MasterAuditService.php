<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Item;
use App\Models\Salesman;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use InvalidArgumentException;

/**
 * Pembungkus AuditLogService supaya log tambah, ubah, aktif/nonaktif, dan hapus master seragam.
 */
class MasterAuditService
{
    /**
     * @var array<class-string<Model>, array{0: string, 1: string}> [kunci aksi, label Indonesia]
     */
    public const TYPES = [
        Unit::class => ['unit', 'satuan'],
        Category::class => ['category', 'jenis'],
        Bank::class => ['bank', 'bank'],
        Warehouse::class => ['warehouse', 'gudang'],
        Supplier::class => ['supplier', 'supplier'],
        CustomerGroup::class => ['customer_group', 'grup pelanggan'],
        Customer::class => ['customer', 'pelanggan'],
        Salesman::class => ['salesman', 'sales'],
        Item::class => ['item', 'item'],
    ];

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Foto atribut sebelum diubah. Ambil sebelum update, lalu berikan ke updated().
     *
     * @return array<string, mixed>
     */
    public function snapshot(Model $record): array
    {
        return Arr::except($record->attributesToArray(), ['created_at', 'updated_at']);
    }

    public function created(Model $record, ?User $actor = null): AuditLog
    {
        [$key, $label] = $this->type($record);

        return $this->auditLogService->record(
            action: "{$key}.create",
            auditable: $record,
            summary: "Menambahkan {$label} {$this->name($record)}",
            oldValues: null,
            newValues: $this->snapshot($record),
            actor: $actor,
        );
    }

    /**
     * Mengembalikan null (dan tidak mencatat apa pun) bila tidak ada yang berubah.
     *
     * @param  array<string, mixed>  $oldSnapshot
     */
    public function updated(Model $record, array $oldSnapshot, ?User $actor = null): ?AuditLog
    {
        [$key, $label] = $this->type($record);
        $new = $this->snapshot($record);

        if ($oldSnapshot == $new) {
            return null;
        }

        return $this->auditLogService->record(
            action: "{$key}.update",
            auditable: $record,
            summary: "Mengubah {$label} {$this->name($record)}",
            oldValues: $oldSnapshot,
            newValues: $new,
            actor: $actor,
        );
    }

    public function activationChanged(Model $record, bool $wasActive, ?User $actor = null): AuditLog
    {
        [$key, $label] = $this->type($record);
        $isActive = (bool) $record->getAttribute('is_active');

        return $this->auditLogService->record(
            action: $isActive ? "{$key}.activate" : "{$key}.deactivate",
            auditable: $record,
            summary: ($isActive ? 'Mengaktifkan' : 'Menonaktifkan')." {$label} {$this->name($record)}",
            oldValues: ['is_active' => $wasActive],
            newValues: ['is_active' => $isActive],
            actor: $actor,
        );
    }

    /**
     * Catat penghapusan. Panggil setelah record dihapus, dengan snapshot yang diambil sebelum dihapus.
     *
     * @param  array<string, mixed>  $oldSnapshot
     */
    public function deleted(Model $record, array $oldSnapshot, ?User $actor = null): AuditLog
    {
        [$key, $label] = $this->type($record);

        return $this->auditLogService->record(
            action: "{$key}.delete",
            auditable: $record,
            summary: "Menghapus {$label} {$this->name($record)}",
            oldValues: $oldSnapshot,
            newValues: null,
            actor: $actor,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function type(Model $record): array
    {
        return self::TYPES[$record::class]
            ?? throw new InvalidArgumentException('Model '.$record::class.' tidak terdaftar sebagai master data.');
    }

    private function name(Model $record): string
    {
        return $record->getAttribute('code').' ('.$record->getAttribute('name').')';
    }
}
