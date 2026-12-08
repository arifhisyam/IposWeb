<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Formatter
{
    /**
     * Format a decimal/numeric amount as Indonesian Rupiah (e.g., Rp1.250.000).
     */
    public static function currency(string|int|float|null $amount, bool $withDecimals = false): string
    {
        if ($amount === null || $amount === '') {
            return 'Rp0';
        }

        $value = is_string($amount) ? trim($amount) : (string) $amount;
        $isNegative = str_starts_with($value, '-');
        $clean = ltrim($value, '+-');

        if (! is_numeric($clean)) {
            return 'Rp0';
        }

        $parts = explode('.', $clean);
        $integerPart = ltrim($parts[0], '0') ?: '0';
        $formattedInt = self::formatThousands($integerPart);

        if ($withDecimals && isset($parts[1]) && (int) $parts[1] > 0) {
            $decimals = rtrim(substr($parts[1], 0, 2), '0');
            if ($decimals !== '') {
                return ($isNegative ? '– ' : '').'Rp'.$formattedInt.','.$decimals;
            }
        }

        return ($isNegative ? '– ' : '').'Rp'.$formattedInt;
    }

    /**
     * Format a date/datetime into dd/mm/yyyy in Asia/Jakarta timezone.
     */
    public static function date(CarbonInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        $carbon = $date instanceof CarbonInterface
            ? $date->copy()
            : Carbon::parse($date);

        return $carbon->setTimezone('Asia/Jakarta')->format('d/m/Y');
    }

    /**
     * Format a date/datetime into dd/mm/yyyy HH:mm in Asia/Jakarta timezone.
     */
    public static function dateTime(CarbonInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        $carbon = $date instanceof CarbonInterface
            ? $date->copy()
            : Carbon::parse($date);

        return $carbon->setTimezone('Asia/Jakarta')->format('d/m/Y H:i');
    }

    private static function formatThousands(string $digits): string
    {
        return strrev(implode('.', str_split(strrev($digits), 3)));
    }
}
