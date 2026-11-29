<?php

namespace App\Services;

use App\Exceptions\PeminjamanDitolak;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PeminjamanService
{
    public const BATAS_AKTIF = 3;

    public const LAMA_PINJAM_HARI = 7;

    public function pinjam(User $user, int $bukuId): Peminjaman
    {
        return DB::transaction(function () use ($user, $bukuId) {
            // Kunci baris akun: dua permintaan bersamaan dari akun yang sama berjalan
            // bergantian, sehingga hitungan pinjaman aktif tidak bisa "tersalip".
            User::whereKey($user->id)->lockForUpdate()->first();

            $buku = Buku::whereKey($bukuId)->lockForUpdate()->firstOrFail();

            // Urutan pemeriksaan sesuai PRD: batas, lalu duplikat, lalu stok.
            $aktif = Peminjaman::where('user_id', $user->id)->whereNotNull('aktif')->count();
            if ($aktif >= self::BATAS_AKTIF) {
                throw new PeminjamanDitolak(
                    'batas_pinjaman',
                    'Batas pinjaman tercapai: maksimal '.self::BATAS_AKTIF.' pinjaman aktif per akun.'
                );
            }

            $sudahDipinjam = Peminjaman::where('user_id', $user->id)
                ->where('buku_id', $buku->id)
                ->whereNotNull('aktif')
                ->exists();
            if ($sudahDipinjam) {
                throw new PeminjamanDitolak('sudah_dipinjam', 'Buku ini sedang Anda pinjam.');
            }

            if ($buku->stok < 1) {
                throw new PeminjamanDitolak('stok_habis', 'Stok buku habis.');
            }

            $buku->decrement('stok');

            return Peminjaman::create([
                'user_id' => $user->id,
                'buku_id' => $buku->id,
                'tanggal_pinjam' => today(),
                'jatuh_tempo' => today()->addDays(self::LAMA_PINJAM_HARI),
                'aktif' => true,
            ]);
        });
    }

    public function kembalikan(User $user, int $peminjamanId): Peminjaman
    {
        return DB::transaction(function () use ($user, $peminjamanId) {
            // Filter user_id: pinjaman milik akun lain tampak seperti tidak ada (404).
            $peminjaman = Peminjaman::where('user_id', $user->id)
                ->whereKey($peminjamanId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->dikembalikan_pada !== null) {
                throw new PeminjamanDitolak('sudah_dikembalikan', 'Pinjaman ini sudah dikembalikan.', 409);
            }

            Buku::whereKey($peminjaman->buku_id)->increment('stok');

            $peminjaman->update(['dikembalikan_pada' => now(), 'aktif' => null]);

            return $peminjaman;
        });
    }
}
