# AGENTS.md

Proyek: Perpustakaan Mini (Laravel `backend/`, Vue `frontend/`, Docker Compose).
Fitur yang sedang dikerjakan: Peminjaman Buku. Sumber kebenaran: PRD.md, erd.md, openapi.yaml, plan.md.

## Aturan kerja (urutan kerja dinilai)
1. Dokumen dulu: PRD.md, lalu erd.md dan openapi.yaml, lalu plan.md. Jangan menulis kode fitur
   sebelum plan.md ter-commit.
2. Ikuti plan.md persis: satu langkah = satu commit, urut 1 sampai 6. Jangan menggabung atau melompati.
3. Tes dulu: tes AC (langkah 2) di-commit dan harus MERAH sebelum kode (langkah 3 sampai 5).
   Dilarang mengubah, menghapus, atau melonggarkan tes supaya hijau. Jika tes tampak salah, berhenti dan tanya.
4. Kerja di branch `feature/peminjaman-buku`. Jangan push ke `main` atau `dev`. Jangan squash.
5. Pesan commit: Conventional Commits dengan penanda `(plan N/6)` untuk langkah kode.
6. Jangan mencatat password, token, atau email di log.

## Perintah
- Tes backend: `cd backend; php artisan test`
- Build frontend: `cd frontend; npm run build`
- Jalankan semua: `docker compose up -d --build`
