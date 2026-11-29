# Rencana Implementasi: Peminjaman Buku

Aturan: satu langkah = satu commit, berurutan. Tiap langkah punya "Selesai bila" yang bisa dicek
sendiri tanpa membuka langkah lain. Pesan commit memakai penanda `(plan N/6)` agar mudah
dicocokkan dengan `git log`.

## Langkah 1: Skema database
- Berkas: migrasi `create_peminjaman_table`, model `Peminjaman`, relasi `Buku::peminjaman()`.
- Selesai bila: `php artisan migrate:fresh` sukses dan `php artisan test` (tes lama) tetap hijau.
- Gagal bila: migrasi error atau ada tes lama yang merah.
- Commit: `feat(db): add peminjaman migration and model (plan 1/6)`

## Langkah 2: Tes untuk AC1-AC7 (harus MERAH)
- Berkas: `backend/tests/Feature/PeminjamanApiTest.php` (11 tes, `test_ac1_` sampai `test_ac7_`).
- Selesai bila: `php artisan test --filter=PeminjamanApiTest` menampilkan 11 tes GAGAL karena
  fiturnya belum ada (respons 404, bukan error sintaks).
- Gagal bila: ada tes yang sudah hijau (tidak menguji perilaku baru) atau merah karena error sintaks.
- Commit: `test: add failing feature tests for peminjaman AC1-AC7 (plan 2/6)`

## Langkah 3: Endpoint meminjam dan daftar pinjaman
- Berkas: `PeminjamanService::pinjam`, `PeminjamanDitolak`, `PeminjamanController` (index, store), rute.
- Selesai bila: `php artisan test --filter='test_ac(1|2|3|4|6)_'` hijau (6 tes); tes AC5 dan AC7 masih merah.
- Gagal bila: salah satu dari 6 tes itu merah, atau berkas tes berubah (`git diff` pada tes tidak kosong).
- Commit: `feat(api): add borrow endpoint with loan limit rules (plan 3/6)`

## Langkah 4: Endpoint mengembalikan
- Berkas: `PeminjamanService::kembalikan`, `PeminjamanController::kembali`, rute.
- Selesai bila: `php artisan test --filter='test_ac5_'` hijau (4 tes).
- Gagal bila: ada tes AC5 yang merah atau tes AC1-AC4 yang tadinya hijau menjadi merah.
- Commit: `feat(api): add return endpoint (plan 4/6)`

## Langkah 5: Larang hapus buku yang punya riwayat pinjam
- Berkas: `BukuController::destroy`.
- Selesai bila: `php artisan test --filter='test_ac7_'` hijau dan seluruh `php artisan test` hijau.
- Gagal bila: ada tes yang merah.
- Commit: `feat(api): reject deleting books with loan history (plan 5/6)`

## Langkah 6: Frontend dan jalan di Docker Compose
- Berkas: `PinjamanView.vue`, rute `/pinjaman`, tautan navigasi, tombol Pinjam di `BukuView.vue`,
  penanganan galat saat hapus buku.
- Selesai bila: `npm run build` sukses; `docker compose up -d --build` membuat semua service
  healthy; di browser pinjam 3 buku berhasil, buku ke-4 menampilkan pesan batas, mengembalikan
  satu buku menambah stok.
- Gagal bila: build gagal, service tidak healthy, atau pesan galat dari API tidak tampil.
- Commit: `feat(ui): add borrow and return screens (plan 6/6)`
