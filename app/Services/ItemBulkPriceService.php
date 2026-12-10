<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemPrice;
use App\Models\User;
use App\Support\DecimalHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ubah harga jual massal dengan pratinjau.
 *
 * Yang diubah adalah semua baris item_prices aktif dari item yang cocok dengan filter
 * (opsional dibatasi satu level harga). Nilai operasi dihitung per satuan dasar, lalu dikali
 * faktor konversi untuk satuan lain, sama seperti harga turunan di PriceService.
 *
 * - percent_up / percent_down : harga x (1 +/- persen).
 * - amount_up / amount_down   : harga +/- (nominal x faktor satuan).
 * - set                       : harga = nominal x faktor satuan (menyamakan semua rentang qty dan level).
 *
 * Hasil dibulatkan setengah ke atas ke kelipatan 1/100/500/1000. Hasil di bawah 0 menjadi 0.
 * Pratinjau tidak menyimpan apa pun. Terapkan menghitung ulang di dalam transaksi setelah baris
 * harga dikunci dan menolak bila tanda tangan pratinjau tidak sama lagi.
 */
class ItemBulkPriceService
{
    public const OP_PERCENT_UP = 'percent_up';

    public const OP_PERCENT_DOWN = 'percent_down';

    public const OP_AMOUNT_UP = 'amount_up';

    public const OP_AMOUNT_DOWN = 'amount_down';

    public const OP_SET = 'set';

    public const OPERATIONS = [
        self::OP_PERCENT_UP,
        self::OP_PERCENT_DOWN,
        self::OP_AMOUNT_UP,
        self::OP_AMOUNT_DOWN,
        self::OP_SET,
    ];

    public const ROUNDINGS = [1, 100, 500, 1000];

    public const STATUSES = ['active', 'inactive', 'all'];

    public const MAX_ITEMS = 10000;

    public const PREVIEW_ITEMS = 100;

    private const MAX_PRICE = '9999999999999999.99';

    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     category_id: ?int, supplier_id: ?int, price_mode: ?string, status: string, level: ?int,
     *     operation: string, value: string, rounding: int
     * }
     */
    public function normalizeParams(array $input): array
    {
        $operation = (string) ($input['operation'] ?? '');

        if (! in_array($operation, self::OPERATIONS, true)) {
            $this->fail('operation', 'Operasi harga tidak valid.');
        }

        $rounding = ($input['rounding'] ?? '') === '' ? 1 : (int) $input['rounding'];

        if (! in_array($rounding, self::ROUNDINGS, true)) {
            $this->fail('rounding', 'Pembulatan harus 1, 100, 500, atau 1.000.');
        }

        $status = ($input['status'] ?? '') === '' ? 'active' : (string) $input['status'];

        if (! in_array($status, self::STATUSES, true)) {
            $this->fail('status', 'Status item tidak valid.');
        }

        $mode = ($input['price_mode'] ?? '') === '' ? null : (string) $input['price_mode'];

        if ($mode !== null && ! in_array($mode, Item::PRICE_MODES, true)) {
            $this->fail('price_mode', 'Mode harga tidak valid.');
        }

        $level = ($input['level'] ?? '') === '' ? null : (int) $input['level'];

        if ($level !== null && ($level < PriceService::LEVEL_MIN || $level > PriceService::LEVEL_MAX)) {
            $this->fail('level', 'Level harga harus 1 sampai 5.');
        }

        return [
            'category_id' => $this->positiveId($input['category_id'] ?? null, 'category_id'),
            'supplier_id' => $this->positiveId($input['supplier_id'] ?? null, 'supplier_id'),
            'price_mode' => $mode,
            'status' => $status,
            'level' => $level,
            'operation' => $operation,
            'value' => $this->value($operation, $input['value'] ?? null),
            'rounding' => $rounding,
        ];
    }

    /**
     * Hitung perubahan tanpa menyimpan.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     summary: array<string, int>,
     *     items: list<array<string, mixed>>,
     *     truncated: bool,
     *     signature: string
     * }
     */
    public function preview(array $input, int $limit = self::PREVIEW_ITEMS): array
    {
        $params = $this->normalizeParams($input);
        $plan = $this->plan($params, false);

        $items = array_map(
            fn (array $change): array => [
                'id' => $change['item']->id,
                'code' => $change['item']->code,
                'name' => $change['item']->name,
                'price_mode' => $change['item']->price_mode,
                'rows' => $change['rows'],
            ],
            array_slice($plan['changes'], 0, max(0, $limit)),
        );

        return [
            'summary' => $plan['summary'],
            'items' => $items,
            'truncated' => count($plan['changes']) > count($items),
            'signature' => $plan['signature'],
        ];
    }

    /**
     * Simpan perubahan. Tanda tangan berasal dari pratinjau yang dilihat pengguna.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, int>
     */
    public function apply(array $input, string $signature, ?User $actor = null): array
    {
        $params = $this->normalizeParams($input);

        return DB::transaction(function () use ($params, $signature, $actor): array {
            $plan = $this->plan($params, true);

            if (! hash_equals($plan['signature'], $signature)) {
                $this->fail('signature', 'Harga atau item berubah sejak pratinjau dibuat. Buat pratinjau ulang sebelum menerapkan.');
            }

            if ($plan['changes'] === []) {
                $this->fail('base', 'Tidak ada harga yang berubah.');
            }

            $label = $this->describe($params);
            $now = now();

            foreach ($plan['changes'] as $change) {
                /** @var Item $item */
                $item = $change['item'];

                foreach ($change['rows'] as $row) {
                    ItemPrice::query()->whereKey($row['id'])->update([
                        'sale_price' => $row['new'],
                        'updated_at' => $now,
                    ]);
                }

                $this->auditLog->record(
                    action: 'item.prices.bulk-update',
                    auditable: $item,
                    summary: "Ubah harga massal ({$label}) item {$item->code} ({$item->name})",
                    oldValues: ['prices' => $this->snapshot($change['rows'], 'old')],
                    newValues: ['prices' => $this->snapshot($change['rows'], 'new'), 'operation' => $label],
                    actor: $actor,
                );
            }

            $summary = $plan['summary'];

            $this->auditLog->record(
                action: 'item.prices.bulk-update.batch',
                auditable: Item::class,
                summary: "Ubah harga massal ({$label}): {$summary['items_changed']} item, {$summary['rows_changed']} baris harga",
                newValues: ['params' => $params, 'summary' => $summary],
                actor: $actor,
            );

            return $summary;
        });
    }

    /**
     * Teks pendek operasi, mis. "naik 5%" atau "set Rp12.000".
     *
     * @param  array<string, mixed>  $params
     */
    public function describe(array $params): string
    {
        $value = $this->trimZeros((string) $params['value']);
        $amount = 'Rp'.number_format((float) $params['value'], str_contains($value, ',') ? 2 : 0, ',', '.');

        return match ($params['operation']) {
            self::OP_PERCENT_UP => "naik {$value}%",
            self::OP_PERCENT_DOWN => "turun {$value}%",
            self::OP_AMOUNT_UP => "naik {$amount}",
            self::OP_AMOUNT_DOWN => "turun {$amount}",
            default => "set {$amount}",
        };
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{
     *     summary: array<string, int>,
     *     changes: list<array{item: Item, rows: list<array<string, mixed>>}>,
     *     signature: string
     * }
     */
    private function plan(array $params, bool $lock): array
    {
        $query = $this->itemQuery($params);
        $matched = (clone $query)->count();

        if ($matched > self::MAX_ITEMS) {
            $this->fail('base', 'Filter cocok dengan '.$matched.' item. Persempit filter, maksimal '.self::MAX_ITEMS.' item.');
        }

        $summary = [
            'items_matched' => $matched,
            'items_without_price' => 0,
            'items_changed' => 0,
            'rows_changed' => 0,
            'rows_unchanged' => 0,
            'rows_zeroed' => 0,
        ];
        $changes = [];
        $fingerprint = [];

        $query
            ->with([
                'itemUnits.unit:id,code',
                'prices' => fn ($q) => $q
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->when($lock, fn ($w) => $w->lockForUpdate()),
            ])
            ->chunkById(500, function (EloquentCollection $items) use ($params, &$summary, &$changes, &$fingerprint): void {
                foreach ($items as $item) {
                    $rows = $this->itemRows($item, $params, $summary);

                    // Null: tanpa baris harga yang cocok. Kosong: semua baris tidak berubah.
                    if ($rows === null || $rows === []) {
                        continue;
                    }

                    $summary['items_changed']++;
                    $changes[] = ['item' => $item, 'rows' => $rows];

                    foreach ($rows as $row) {
                        $fingerprint[] = $row['id'].':'.$row['old'].':'.$row['new'];
                    }
                }
            });

        $signature = hash('sha256', json_encode($params, JSON_THROW_ON_ERROR)."\n".implode("\n", $fingerprint));

        return ['summary' => $summary, 'changes' => $changes, 'signature' => $signature];
    }

    /**
     * Baris yang berubah untuk satu item. Null bila item tidak punya baris harga yang cocok.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, int>  $summary
     * @return list<array<string, mixed>>|null
     */
    private function itemRows(Item $item, array $params, array &$summary): ?array
    {
        $base = $item->itemUnits->first(fn ($unit): bool => (bool) $unit->is_base);
        $units = $item->itemUnits->keyBy('id');
        $eligible = 0;
        $rows = [];

        foreach ($item->prices as $price) {
            $level = (int) ($price->price_level ?? PriceService::LEVEL_MIN);

            if ($params['level'] !== null && $level !== $params['level']) {
                continue;
            }

            $eligible++;

            $unit = $price->item_unit_id === null ? $base : $units->get($price->item_unit_id);
            $factor = $unit === null ? '1.0000' : DecimalHelper::normalize($unit->conversion_factor, 4);
            $old = DecimalHelper::normalize((string) $price->sale_price, 2);
            [$new, $zeroed] = $this->newPrice($old, $params, $factor);

            if (bccomp($new, $old, 2) === 0) {
                $summary['rows_unchanged']++;

                continue;
            }

            $summary['rows_changed']++;

            if ($zeroed) {
                $summary['rows_zeroed']++;
            }

            $rows[] = [
                'id' => $price->id,
                'unit' => $unit?->unit?->code ?? '-',
                'level' => $price->price_level,
                'min_qty' => DecimalHelper::normalize((string) $price->min_qty, 4),
                'old' => $old,
                'new' => $new,
                'zeroed' => $zeroed,
            ];
        }

        if ($eligible === 0) {
            $summary['items_without_price']++;

            return null;
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{0: string, 1: bool} harga baru (2 desimal) dan penanda "dipaksa jadi 0"
     */
    private function newPrice(string $old, array $params, string $factor): array
    {
        $value = $params['value'];

        $exact = match ($params['operation']) {
            self::OP_PERCENT_UP => bcmul($old, bcadd('1', bcdiv($value, '100', 10), 10), 10),
            self::OP_PERCENT_DOWN => bcmul($old, bcsub('1', bcdiv($value, '100', 10), 10), 10),
            self::OP_AMOUNT_UP => bcadd($old, bcmul($value, $factor, 6), 6),
            self::OP_AMOUNT_DOWN => bcsub($old, bcmul($value, $factor, 6), 6),
            default => bcmul($value, $factor, 6),
        };

        $zeroed = false;

        if (bccomp($exact, '0', 6) < 0) {
            $exact = '0';
            $zeroed = true;
        }

        $step = (string) $params['rounding'];
        $steps = DecimalHelper::round(bcdiv($exact, $step, 10), 0);
        $new = bcadd(bcmul($steps, $step, 0), '0', 2);

        if (bccomp($new, self::MAX_PRICE, 2) > 0) {
            $this->fail('value', 'Hasil perhitungan melebihi batas harga yang bisa disimpan.');
        }

        // Hasil yang dibulatkan ke atas dari nilai negatif kecil tetap 0.
        return [$new, $zeroed && bccomp($new, '0', 2) === 0];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Builder<Item>
     */
    private function itemQuery(array $params): Builder
    {
        return Item::query()
            ->when($params['category_id'], fn (Builder $q, int $id) => $q->where('category_id', $id))
            ->when($params['supplier_id'], fn (Builder $q, int $id) => $q->where('default_supplier_id', $id))
            ->when($params['price_mode'], fn (Builder $q, string $mode) => $q->where('price_mode', $mode))
            ->when($params['status'] === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($params['status'] === 'inactive', fn (Builder $q) => $q->where('is_active', false));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<string>
     */
    private function snapshot(array $rows, string $side): array
    {
        $lines = array_map(fn (array $row): string => sprintf(
            '%s L%s min %s = %s',
            $row['unit'],
            $row['level'] ?? '-',
            $row['min_qty'],
            $row[$side],
        ), $rows);

        sort($lines);

        return $lines;
    }

    private function value(string $operation, mixed $raw): string
    {
        $text = str_replace(',', '.', trim((string) ($raw ?? '')));

        if ($text === '' || preg_match('/^\d{1,16}(\.\d{1,2})?$/', $text) !== 1) {
            $this->fail('value', 'Nilai harus angka 0 atau lebih, maksimal 2 desimal (koma = desimal).');
        }

        $value = bcadd($text, '0', 2);

        if ($operation !== self::OP_SET && bccomp($value, '0', 2) <= 0) {
            $this->fail('value', 'Nilai harus lebih dari 0.');
        }

        if ($operation === self::OP_PERCENT_DOWN && bccomp($value, '100', 2) > 0) {
            $this->fail('value', 'Persen turun paling besar 100.');
        }

        if ($operation === self::OP_PERCENT_UP && bccomp($value, '1000', 2) > 0) {
            $this->fail('value', 'Persen naik paling besar 1000.');
        }

        return $value;
    }

    private function positiveId(mixed $raw, string $key): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (! is_numeric($raw) || (int) $raw < 1) {
            $this->fail($key, 'Pilihan filter tidak valid.');
        }

        return (int) $raw;
    }

    private function trimZeros(string $value): string
    {
        if (! str_contains($value, '.')) {
            return $value;
        }

        $trimmed = rtrim(rtrim($value, '0'), '.');

        return str_replace('.', ',', $trimmed);
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
