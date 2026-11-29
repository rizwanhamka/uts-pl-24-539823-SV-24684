# ERD: Peminjaman Buku

```mermaid
erDiagram
    USERS ||--o{ PEMINJAMAN : "meminjam"
    BUKUS ||--o{ PEMINJAMAN : "dipinjam"
    USERS {
        bigint id PK
        string name
        string email UK
    }
    BUKUS {
        bigint id PK
        string judul
        string penulis
        int stok
    }
    PEMINJAMAN {
        bigint id PK
        bigint user_id FK
        bigint buku_id FK
        date tanggal_pinjam
        date jatuh_tempo
        timestamp dikembalikan_pada "NULL = belum dikembalikan"
        boolean aktif "1 = berjalan, NULL = sudah dikembalikan"
    }
```

## Tabel baru: `peminjaman`
Nama tabel `peminjaman` (bukan `peminjamen`; model memakai `$table = 'peminjaman'`).

| Kolom | Tipe | Null? | Keterangan |
|-------|------|-------|------------|
| id | bigint unsigned PK | tidak | |
| user_id | bigint unsigned FK -> users.id | tidak | peminjam |
| buku_id | bigint unsigned FK -> bukus.id | tidak | buku yang dipinjam |
| tanggal_pinjam | date | tidak | hari peminjaman |
| jatuh_tempo | date | tidak | tanggal_pinjam + 7 hari |
| dikembalikan_pada | timestamp | ya | NULL = belum dikembalikan |
| aktif | boolean | ya | 1 selama pinjaman berjalan, NULL setelah dikembalikan |
| created_at, updated_at | timestamp | ya | |

Relasi: users 1 - N peminjaman; bukus 1 - N peminjaman.

## Aturan yang ditegakkan database
| Aturan | Mekanisme |
|--------|-----------|
| Pinjaman wajib punya akun dan buku yang ada | FK `user_id`, `buku_id`, keduanya NOT NULL |
| Akun atau buku yang punya riwayat tidak terhapus diam-diam | `ON DELETE RESTRICT` |
| Satu akun tidak boleh punya dua pinjaman AKTIF untuk buku yang sama | `UNIQUE (user_id, buku_id, aktif)`: `aktif` = 1 saat berjalan dan NULL setelah kembali; UNIQUE menganggap NULL berbeda-beda, jadi riwayat lama boleh kembar |
| Stok tidak boleh negatif | `bukus.stok` bertipe unsigned |
| Tanggal pinjam dan jatuh tempo wajib ada | NOT NULL |

## Aturan yang ditegakkan aplikasi (dan alasannya)
- Maksimal 3 pinjaman aktif per akun: hitungan lintas baris tidak bisa jadi constraint biasa. Ditegakkan
  di aplikasi dalam transaksi dengan `lockForUpdate` pada baris akun, supaya dua permintaan bersamaan
  dari akun yang sama tidak sama-sama lolos.
- Lama pinjam 7 hari: dihitung saat baris dibuat.
