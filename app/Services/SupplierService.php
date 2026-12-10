<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierService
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
        $sorts = ['code', 'name', 'payable_balance', 'city', 'term_days'];
        $sort = in_array($f['sort'] ?? '', $sorts, true) ? $f['sort'] : 'code';
        $dir = ($f['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return Supplier::query()
            ->withSum(
                ['payables as payable_balance' => fn (Builder $q) => $q->whereIn('status', ['open', 'partial'])],
                'remaining_amount',
            )
            ->when($f['search'] ?? null, fn (Builder $q, $s) => $q->where(
                fn (Builder $w) => $w->where('code', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
            ))
            ->when($f['city'] ?? null, fn (Builder $q, $c) => $q->where('city', $c))
            ->when(! empty($f['active']), fn (Builder $q) => $q->where('is_active', true))
            ->when(! empty($f['has_debt']), fn (Builder $q) => $q->whereHas(
                'payables',
                fn (Builder $p) => $p->whereIn('status', ['open', 'partial'])->where('remaining_amount', '>', 0),
            ))
            ->orderBy($sort, $dir);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Supplier
    {
        $manual = filled($data['code'] ?? null);

        return $this->codes->withRetry(
            fn (): Supplier => DB::transaction(function () use ($data, $actor, $manual): Supplier {
                $data['code'] = $manual
                    ? strtoupper((string) $data['code'])
                    : $this->codes->next(Supplier::class);

                $supplier = Supplier::create($data);
                $supplier->refresh();
                $this->audit->created($supplier, $actor);

                return $supplier;
            }),
            $manual ? 1 : 3,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Supplier $supplier, array $data, ?User $actor = null): Supplier
    {
        return DB::transaction(function () use ($supplier, $data, $actor): Supplier {
            $locked = Supplier::query()->lockForUpdate()->findOrFail($supplier->id);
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
            $rows = Supplier::whereIn('id', $ids)->lockForUpdate()->get();
            foreach ($rows as $supplier) {
                if ($supplier->is_active) {
                    $supplier->update(['is_active' => false]);
                    $this->audit->activationChanged($supplier, true, $actor);
                }
            }

            return $rows->count();
        });
    }

    public function delete(Supplier $supplier, ?User $actor = null): void
    {
        DB::transaction(function () use ($supplier, $actor): void {
            $locked = Supplier::lockForUpdate()->findOrFail($supplier->id);

            if ($this->usage->isUsed($locked)) {
                throw ValidationException::withMessages([
                    'base' => "Supplier {$locked->name} sudah dipakai, hanya bisa dinonaktifkan.",
                ]);
            }

            $snapshot = $this->audit->snapshot($locked);
            $locked->delete();
            $this->audit->deleted($locked, $snapshot, $actor);
        });
    }
}
