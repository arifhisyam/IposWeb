<?php

namespace App\Services;

use App\Models\NumberFormat;
use App\Models\NumberFormatSequence;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DocumentNumberService
{
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Generate the next unique document number safely under concurrent access.
     */
    public function generate(string $docType, ?CarbonInterface $date = null): string
    {
        $targetDate = $this->resolveJakartaDate($date);

        return DB::transaction(function () use ($docType, $targetDate): string {
            $format = NumberFormat::query()
                ->where('doc_type', $docType)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($format === null) {
                throw new InvalidArgumentException("Format nomor dokumen '{$docType}' tidak ditemukan atau tidak aktif.");
            }

            $periodKey = $this->resolvePeriodKey($format->reset_period, $targetDate);
            $sequence = $this->lockOrCreateSequence($format->id, $periodKey);

            $nextNumber = $sequence->last_number + 1;
            $sequence->last_number = $nextNumber;
            $sequence->save();

            return $this->formatPattern($format, $targetDate, $nextNumber);
        });
    }

    /**
     * Preview the next document number without incrementing the sequence.
     */
    public function preview(string $docType, ?CarbonInterface $date = null): string
    {
        $targetDate = $this->resolveJakartaDate($date);

        $format = NumberFormat::query()
            ->where('doc_type', $docType)
            ->where('is_active', true)
            ->first();

        if ($format === null) {
            throw new InvalidArgumentException("Format nomor dokumen '{$docType}' tidak ditemukan atau tidak aktif.");
        }

        $periodKey = $this->resolvePeriodKey($format->reset_period, $targetDate);
        $lastNumber = (int) (NumberFormatSequence::query()
            ->where('number_format_id', $format->id)
            ->where('period_key', $periodKey)
            ->value('last_number') ?? 0);

        return $this->formatPattern($format, $targetDate, $lastNumber + 1);
    }

    private function lockOrCreateSequence(int $numberFormatId, string $periodKey): NumberFormatSequence
    {
        $sequence = NumberFormatSequence::query()
            ->where('number_format_id', $numberFormatId)
            ->where('period_key', $periodKey)
            ->lockForUpdate()
            ->first();

        if ($sequence !== null) {
            return $sequence;
        }

        try {
            $sequence = NumberFormatSequence::create([
                'number_format_id' => $numberFormatId,
                'period_key' => $periodKey,
                'last_number' => 0,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Another concurrent transaction created the row first; lock and read it.
        }

        return NumberFormatSequence::query()
            ->where('number_format_id', $numberFormatId)
            ->where('period_key', $periodKey)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Preview a custom format without persisting changes or incrementing sequence.
     */
    public function previewCustom(
        string $prefix,
        string $pattern,
        int $seqPadding,
        int $sequenceNumber = 1,
        ?CarbonInterface $date = null,
    ): string {
        $targetDate = $this->resolveJakartaDate($date);

        return $this->formatWithValues(
            prefix: $prefix,
            pattern: $pattern,
            seqPadding: $seqPadding,
            date: $targetDate,
            number: max(1, $sequenceNumber),
        );
    }

    public function resolvePeriodKey(string $resetPeriod, Carbon $date): string
    {
        return match ($resetPeriod) {
            'daily' => $date->format('Y-m-d'),
            'monthly' => $date->format('Y-m'),
            'yearly' => $date->format('Y'),
            default => 'all',
        };
    }

    private function resolveJakartaDate(?CarbonInterface $date): Carbon
    {
        if ($date === null) {
            return Carbon::now(self::TIMEZONE);
        }

        return Carbon::instance($date->toDateTime())->setTimezone(self::TIMEZONE);
    }

    private function formatPattern(NumberFormat $format, Carbon $date, int $number): string
    {
        return $this->formatWithValues(
            prefix: $format->prefix,
            pattern: $format->pattern,
            seqPadding: $format->seq_padding,
            date: $date,
            number: $number,
        );
    }

    private function formatWithValues(
        string $prefix,
        string $pattern,
        int $seqPadding,
        Carbon $date,
        int $number,
    ): string {
        $result = str_replace(
            ['{PREFIX}', '{YYYY}', '{YY}', '{MM}', '{DD}'],
            [
                $prefix,
                $date->format('Y'),
                $date->format('y'),
                $date->format('m'),
                $date->format('d'),
            ],
            $pattern
        );

        $result = preg_replace_callback('/\{SEQ(?::(\d+))?\}/', function (array $matches) use ($seqPadding, $number): string {
            $padding = isset($matches[1]) ? (int) $matches[1] : $seqPadding;

            return str_pad((string) $number, max(1, $padding), '0', STR_PAD_LEFT);
        }, $result) ?? $result;

        return $result;
    }
}
