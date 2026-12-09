<?php

namespace App\Services;

use App\Models\NumberFormat;
use App\Models\NumberFormatSequence;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NumberFormatService
{
    public function __construct(
        private readonly DocumentNumberService $documentNumberService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listAll(): array
    {
        $now = Carbon::now(DocumentNumberService::TIMEZONE);

        $formats = NumberFormat::query()
            ->orderBy('id')
            ->get();

        $sequences = NumberFormatSequence::query()
            ->whereIn('number_format_id', $formats->pluck('id'))
            ->get()
            ->keyBy(fn (NumberFormatSequence $seq): string => $seq->number_format_id.'|'.$seq->period_key);

        return $formats->map(function (NumberFormat $format) use ($now, $sequences): array {
            $periodKey = $this->documentNumberService->resolvePeriodKey($format->reset_period, $now);
            $sequence = $sequences->get($format->id.'|'.$periodKey);
            $lastNumber = (int) ($sequence?->last_number ?? 0);
            $nextNumber = $lastNumber + 1;

            return [
                'id' => $format->id,
                'doc_type' => $format->doc_type,
                'name' => $format->name,
                'prefix' => $format->prefix,
                'pattern' => $format->pattern,
                'seq_padding' => $format->seq_padding,
                'reset_period' => $format->reset_period,
                'is_active' => (bool) $format->is_active,
                'period_key' => $periodKey,
                'last_number' => $lastNumber,
                'next_number' => $nextNumber,
                'preview' => $this->documentNumberService->previewCustom(
                    prefix: $format->prefix,
                    pattern: $format->pattern,
                    seqPadding: $format->seq_padding,
                    sequenceNumber: $nextNumber,
                    date: $now,
                ),
            ];
        })->values()->all();
    }

    public function update(NumberFormat $numberFormat, array $data, ?User $actor = null): NumberFormat
    {
        return DB::transaction(function () use ($numberFormat, $data, $actor): NumberFormat {
            $format = NumberFormat::query()
                ->where('id', $numberFormat->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValues = [
                'name' => $format->name,
                'prefix' => $format->prefix,
                'pattern' => $format->pattern,
                'seq_padding' => $format->seq_padding,
                'reset_period' => $format->reset_period,
                'is_active' => (bool) $format->is_active,
            ];

            $format->fill([
                'name' => trim((string) $data['name']),
                'prefix' => strtoupper(trim((string) $data['prefix'])),
                'pattern' => trim((string) $data['pattern']),
                'seq_padding' => (int) $data['seq_padding'],
                'reset_period' => (string) $data['reset_period'],
                'is_active' => (bool) $data['is_active'],
            ]);
            $format->save();

            $newValues = [
                'name' => $format->name,
                'prefix' => $format->prefix,
                'pattern' => $format->pattern,
                'seq_padding' => $format->seq_padding,
                'reset_period' => $format->reset_period,
                'is_active' => (bool) $format->is_active,
            ];

            $this->auditLogService->record(
                action: 'settings.number-format.updated',
                auditable: $format,
                summary: "Memperbarui format nomor {$format->name} ({$format->doc_type})",
                oldValues: $oldValues,
                newValues: $newValues,
                actor: $actor,
            );

            return $format->refresh();
        });
    }
}
