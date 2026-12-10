<?php

namespace App\Services;

use App\Models\Item;
use App\Models\SerialHistory;
use App\Models\SerialNumber;
use App\Models\User;
use App\Support\DecimalHelper;
use App\Support\SerialInputParser;
use App\Support\SerialSource;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Nomor serial: unik per item, berstatus (tersedia, terjual, diretur, dst.), punya gudang dan riwayat.
 *
 * Service ini hanya mengurus tabel serial_numbers dan serial_histories. Stok dan jurnal tetap
 * lewat StockService dan JournalService, yang nanti memanggil service ini di transaksi yang sama.
 * Semua fungsi yang mengubah data memakai DB::transaction dan lockForUpdate, dan bersifat
 * semua-atau-tidak-sama-sekali: satu serial bermasalah membatalkan seluruh daftar.
 *
 * Alur status:
 *  - receive: serial baru -> tersedia
 *  - issue: tersedia -> terjual / diretur ke supplier / keluar (penyesuaian) / dirakit
 *  - restore: status keluar -> tersedia lagi (retur jual, pembatalan, bongkar rakitan)
 *  - transfer: tersedia, pindah gudang
 */
class SerialService
{
    public const RECEIVE_EVENTS = ['in', 'opname'];

    /**
     * Status tujuan => event riwayat yang boleh dipakai.
     */
    public const ISSUE_EVENTS = [
        SerialNumber::STATUS_SOLD => ['sale'],
        SerialNumber::STATUS_RETURNED_TO_SUPPLIER => ['purchase_return'],
        SerialNumber::STATUS_ADJUSTED_OUT => ['out', 'opname', 'void'],
        SerialNumber::STATUS_ASSEMBLED_OUT => ['assembly', 'void'],
    ];

    public const RESTORE_EVENTS = ['sale_return', 'void', 'assembly', 'in'];

    private const CHUNK = 500;

    private const SHOWN = 5;

    /**
     * Pintu masuk untuk layar transaksi: urai input, pastikan item memakai serial,
     * dan pastikan jumlah serial sama dengan qty dalam satuan dasar.
     *
     * @param  string|list<string>  $input
     * @return list<string>
     */
    public function prepare(Item $item, string|array $input, string|int $baseQty, string $field = 'serials'): array
    {
        $this->assertUsesSerial($item, $field);

        $serials = SerialInputParser::parse($input, $field);
        $this->assertQtyMatches($serials, $baseQty, $field);

        return $serials;
    }

    /**
     * Jumlah serial harus sama dengan qty satuan dasar, dan qty harus bilangan bulat.
     *
     * @param  list<string>  $serials
     */
    public function assertQtyMatches(array $serials, string|int $baseQty, string $field = 'serials'): void
    {
        $qty = DecimalHelper::normalize($baseQty);

        if (DecimalHelper::compare($qty, '0') <= 0) {
            $this->fail($field, 'Qty item bernomor serial harus lebih dari 0.');
        }

        if (! str_ends_with($qty, '.0000')) {
            $this->fail($field, 'Qty item bernomor serial harus bilangan bulat dalam satuan dasar.');
        }

        $expected = (int) $qty;

        if (count($serials) !== $expected) {
            $this->fail($field, 'Jumlah nomor serial ('.count($serials).") harus sama dengan qty dalam satuan dasar ({$expected}).");
        }
    }

    /**
     * Pastikan semua serial ada, berstatus tersedia, dan berada di gudang tersebut (tanpa mengunci baris).
     *
     * @param  list<string>  $serials
     */
    public function assertAvailable(Item $item, int $warehouseId, array $serials, string $field = 'serials'): void
    {
        $this->availableRows($item, $warehouseId, $this->clean($serials, $field), $field, false);
    }

    /**
     * Daftarkan serial baru sebagai tersedia di sebuah gudang. Serial yang sudah pernah terdaftar
     * untuk item yang sama ditolak, apa pun statusnya. Serial yang keluar dikembalikan lewat restore().
     *
     * @param  list<string>  $serials
     */
    public function receive(
        Item $item,
        int $warehouseId,
        array $serials,
        string|int $unitCost,
        SerialSource $source,
        ?User $actor = null,
        ?CarbonInterface $at = null,
        string $event = 'in',
        string $field = 'serials',
    ): void {
        $this->assertUsesSerial($item, $field);
        $this->assertEvent($event, self::RECEIVE_EVENTS);

        $serials = $this->clean($serials, $field);
        $cost = DecimalHelper::normalize($unitCost);
        $at ??= now();

        DB::transaction(function () use ($item, $warehouseId, $serials, $cost, $source, $actor, $at, $event, $field): void {
            $taken = SerialNumber::query()
                ->where('item_id', $item->id)
                ->whereIn('serial_number', $serials)
                ->lockForUpdate()
                ->pluck('serial_number')
                ->all();

            if ($taken !== []) {
                $this->fail($field, "Nomor serial sudah terdaftar untuk item {$item->code}: ".$this->summarize($taken).'.');
            }

            try {
                foreach (array_chunk($serials, self::CHUNK) as $chunk) {
                    SerialNumber::query()->insert(array_map(fn (string $serial): array => [
                        'item_id' => $item->id,
                        'serial_number' => $serial,
                        'warehouse_id' => $warehouseId,
                        'status' => SerialNumber::STATUS_IN_STOCK,
                        'unit_cost' => $cost,
                        'received_at' => $at,
                        'sold_at' => null,
                        'notes' => null,
                        'created_at' => $at,
                        'updated_at' => $at,
                    ], $chunk));
                }
            } catch (UniqueConstraintViolationException) {
                $this->fail($field, "Ada nomor serial item {$item->code} yang baru saja didaftarkan transaksi lain. Coba lagi.");
            }

            $this->writeHistory($this->idsOf($item, $serials), $event, $warehouseId, $source, $actor, $at);
        });
    }

    /**
     * Keluarkan serial yang tersedia di gudang tersebut ke status tujuan.
     *
     * @param  list<string>  $serials
     */
    public function issue(
        Item $item,
        int $warehouseId,
        array $serials,
        string $status,
        string $event,
        SerialSource $source,
        ?User $actor = null,
        ?CarbonInterface $at = null,
        string $field = 'serials',
    ): void {
        $this->assertUsesSerial($item, $field);

        if (! isset(self::ISSUE_EVENTS[$status]) || ! in_array($event, self::ISSUE_EVENTS[$status], true)) {
            throw new InvalidArgumentException("Event {$event} tidak cocok dengan status tujuan {$status}.");
        }

        $serials = $this->clean($serials, $field);
        $at ??= now();

        DB::transaction(function () use ($item, $warehouseId, $serials, $status, $event, $source, $actor, $at, $field): void {
            $rows = $this->availableRows($item, $warehouseId, $serials, $field, true);

            $values = ['status' => $status];

            if ($status === SerialNumber::STATUS_SOLD) {
                $values['sold_at'] = $at;
            }

            $this->updateRows($rows, $values);
            $this->writeHistory($rows->pluck('id')->all(), $event, $warehouseId, $source, $actor, $at);
        });
    }

    /**
     * Kembalikan serial yang sedang keluar menjadi tersedia di sebuah gudang.
     * $from membatasi status asal yang boleh (mis. [terjual] untuk retur jual).
     *
     * @param  list<string>  $serials
     * @param  list<string>  $from
     */
    public function restore(
        Item $item,
        int $warehouseId,
        array $serials,
        array $from,
        string $event,
        SerialSource $source,
        ?User $actor = null,
        ?CarbonInterface $at = null,
        string $field = 'serials',
    ): void {
        $this->assertUsesSerial($item, $field);
        $this->assertEvent($event, self::RESTORE_EVENTS);

        if ($from === []) {
            throw new InvalidArgumentException('Status asal wajib diisi.');
        }

        foreach ($from as $status) {
            if ($status === SerialNumber::STATUS_IN_STOCK || ! in_array($status, SerialNumber::STATUSES, true)) {
                throw new InvalidArgumentException("Status asal {$status} tidak valid untuk pengembalian.");
            }
        }

        $serials = $this->clean($serials, $field);
        $at ??= now();

        DB::transaction(function () use ($item, $warehouseId, $serials, $from, $event, $source, $actor, $at, $field): void {
            $rows = $this->fetch($item, $serials, true);
            $problems = [];
            $missing = [];
            $wrong = [];

            foreach ($serials as $serial) {
                $row = $rows->get(mb_strtolower($serial));

                if ($row === null) {
                    $missing[] = $serial;
                } elseif (! in_array($row->status, $from, true)) {
                    $wrong[] = "{$row->serial_number} (".$this->label($row->status).')';
                }
            }

            if ($missing !== []) {
                $problems[] = "Nomor serial tidak ditemukan untuk item {$item->code}: ".$this->summarize($missing).'.';
            }

            if ($wrong !== []) {
                $problems[] = 'Nomor serial tidak bisa dikembalikan karena statusnya tidak sesuai: '.$this->summarize($wrong).'.';
            }

            if ($problems !== []) {
                $this->fail($field, $problems);
            }

            $this->updateRows($rows, [
                'status' => SerialNumber::STATUS_IN_STOCK,
                'warehouse_id' => $warehouseId,
                'sold_at' => null,
            ]);
            $this->writeHistory($rows->pluck('id')->all(), $event, $warehouseId, $source, $actor, $at);
        });
    }

    /**
     * Pindahkan serial tersedia dari satu gudang ke gudang lain.
     *
     * @param  list<string>  $serials
     */
    public function transfer(
        Item $item,
        int $fromWarehouseId,
        int $toWarehouseId,
        array $serials,
        SerialSource $source,
        ?User $actor = null,
        ?CarbonInterface $at = null,
        string $field = 'serials',
    ): void {
        $this->assertUsesSerial($item, $field);

        if ($fromWarehouseId === $toWarehouseId) {
            $this->fail($field, 'Gudang asal dan tujuan tidak boleh sama.');
        }

        $serials = $this->clean($serials, $field);
        $at ??= now();

        DB::transaction(function () use ($item, $fromWarehouseId, $toWarehouseId, $serials, $source, $actor, $at, $field): void {
            $rows = $this->availableRows($item, $fromWarehouseId, $serials, $field, true);

            $this->updateRows($rows, ['warehouse_id' => $toWarehouseId]);
            $this->writeHistory($rows->pluck('id')->all(), 'transfer', $toWarehouseId, $source, $actor, $at);
        });
    }

    /**
     * Riwayat sebuah serial, dari yang terlama. Kosong bila serial tidak ditemukan.
     *
     * @return Collection<int, SerialHistory>
     */
    public function history(Item $item, string $serial): Collection
    {
        $row = SerialNumber::query()
            ->where('item_id', $item->id)
            ->where('serial_number', trim($serial))
            ->first();

        if ($row === null) {
            return collect();
        }

        return $row->histories()->orderBy('created_at')->orderBy('id')->get();
    }

    private function assertUsesSerial(Item $item, string $field): void
    {
        if (! $item->uses_serial) {
            $this->fail($field, "Item {$item->code} tidak memakai nomor serial.");
        }
    }

    /**
     * @param  list<string>  $allowed
     */
    private function assertEvent(string $event, array $allowed): void
    {
        if (! in_array($event, $allowed, true)) {
            throw new InvalidArgumentException("Event {$event} tidak dikenal untuk operasi ini.");
        }
    }

    /**
     * Format dan serial dobel dicek ulang dengan parser yang sama dengan input layar.
     *
     * @param  list<string>  $serials
     * @return list<string>
     */
    private function clean(array $serials, string $field): array
    {
        $list = SerialInputParser::parse($serials, $field);

        if ($list === []) {
            $this->fail($field, 'Nomor serial wajib diisi.');
        }

        return $list;
    }

    /**
     * Baris serial milik item, dikunci dengan huruf kecil sebagai kunci array.
     *
     * @param  list<string>  $serials
     * @return Collection<string, SerialNumber>
     */
    private function fetch(Item $item, array $serials, bool $lock): Collection
    {
        $query = SerialNumber::query()
            ->where('item_id', $item->id)
            ->whereIn('serial_number', $serials);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get()->keyBy(fn (SerialNumber $row): string => mb_strtolower($row->serial_number));
    }

    /**
     * @param  list<string>  $serials
     * @return Collection<int, SerialNumber>
     */
    private function availableRows(Item $item, int $warehouseId, array $serials, string $field, bool $lock): Collection
    {
        $rows = $this->fetch($item, $serials, $lock);
        $missing = [];
        $unavailable = [];
        $elsewhere = [];

        foreach ($serials as $serial) {
            $row = $rows->get(mb_strtolower($serial));

            if ($row === null) {
                $missing[] = $serial;
            } elseif ($row->status !== SerialNumber::STATUS_IN_STOCK) {
                $unavailable[] = "{$row->serial_number} (".$this->label($row->status).')';
            } elseif ((int) $row->warehouse_id !== $warehouseId) {
                $elsewhere[] = $row->serial_number;
            }
        }

        $problems = [];

        if ($missing !== []) {
            $problems[] = "Nomor serial tidak ditemukan untuk item {$item->code}: ".$this->summarize($missing).'.';
        }

        if ($unavailable !== []) {
            $problems[] = 'Nomor serial tidak tersedia: '.$this->summarize($unavailable).'.';
        }

        if ($elsewhere !== []) {
            $problems[] = 'Nomor serial berada di gudang lain: '.$this->summarize($elsewhere).'.';
        }

        if ($problems !== []) {
            $this->fail($field, $problems);
        }

        return $rows->values();
    }

    /**
     * @param  Collection<int, SerialNumber>  $rows
     * @param  array<string, mixed>  $values
     */
    private function updateRows(Collection $rows, array $values): void
    {
        foreach ($rows->pluck('id')->chunk(self::CHUNK) as $ids) {
            SerialNumber::query()->whereIn('id', $ids->all())->update($values);
        }
    }

    /**
     * @param  list<string>  $serials
     * @return list<int>
     */
    private function idsOf(Item $item, array $serials): array
    {
        $ids = [];

        foreach (array_chunk($serials, self::CHUNK) as $chunk) {
            $found = SerialNumber::query()
                ->where('item_id', $item->id)
                ->whereIn('serial_number', $chunk)
                ->pluck('id')
                ->all();

            array_push($ids, ...$found);
        }

        return $ids;
    }

    /**
     * @param  list<int>  $ids
     */
    private function writeHistory(array $ids, string $event, ?int $warehouseId, SerialSource $source, ?User $actor, CarbonInterface $at): void
    {
        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            SerialHistory::query()->insert(array_map(fn (int $id): array => [
                'serial_number_id' => $id,
                'event_type' => $event,
                'warehouse_id' => $warehouseId,
                'source_type' => $source->type,
                'source_id' => $source->id,
                'doc_number' => $source->docNumber,
                'notes' => null,
                'created_by' => $actor?->id,
                'created_at' => $at,
            ], $chunk));
        }
    }

    private function label(string $status): string
    {
        return SerialNumber::STATUS_LABELS[$status] ?? $status;
    }

    /**
     * @param  list<string>  $items
     */
    private function summarize(array $items): string
    {
        $shown = implode(', ', array_slice($items, 0, self::SHOWN));
        $rest = count($items) - self::SHOWN;

        return $rest > 0 ? "{$shown} dan {$rest} lainnya" : $shown;
    }

    /**
     * @param  string|list<string>  $message
     */
    private function fail(string $field, string|array $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
