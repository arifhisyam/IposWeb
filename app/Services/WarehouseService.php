<?php

namespace App\Services;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WarehouseService extends MasterCrudService
{
    protected function modelClass(): string
    {
        return Warehouse::class;
    }

    protected function label(): string
    {
        return 'Gudang';
    }

    protected function fields(): array
    {
        return ['name', 'address', 'phone', 'pic_name', 'is_default'];
    }

    protected function guardUpdate(Model $record, array $attributes): void
    {
        if ($record->getAttribute('is_default') && array_key_exists('is_default', $attributes) && ! $attributes['is_default']) {
            throw ValidationException::withMessages([
                'is_default' => 'Gudang utama tidak bisa dilepas. Jadikan gudang lain sebagai utama.',
            ]);
        }
    }

    protected function guardDeactivate(Model $record): void
    {
        if ($record->getAttribute('is_default')) {
            throw ValidationException::withMessages([
                'is_active' => 'Gudang utama tidak bisa dinonaktifkan. Jadikan gudang lain sebagai utama dulu.',
            ]);
        }
    }

    protected function guardDelete(Model $record): void
    {
        if ($record->getAttribute('is_default')) {
            throw ValidationException::withMessages([
                'delete' => 'Gudang utama tidak bisa dihapus. Jadikan gudang lain sebagai utama dulu.',
            ]);
        }
    }

    /**
     * Hanya boleh ada satu gudang utama: gudang lain dilepas bila yang ini dijadikan utama.
     */
    protected function afterSave(Model $record, User $actor): void
    {
        if (! $record->getAttribute('is_default')) {
            return;
        }

        Warehouse::query()
            ->where('id', '!=', $record->getKey())
            ->where('is_default', true)
            ->lockForUpdate()
            ->get()
            ->each(function (Warehouse $other) use ($actor): void {
                $old = $this->audit->snapshot($other);
                $other->update(['is_default' => false]);
                $this->audit->updated($other, $old, $actor);
            });
    }
}
