<?php

namespace App\Services;

use App\Models\Item;
use InvalidArgumentException;

/**
 * Membuat kode item otomatis per tipe (BRG-00001, JSA-00001, RKT-00001, NIV-00001).
 * Kode yang tidak berpola diabaikan saat menghitung nomor berikutnya.
 * Keunikan dijamin oleh unique index di database, bukan oleh service ini.
 */
class ItemCodeService
{
    public const PADDING = 5;

    /**
     * @var array<string, string>
     */
    public const PREFIXES = [
        Item::TYPE_GOODS => 'BRG-',
        Item::TYPE_SERVICE => 'JSA-',
        Item::TYPE_ASSEMBLY => 'RKT-',
        Item::TYPE_NON_INVENTORY => 'NIV-',
    ];

    public function next(string $itemType): string
    {
        $prefix = self::PREFIXES[$itemType]
            ?? throw new InvalidArgumentException("Tipe item {$itemType} tidak punya format kode otomatis.");

        $pattern = '/^'.preg_quote($prefix, '/').'(\d+)$/';
        $max = 0;

        Item::query()
            ->where('code', 'like', $prefix.'%')
            ->pluck('code')
            ->each(function (string $code) use ($pattern, &$max): void {
                if (preg_match($pattern, $code, $match) === 1) {
                    $max = max($max, (int) $match[1]);
                }
            });

        return $prefix.str_pad((string) ($max + 1), self::PADDING, '0', STR_PAD_LEFT);
    }
}
