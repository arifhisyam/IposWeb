<?php

namespace App\Services;

use App\Http\Requests\SupplierRequest;
use App\Imports\RowsImport;
use App\Models\User;
use App\Services\Concerns\FailsImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class SupplierImportService
{
    use FailsImport;

    public const HEADINGS = ['kode', 'nama', 'kontak', 'telepon', 'alamat', 'kota', 'lama_tempo'];

    public function __construct(private readonly SupplierService $suppliers) {}

    /**
     * Semua atau tidak sama sekali.
     *
     * @return int jumlah baris diimpor
     */
    public function import(UploadedFile $file, ?User $actor = null): int
    {
        $rows = Excel::toCollection(new RowsImport, $file)->first() ?? collect();

        $errors = [];
        $valid = [];
        $seen = [];

        foreach ($rows as $i => $row) {
            if ($row->filter(fn ($v) => filled($v))->isEmpty()) {
                continue;
            }
            $line = $i + 2; // baris 1 = judul
            $s = fn (string $k) => filled($row[$k] ?? null) ? trim((string) $row[$k]) : null;

            $data = [
                'code' => $s('kode') ? strtoupper($s('kode')) : null,
                'name' => $s('nama') ?? '',
                'contact_person' => $s('kontak'),
                'phone' => $s('telepon'),
                'address' => $s('alamat'),
                'city' => $s('kota'),
                'term_days' => $s('lama_tempo') ?? 0,
            ];

            $v = Validator::make($data, ['code' => SupplierRequest::codeRules()] + SupplierRequest::baseRules());
            if ($v->fails()) {
                $errors[] = "Baris {$line}: ".implode(' ', $v->errors()->all());
                continue;
            }
            if ($data['code'] && isset($seen[$data['code']])) {
                $errors[] = "Baris {$line}: kode {$data['code']} dobel di dalam file.";
                continue;
            }
            if ($data['code']) {
                $seen[$data['code']] = true;
            }
            $valid[] = $data;
        }

        if ($errors) {
            $this->failImport($errors);
        }
        if (! $valid) {
            $this->failImport(['File kosong atau judul kolom tidak sesuai templat.']);
        }

        DB::transaction(function () use ($valid, $actor): void {
            foreach ($valid as $data) {
                $this->suppliers->create($data + ['is_active' => true], $actor);
            }
        });

        return count($valid);
    }
}
