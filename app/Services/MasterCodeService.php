<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Salesman;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use InvalidArgumentException;

/**
 * Membuat kode master otomatis (SUP-001, PLG-0001, dst).
 * Kode yang tidak berpola (misalnya UMUM atau GD-UTAMA) diabaikan saat menghitung nomor berikutnya.
 * Keunikan dijamin oleh unique index di database, bukan oleh service ini.
 */
class MasterCodeService
{
    /**
     * @var array<class-string<Model>, array{0: string, 1: int}> [awalan, jumlah digit]
     */
    public const FORMATS = [
        Unit::class => ['SAT-', 3],
        Category::class => ['JNS-', 3],
        Bank::class => ['BNK-', 3],
        Warehouse::class => ['GD-', 3],
        Supplier::class => ['SUP-', 3],
        CustomerGroup::class => ['GRP-', 3],
        Customer::class => ['PLG-', 4],
        Salesman::class => ['SLS-', 3],
    ];

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function next(string $modelClass): string
    {
        [$prefix, $padding] = self::FORMATS[$modelClass]
            ?? throw new InvalidArgumentException("Model {$modelClass} tidak punya format kode otomatis.");

        $pattern = '/^'.preg_quote($prefix, '/').'(\d+)$/';
        $max = 0;

        $modelClass::query()
            ->where('code', 'like', $prefix.'%')
            ->pluck('code')
            ->each(function (string $code) use ($pattern, &$max): void {
                if (preg_match($pattern, $code, $match) === 1) {
                    $max = max($max, (int) $match[1]);
                }
            });

        return $prefix.str_pad((string) ($max + 1), $padding, '0', STR_PAD_LEFT);
    }

    /**
     * Jalankan pembuatan data dan ulangi bila dua orang mendapat kode yang sama pada saat bersamaan.
     * Panggil di luar DB::transaction milik pemanggil jika memungkinkan.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function withRetry(Closure $callback, int $attempts = 3): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $callback();
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= $attempts) {
                    throw $e;
                }
            }
        }
    }
}