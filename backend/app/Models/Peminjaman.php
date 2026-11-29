<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peminjaman extends Model
{
    // Nama tabel ditulis eksplisit: pluralisasi bawaan Laravel akan menghasilkan "peminjamen".
    protected $table = 'peminjaman';

    protected $fillable = [
        'user_id',
        'buku_id',
        'tanggal_pinjam',
        'jatuh_tempo',
        'dikembalikan_pada',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date:Y-m-d',
            'jatuh_tempo' => 'date:Y-m-d',
            'dikembalikan_pada' => 'datetime',
            'aktif' => 'boolean',
        ];
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }
}
