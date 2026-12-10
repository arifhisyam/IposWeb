<?php

namespace App\Services;

use App\Models\CustomerGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerGroupService
{
    public function __construct(
        private readonly MasterCodeService $codes,
        private readonly MasterAuditService $audit,
        private readonly MasterUsageService $usage,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): CustomerGroup
    {
        $manual = filled($data['code'] ?? null);

        return $this->codes->withRetry(
            fn (): CustomerGroup => DB::transaction(function () use ($data, $actor, $manual): CustomerGroup {
                $data['code'] = $manual
                    ? strtoupper((string) $data['code'])
                    : $this->codes->next(CustomerGroup::class);

                $group = CustomerGroup::create($data);
                $group->refresh();
                $this->audit->created($group, $actor);

                return $group;
            }),
            $manual ? 1 : 3,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CustomerGroup $group, array $data, ?User $actor = null): CustomerGroup
    {
        if ($group->is_system && array_key_exists('is_active', $data) && ! $data['is_active']) {
            $this->fail('Grup Umum tidak bisa dinonaktifkan.');
        }

        return DB::transaction(function () use ($group, $data, $actor): CustomerGroup {
            $locked = CustomerGroup::query()->lockForUpdate()->findOrFail($group->id);
            $old = $this->audit->snapshot($locked);

            $locked->update($data);
            $locked->refresh();
            $this->audit->updated($locked, $old, $actor);

            return $locked;
        });
    }

    public function delete(CustomerGroup $group, ?User $actor = null): void
    {
        DB::transaction(function () use ($group, $actor): void {
            $locked = CustomerGroup::lockForUpdate()->findOrFail($group->id);

            if ($locked->is_system) {
                $this->fail('Grup Umum dilindungi dan tidak bisa dihapus.');
            }
            if ($this->usage->isUsed($locked)) {
                $this->fail("Grup {$locked->name} sudah dipakai pelanggan, hanya bisa dinonaktifkan.");
            }

            $snapshot = $this->audit->snapshot($locked);
            $locked->delete();
            $this->audit->deleted($locked, $snapshot, $actor);
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['base' => $message]);
    }
}
