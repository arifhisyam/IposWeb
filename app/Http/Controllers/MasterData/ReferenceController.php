<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreReferenceRequest;
use App\Http\Requests\MasterData\ToggleReferenceStatusRequest;
use App\Http\Requests\MasterData\UpdateReferenceRequest;
use App\Models\Account;
use App\Models\User;
use App\Support\ReferenceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReferenceController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = ReferenceType::tryFrom((string) $request->query('tab', '')) ?? ReferenceType::Units;

        $search = trim((string) $request->query('search', ''));

        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        $allowedSorts = ['code', 'name', 'is_active'];
        if ($tab === ReferenceType::Banks) {
            $allowedSorts[] = 'type';
        }

        $sort = (string) $request->query('sort', 'code');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'code';
        }

        $direction = strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = $tab->modelClass()::query();

        if ($tab === ReferenceType::Banks) {
            $query->with('account:id,code,name');
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $paginator = $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = $paginator->getCollection()
            ->map(fn (Model $row): array => $this->serialize($tab, $row))
            ->values()
            ->all();

        $accounts = $tab === ReferenceType::Banks
            ? Account::query()
                ->where('is_cash_bank', true)
                ->where('is_header', false)
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name'])
                ->map(fn (Account $account): array => [
                    'id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('master-data/references/index', [
            'tab' => $tab->value,
            'rows' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'accounts' => $accounts,
        ]);
    }

    public function store(StoreReferenceRequest $request, ReferenceType $type): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $record = $type->service()->create($request->validated(), $actor);

        return $this->backTo($type, "{$type->label()} {$record->code} berhasil ditambahkan.");
    }

    public function update(UpdateReferenceRequest $request, ReferenceType $type, int $id): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $record = $type->modelClass()::query()->findOrFail($id);
        $updated = $type->service()->update($record, $request->validated(), $actor);

        return $this->backTo($type, "{$type->label()} {$updated->code} berhasil diperbarui.");
    }

    public function toggleStatus(ToggleReferenceStatusRequest $request, ReferenceType $type, int $id): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $record = $type->modelClass()::query()->findOrFail($id);
        $updated = $type->service()->setActive($record, (bool) $request->validated('is_active'), $actor);

        $verb = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return $this->backTo($type, "{$type->label()} {$updated->code} berhasil {$verb}.");
    }

    public function destroy(Request $request, ReferenceType $type, int $id): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $record = $type->modelClass()::query()->findOrFail($id);
        $code = $record->code;

        $type->service()->delete($record, $actor);

        return $this->backTo($type, "{$type->label()} {$code} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(ReferenceType $tab, Model $row): array
    {
        $base = [
            'id' => $row->getKey(),
            'code' => $row->getAttribute('code'),
            'name' => $row->getAttribute('name'),
            'is_active' => (bool) $row->getAttribute('is_active'),
        ];

        return match ($tab) {
            ReferenceType::Units, ReferenceType::Categories => $base + [
                'description' => $row->getAttribute('description'),
            ],
            ReferenceType::Banks => $base + [
                'type' => $row->getAttribute('type'),
                'account_number' => $row->getAttribute('account_number'),
                'account_holder' => $row->getAttribute('account_holder'),
                'account_id' => $row->getAttribute('account_id'),
                'account_label' => $row->getRelation('account') !== null
                    ? $row->getRelation('account')->code.' - '.$row->getRelation('account')->name
                    : null,
                'card_fee_percent' => (string) $row->getAttribute('card_fee_percent'),
            ],
            ReferenceType::Warehouses => $base + [
                'address' => $row->getAttribute('address'),
                'phone' => $row->getAttribute('phone'),
                'pic_name' => $row->getAttribute('pic_name'),
                'is_default' => (bool) $row->getAttribute('is_default'),
            ],
        };
    }

    private function backTo(ReferenceType $type, string $message): RedirectResponse
    {
        return redirect()
            ->route('master-data.references', ['tab' => $type->value])
            ->with('success', $message);
    }
}
