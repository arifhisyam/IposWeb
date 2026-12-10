<?php

namespace App\Support;

/**
 * Dokumen asal sebuah perubahan serial, disimpan di riwayat serial
 * (mis. type = Purchase::class, id = 12, docNumber = "PB-2026-0012").
 */
final class SerialSource
{
    public function __construct(
        public readonly string $type,
        public readonly int $id,
        public readonly string $docNumber,
    ) {}
}
