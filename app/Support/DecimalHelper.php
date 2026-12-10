<?php

namespace App\Support;

class DecimalHelper
{
    /**
     * Normalize a decimal string to fixed scale without float arithmetic.
     */
    public static function normalize(string|int|null $value, int $scale = 4): string
    {
        if ($value === null || $value === '') {
            return bcadd('0', '0', $scale);
        }

        $clean = trim((string) $value);
        if (! is_numeric($clean)) {
            return bcadd('0', '0', $scale);
        }

        return bcadd($clean, '0', $scale);
    }

    /**
     * Compare two decimals: -1 if left < right, 0 if equal, 1 if left > right.
     */
    public static function compare(string|int $left, string|int $right, int $scale = 4): int
    {
        return bccomp(self::normalize($left, $scale), self::normalize($right, $scale), $scale);
    }

    /**
     * Return the larger decimal string at the given scale.
     */
    public static function max(string|int $left, string|int $right, int $scale = 4): string
    {
        $normLeft = self::normalize($left, $scale);
        $normRight = self::normalize($right, $scale);

        return bccomp($normLeft, $normRight, $scale) >= 0 ? $normLeft : $normRight;
    }

    /**
     * Bulatkan setengah menjauhi nol (0,5 ke atas) ke skala tertentu tanpa float.
     */
    public static function round(string|int|null $value, int $scale = 2): string
    {
        $exact = self::normalize($value, $scale + 10);
        $offset = $scale === 0 ? '0.5' : '0.'.str_repeat('0', $scale).'5';

        $shifted = bccomp($exact, '0', $scale + 10) < 0
            ? bcsub($exact, $offset, $scale + 10)
            : bcadd($exact, $offset, $scale + 10);

        // bcadd memotong ke arah nol, jadi hasilnya sudah terbulatkan.
        $rounded = bcadd($shifted, '0', $scale);

        // Hindari "-0" atau "-0.00".
        return bccomp($rounded, '0', $scale) === 0 ? bcadd('0', '0', $scale) : $rounded;
    }
}
