<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * Mengurai input nomor serial dari scan (satu per baris), tempel daftar, dan rentang urut.
 *
 * Pemisah: baris baru, koma, titik koma, atau tab. Spasi bukan pemisah, supaya "SN 001" tidak
 * diam-diam menjadi dua serial.
 *
 * Rentang ditulis "SN001-SN050": awalan sama (tidak kosong), angka di ujung, nol di depan
 * dipertahankan. Teks seperti "123-456" atau "SN-001" dianggap satu serial biasa, bukan rentang.
 *
 * Hasilnya daftar serial berurutan sesuai input. Serial dobel di dalam input ditolak
 * (huruf besar/kecil dianggap sama). Pengecekan ke database ada di SerialService.
 */
class SerialInputParser
{
    public const MAX_LENGTH = 120;

    public const MAX_RANGE = 1000;

    public const MAX_TOTAL = 5000;

    private const SHOWN = 5;

    private const ALLOWED = '/^[A-Za-z0-9._\-\/]+$/D';

    private const RANGE = '/^([A-Za-z0-9._\/]*?)(\d{1,15})-([A-Za-z0-9._\/]*?)(\d{1,15})$/D';

    private const TRAILING_NUMBER = '/^([A-Za-z0-9._\-\/]*?)(\d{1,15})$/D';

    /**
     * @param  string|list<string>  $input
     * @return list<string>
     */
    public static function parse(string|array $input, string $field = 'serials'): array
    {
        $text = is_array($input) ? implode("\n", array_map('strval', $input)) : $input;
        $tokens = preg_split('/[\r\n,;\t]+/', $text) ?: [];

        $serials = [];
        $invalid = [];
        $errors = [];

        foreach ($tokens as $token) {
            $token = trim($token);

            if ($token === '') {
                continue;
            }

            if (preg_match(self::RANGE, $token, $m) === 1
                && $m[1] !== ''
                && strcasecmp($m[1], $m[3]) === 0) {
                array_push($serials, ...self::buildRange($m[1], $m[2], $m[4], $token, $errors));
            } elseif (strlen($token) <= self::MAX_LENGTH && preg_match(self::ALLOWED, $token) === 1) {
                $serials[] = $token;
            } else {
                $invalid[] = $token;
            }

            if (count($serials) > self::MAX_TOTAL) {
                throw ValidationException::withMessages([
                    $field => 'Jumlah serial melebihi batas '.self::number(self::MAX_TOTAL).' per input.',
                ]);
            }
        }

        if ($invalid !== []) {
            $errors[] = 'Nomor serial tidak valid: '.self::summarize($invalid).'. Hanya boleh huruf, angka, titik, garis bawah, strip, dan garis miring (maksimal '.self::MAX_LENGTH.' karakter).';

            if (array_filter($invalid, fn (string $token): bool => preg_match('/\s/', $token) === 1) !== []) {
                $errors[] = 'Pisahkan nomor serial dengan baris baru atau koma, bukan spasi.';
            }
        }

        $duplicates = self::duplicates($serials);

        if ($duplicates !== []) {
            $errors[] = 'Nomor serial dobel dalam input: '.self::summarize($duplicates).'.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([$field => array_values(array_unique($errors))]);
        }

        return $serials;
    }

    /**
     * Rentang eksplisit dari dua isian (dipakai mode "Rentang" di layar), mis. "SN-001" sampai "SN-050".
     * Awalan boleh kosong ("001" sampai "050") karena maksudnya sudah jelas.
     *
     * @return list<string>
     */
    public static function expandRange(string $from, string $to, string $field = 'serials'): array
    {
        $from = trim($from);
        $to = trim($to);
        $label = "{$from} sampai {$to}";
        $errors = [];
        $serials = [];

        $okFrom = preg_match(self::TRAILING_NUMBER, $from, $a) === 1;
        $okTo = preg_match(self::TRAILING_NUMBER, $to, $b) === 1;

        if (! $okFrom || ! $okTo) {
            $errors[] = "Rentang {$label} tidak valid: serial awal dan akhir harus berakhir dengan angka.";
        } elseif (strcasecmp($a[1], $b[1]) !== 0) {
            $errors[] = "Rentang {$label} tidak valid: awalan serial awal dan akhir harus sama.";
        } else {
            $serials = self::buildRange($a[1], $a[2], $b[2], $label, $errors);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([$field => $errors]);
        }

        return $serials;
    }

    /**
     * @param  list<string>  $errors
     * @return list<string>
     */
    private static function buildRange(string $prefix, string $from, string $to, string $label, array &$errors): array
    {
        $width = strlen($from);
        $start = (int) $from;
        $end = (int) $to;

        if ($start > $end) {
            $errors[] = "Rentang {$label} tidak valid: angka awal lebih besar dari angka akhir.";

            return [];
        }

        $count = $end - $start + 1;

        if ($count > self::MAX_RANGE) {
            $errors[] = "Rentang {$label} berisi ".self::number($count).' serial, melebihi batas '.self::number(self::MAX_RANGE).' per rentang.';

            return [];
        }

        if (strlen($prefix) + max($width, strlen((string) $end)) > self::MAX_LENGTH) {
            $errors[] = "Rentang {$label} menghasilkan serial lebih dari ".self::MAX_LENGTH.' karakter.';

            return [];
        }

        $serials = [];

        for ($n = $start; $n <= $end; $n++) {
            $serials[] = $prefix.str_pad((string) $n, $width, '0', STR_PAD_LEFT);
        }

        return $serials;
    }

    /**
     * @param  list<string>  $serials
     * @return list<string>
     */
    private static function duplicates(array $serials): array
    {
        $seen = [];
        $duplicates = [];

        foreach ($serials as $serial) {
            $key = mb_strtolower($serial);

            if (isset($seen[$key])) {
                $duplicates[$key] = $serial;
            }

            $seen[$key] = true;
        }

        return array_values($duplicates);
    }

    /**
     * @param  list<string>  $items
     */
    private static function summarize(array $items): string
    {
        $shown = implode(', ', array_slice($items, 0, self::SHOWN));
        $rest = count($items) - self::SHOWN;

        return $rest > 0 ? "{$shown} dan {$rest} lainnya" : $shown;
    }

    private static function number(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
