<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/** Templat impor: judul kolom + contoh baris. Kolom teks dijaga agar angka 0 di depan telepon tidak hilang. */
class HeadingsExport implements Export, FromArray, WithHeadings, WithColumnFormatting
{
    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $sample
     * @param  array<int, string>  $textColumns  contoh ['D']
     */
    public function __construct(
        private array $headings,
        private array $sample = [],
        private array $textColumns = [],
    ) {}

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        return $this->sample;
    }

    public function columnFormats(): array
    {
        return array_fill_keys($this->textColumns, NumberFormat::FORMAT_TEXT);
    }
}
