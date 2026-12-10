<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Diskon bertingkat format "10+5+2", dihitung berurutan:
 * harga x (1 - 10%) x (1 - 5%) x (1 - 2%).
 */
final class DiscountChain
{
    public const MAX_TIERS = 5;

    public const MESSAGE_FORMAT = 'Format diskon salah. Contoh yang benar: 10+5+2.';

    private const SCALE = 10;

    /**
     * Pecah rantai diskon menjadi daftar persen (skala 2). Kosong atau null berarti tanpa diskon.
     *
     * @return list<string>
     *
     * @throws InvalidArgumentException bila format salah
     */
    public static function parse(?string $chain): array
    {
        // Koma dianggap pemisah desimal ("10,5+2" sama dengan "10.5+2").
        $clean = str_replace([' ', ','], ['', '.'], trim((string) $chain));

        if ($clean === '') {
            return [];
        }

        $parts = explode('+', $clean);

        if (count($parts) > self::MAX_TIERS) {
            throw new InvalidArgumentException('Diskon paling banyak '.self::MAX_TIERS.' tingkat.');
        }

        $percents = [];

        foreach ($parts as $part) {
            if (preg_match('/^\d{1,3}(\.\d{1,2})?$/', $part) !== 1) {
                throw new InvalidArgumentException(self::MESSAGE_FORMAT);
            }

            $value = bcadd($part, '0', 2);

            if (bccomp($value, '0', 2) <= 0 || bccomp($value, '100', 2) > 0) {
                throw new InvalidArgumentException('Tiap tingkat diskon harus lebih dari 0 dan paling besar 100.');
            }

            $percents[] = $value;
        }

        return $percents;
    }

    public static function isValid(?string $chain): bool
    {
        try {
            self::parse($chain);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Bentuk baku untuk disimpan, mis. " 10 + 5,50 + 2.00 " menjadi "10+5.5+2". Null bila kosong.
     */
    public static function normalize(?string $chain): ?string
    {
        $percents = self::parse($chain);

        if ($percents === []) {
            return null;
        }

        return implode('+', array_map(
            static fn (string $value): string => rtrim(rtrim($value, '0'), '.'),
            $percents,
        ));
    }

    /**
     * Pengali sisa harga, mis. 10+5+2 menjadi 0.8379.
     */
    public static function factor(?string $chain): string
    {
        $factor = '1';

        foreach (self::parse($chain) as $percent) {
            $remaining = bcdiv(bcsub('100', $percent, self::SCALE), '100', self::SCALE);
            $factor = bcmul($factor, $remaining, self::SCALE);
        }

        return bcadd($factor, '0', self::SCALE);
    }

    /**
     * Harga setelah diskon, belum dibulatkan (skala 10). Pembulatan dilakukan pemanggil di akhir.
     */
    public static function apply(string|int $price, ?string $chain): string
    {
        return bcmul(DecimalHelper::normalize($price, self::SCALE), self::factor($chain), self::SCALE);
    }

    /**
     * Persen diskon efektif, mis. 10+5+2 menjadi 16.21.
     */
    public static function effectivePercent(?string $chain): string
    {
        $off = bcsub('1', self::factor($chain), self::SCALE);

        return DecimalHelper::round(bcmul($off, '100', self::SCALE), 2);
    }
}
