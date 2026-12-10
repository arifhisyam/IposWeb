<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Dasar CRUD untuk master sederhana: tambah, ubah, aktif/nonaktif, hapus (hanya jika belum dipakai).
 * Kode dibuat otomatis bila kosong dan tidak bisa diubah setelah dibuat.
 */
abstract class MasterCrudService
{
    public function __construct(
        protected readonly MasterUsageService $usage,
        protected readonly MasterCodeService $codes,
        protected readonly MasterAuditService $audit,
    ) {}

    /**
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    abstract protected function label(): string;

    /**
     * Kolom yang boleh diisi dari form, selain code dan is_active.
     *
     * @return list<string>
     */
    abstract protected function fields(): array;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Model
    {
        $manualCode = $data['code'] ?? null;

        return $this->codes->withRetry(
            fn (): Model => DB::transaction(function () use ($data, $actor, $manualCode): Model {
                $class = $this->modelClass();

                $attributes = $this->prepare(Arr::only($data, $this->fields()));
                $attributes['code'] = $manualCode ?: $this->codes->next($class);
                $attributes['is_active'] = (bool) ($data['is_active'] ?? true);

                /** @var Model $record */
                $record = $class::query()->create($attributes);
                $record->refresh();

                $this->afterSave($record, $actor);
                $this->audit->created($record, $actor);

                return $record;
            }),
            $manualCode ? 1 : 3,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Model $record, array $data, User $actor): Model
    {
        return DB::transaction(function () use ($record, $data, $actor): Model {
            $locked = $this->lock($record);
            $old = $this->audit->snapshot($locked);

            $attributes = $this->prepare(Arr::only($data, $this->fields()));
            $this->guardUpdate($locked, $attributes);

            $locked->update($attributes);
            $locked->refresh();

            $this->afterSave($locked, $actor);
            $this->audit->updated($locked, $old, $actor);

            return $locked;
        });
    }

    public function setActive(Model $record, bool $isActive, User $actor): Model
    {
        return DB::transaction(function () use ($record, $isActive, $actor): Model {
            $locked = $this->lock($record);
            $wasActive = (bool) $locked->getAttribute('is_active');

            if ($wasActive === $isActive) {
                return $locked;
            }

            if (! $isActive) {
                $this->guardDeactivate($locked);
            }

            $locked->update(['is_active' => $isActive]);
            $this->audit->activationChanged($locked, $wasActive, $actor);

            return $locked;
        });
    }

    public function delete(Model $record, User $actor): void
    {
        DB::transaction(function () use ($record, $actor): void {
            $locked = $this->lock($record);

            $this->guardDelete($locked);
            $this->usage->assertDeletable($locked, $this->label());

            $snapshot = $this->audit->snapshot($locked);
            $locked->delete();
            $this->audit->deleted($locked, $snapshot, $actor);
        });
    }

    /**
     * Normalisasi nilai sebelum disimpan.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function prepare(array $attributes): array
    {
        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function guardUpdate(Model $record, array $attributes): void {}

    protected function guardDeactivate(Model $record): void {}

    protected function guardDelete(Model $record): void {}

    protected function afterSave(Model $record, User $actor): void {}

    private function lock(Model $record): Model
    {
        return $this->modelClass()::query()->lockForUpdate()->findOrFail($record->getKey());
    }
}
