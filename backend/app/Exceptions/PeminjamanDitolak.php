<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan bisnis peminjaman. `kode` stabil dipakai klien, `status` = kode HTTP. */
class PeminjamanDitolak extends RuntimeException
{
    public function __construct(
        public readonly string $kode,
        string $message,
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }
}
