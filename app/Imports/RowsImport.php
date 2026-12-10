<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/** Pembaca sederhana: dipakai dengan Excel::toCollection() untuk membaca baris berjudul. */
class RowsImport implements Import, WithHeadingRow {}
