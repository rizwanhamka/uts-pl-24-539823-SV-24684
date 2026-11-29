# PRD: Peminjaman Buku

## Masalah
Stok buku di Perpustakaan Mini hanya angka yang diubah manual. Tidak ada catatan siapa meminjam
buku apa dan kapan harus kembali, sehingga stok tidak mencerminkan buku yang benar-benar ada di
rak, dan satu orang bisa menguasai banyak buku sekaligus.

## Penggunanya siapa
Pemegang akun aplikasi (pengurus atau anggota perpustakaan komunitas kecil) yang sudah login.
Satu akun = satu peminjam. Belum ada pemisahan peran admin dan anggota.

## Out of scope
- Denda keterlambatan, perpanjangan pinjaman, reservasi atau antrean buku.
- Notifikasi jatuh tempo (email atau WhatsApp).
- Pendaftaran akun dan peran pengguna.
- Meminjam beberapa eksemplar buku yang sama dalam satu permintaan.
- Perubahan CRUD buku selain larangan menghapus buku yang punya riwayat pinjam (AC7).

## Aturan bisnis
- Lama pinjam tetap 7 hari: jatuh tempo = hari peminjaman + 7 hari.
- Satu akun maksimal 3 pinjaman aktif (belum dikembalikan).
- Urutan pemeriksaan saat meminjam: batas pinjaman, lalu buku sudah dipinjam akun ini, lalu stok.

## Acceptance criteria
Tiap kriteria bisa gagal dan diuji oleh tes `test_acN_*`.

| ID | Kriteria |
|----|----------|
| AC1 | Akun login meminjam buku yang stoknya 1 atau lebih: respons 201, stok buku berkurang 1, jatuh tempo = hari ini + 7 hari. |
| AC2 | Akun yang sudah punya 3 pinjaman aktif meminjam buku ke-4: respons 422 kode `batas_pinjaman`, stok buku tidak berubah, tidak ada baris pinjaman baru. |
| AC3 | Meminjam buku yang stoknya 0: respons 422 kode `stok_habis`. |
| AC4 | Meminjam buku yang masih aktif dipinjam akun yang sama: respons 422 kode `sudah_dipinjam`, stok tidak berubah. |
| AC5 | Pemilik mengembalikan pinjaman: respons 200, stok +1, slot batas terbebas (pinjam ke-4 sukses setelah satu dikembalikan), buku yang sama boleh dipinjam lagi. Mengembalikan dua kali: 409 `sudah_dikembalikan`. Pinjaman milik akun lain: 404. |
| AC6 | Tanpa token: 401 pada endpoint peminjaman. Daftar pinjaman hanya memuat milik akun sendiri. |
| AC7 | Menghapus buku yang punya riwayat peminjaman: 409 kode `buku_dipakai`, buku tetap ada. |
