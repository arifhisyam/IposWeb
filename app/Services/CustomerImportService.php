<?php

namespace App\Services;

use App\Http\Requests\CustomerRequest;
use App\Imports\RowsImport;
use App\Models\CustomerGroup;
use App\Models\User;
use App\Services\Concerns\FailsImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class CustomerImportService
{
    use FailsImport;

    public const HEADINGS = ['kode', 'nama', 'grup', 'telepon', 'alamat', 'batas_kredit', 'lama_tempo'];

    public function __construct(private readonly CustomerService $customers) {}

    /**
     * Semua atau tidak sama sekali. Hanya membuat pelanggan baru, tidak pernah menimpa (termasuk Umum).
     */
    public function import(UploadedFile $file, ?User $actor = null): int
    {
        $rows = Excel::toCollection(new RowsImport, $file)->first() ?? collect();

        // Grup aktif dicari lewat nama atau kode (tanpa membedakan huruf besar/kecil).
        $groups = [];
        foreach (CustomerGroup::where('is_active', true)->get() as $g) {
            $groups[mb_strtolower($g->name)] = $g->id;
            $groups[mb_strtolower($g->code)] = $g->id;
        }
        $defaultGroup = $groups['umum'] ?? null;

        $errors = [];
        $valid = [];
        $seen = [];

        foreach ($rows as $i => $row) {
            if ($row->filter(fn ($v) => filled($v))->isEmpty()) {
                continue;
            }
            $line = $i + 2;
            $s = fn (string $k) => filled($row[$k] ?? null) ? trim((string) $row[$k]) : null;

            $groupKey = $s('grup') ? mb_strtolower($s('grup')) : null;
            $groupId = $groupKey ? ($groups[$groupKey] ?? null) : $defaultGroup;
            if (! $groupId) {
                $errors[] = "Baris {$line}: grup \"{$s('grup')}\" tidak ditemukan atau tidak aktif.";
                continue;
            }

            $data = [
                'code' => $s('kode') ? strtoupper($s('kode')) : null,
                'customer_group_id' => $groupId,
                'name' => $s('nama') ?? '',
                'phone' => $s('telepon'),
                'address' => $s('alamat'),
                'credit_limit' => $s('batas_kredit') ?? 0,
                'term_days' => $s('lama_tempo') ?? 0,
            ];

            $v = Validator::make($data, ['code' => CustomerRequest::codeRules()] + CustomerRequest::baseRules());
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
                $this->customers->create($data + ['is_active' => true], $actor);
            }
        });

        return count($valid);
    }
}
