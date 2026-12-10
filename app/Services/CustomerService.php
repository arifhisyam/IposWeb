<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerService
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
        $sorts = ['code', 'name', 'receivable_balance', 'point_balance', 'credit_limit'];
        $sort = in_array($f['sort'] ?? '', $sorts, true) ? $f['sort'] : 'code';
        $dir = ($f['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return Customer::query()
            ->with('group:id,name,price_level')
            ->withSum(
                ['receivables as receivable_balance' => fn (Builder $q) => $q->whereIn('status', ['open', 'partial'])],
                'remaining_amount',
            )
            ->when($f['search'] ?? null, fn (Builder $q, $s) => $q->where(
                fn (Builder $w) => $w->where('code', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
            ))
            ->when($f['group_id'] ?? null, fn (Builder $q, $g) => $q->where('customer_group_id', $g))
            ->when(! empty($f['active']), fn (Builder $q) => $q->where('is_active', true))
            ->when(! empty($f['has_receivable']), fn (Builder $q) => $q->whereHas(
                'receivables',
                fn (Builder $r) => $r->whereIn('status', ['open', 'partial'])->where('remaining_amount', '>', 0),
            ))
            ->orderBy($sort, $dir);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Customer
    {
        $this->assertGroupActive((int) $data['customer_group_id']);

        $manual = filled($data['code'] ?? null);

        return $this->codes->withRetry(
            fn (): Customer => DB::transaction(function () use ($data, $actor, $manual): Customer {
                $data['code'] = $manual
                    ? strtoupper((string) $data['code'])
                    : $this->codes->next(Customer::class);

                $customer = Customer::create($data);
                $customer->refresh();
                $this->audit->created($customer, $actor);

                return $customer;
            }),
            $manual ? 1 : 3,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Customer $customer, array $data, ?User $actor = null): Customer
    {
        if ($customer->is_general) {
            $this->fail('Pelanggan Umum dilindungi dan tidak bisa diubah.');
        }
        if ((int) $data['customer_group_id'] !== $customer->customer_group_id) {
            $this->assertGroupActive((int) $data['customer_group_id']);
        }

        return DB::transaction(function () use ($customer, $data, $actor): Customer {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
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
            $rows = Customer::whereIn('id', $ids)->lockForUpdate()->get();

            if ($rows->contains('is_general', true)) {
                $this->fail('Pelanggan Umum tidak bisa dinonaktifkan.');
            }
            foreach ($rows as $customer) {
                if ($customer->is_active) {
                    $customer->update(['is_active' => false]);
                    $this->audit->activationChanged($customer, true, $actor);
                }
            }

            return $rows->count();
        });
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function bulkChangeGroup(array $ids, int $groupId, ?User $actor = null): int
    {
        $this->assertGroupActive($groupId);

        return DB::transaction(function () use ($ids, $groupId, $actor): int {
            $rows = Customer::whereIn('id', $ids)->lockForUpdate()->get();

            if ($rows->contains('is_general', true)) {
                $this->fail('Grup pelanggan Umum tidak bisa diubah.');
            }
            foreach ($rows as $customer) {
                if ((int) $customer->customer_group_id !== $groupId) {
                    $old = $this->audit->snapshot($customer);
                    $customer->update(['customer_group_id' => $groupId]);
                    $customer->refresh();
                    $this->audit->updated($customer, $old, $actor);
                }
            }

            return $rows->count();
        });
    }

    public function delete(Customer $customer, ?User $actor = null): void
    {
        DB::transaction(function () use ($customer, $actor): void {
            $locked = Customer::lockForUpdate()->findOrFail($customer->id);

            if ($locked->is_general) {
                $this->fail('Pelanggan Umum dilindungi dan tidak bisa dihapus.');
            }
            if (bccomp((string) $locked->point_balance, '0', 2) !== 0 || $this->usage->isUsed($locked)) {
                $this->fail("Pelanggan {$locked->name} sudah dipakai, hanya bisa dinonaktifkan.");
            }

            $snapshot = $this->audit->snapshot($locked);
            $locked->delete();
            $this->audit->deleted($locked, $snapshot, $actor);
        });
    }

    private function assertGroupActive(int $groupId): void
    {
        $group = CustomerGroup::find($groupId);
        if (! $group || ! $group->is_active) {
            $this->fail('Grup pelanggan tidak aktif atau tidak ditemukan.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['base' => $message]);
    }
}
