<?php

namespace App\Services;

use App\Models\Salesman;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesmanService
{
    public function __construct(
        private readonly MasterCodeService $codes,
        private readonly MasterAuditService $audit,
        private readonly MasterUsageService $usage,
    ) {}

    /**
     * @param  array<string, mixed>  $f
     */
    public function query(array $f): Builder
    {
        return Salesman::query()
            ->when($f['search'] ?? null, fn (Builder $q, $s) => $q->where(
                fn (Builder $w) => $w->where('code', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
            ))
            ->when(! empty($f['active']), fn (Builder $q) => $q->where('is_active', true))
            ->orderBy('code');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Salesman
    {
        $manual = filled($data['code'] ?? null);
        $data['commission_amount'] ??= 0;

        return $this->codes->withRetry(
            fn (): Salesman => DB::transaction(function () use ($data, $actor, $manual): Salesman {
                $data['code'] = $manual
                    ? strtoupper((string) $data['code'])
                    : $this->codes->next(Salesman::class);

                $sales = Salesman::create($data);
                $sales->refresh();
                $this->audit->created($sales, $actor);

                return $sales;
            }),
            $manual ? 1 : 3,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Salesman $sales, array $data, ?User $actor = null): Salesman
    {
        $data['commission_amount'] ??= 0;

        return DB::transaction(function () use ($sales, $data, $actor): Salesman {
            $locked = Salesman::query()->lockForUpdate()->findOrFail($sales->id);
            $old = $this->audit->snapshot($locked);

            $locked->update($data);
            $locked->refresh();
            $this->audit->updated($locked, $old, $actor);

            return $locked;
        });
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function bulkDeactivate(array $ids, ?User $actor = null): int
    {
        return DB::transaction(function () use ($ids, $actor): int {
            $rows = Salesman::whereIn('id', $ids)->lockForUpdate()->get();
            foreach ($rows as $sales) {
                if ($sales->is_active) {
                    $sales->update(['is_active' => false]);
                    $this->audit->activationChanged($sales, true, $actor);
                }
            }

            return $rows->count();
        });
    }

    public function delete(Salesman $sales, ?User $actor = null): void
    {
        DB::transaction(function () use ($sales, $actor): void {
            $locked = Salesman::lockForUpdate()->findOrFail($sales->id);

            if ($this->usage->isUsed($locked)) {
                throw ValidationException::withMessages([
                    'base' => "Sales {$locked->name} sudah dipakai, hanya bisa dinonaktifkan.",
                ]);
            }

            $snapshot = $this->audit->snapshot($locked);
            $locked->delete();
            $this->audit->deleted($locked, $snapshot, $actor);
        });
    }
}
