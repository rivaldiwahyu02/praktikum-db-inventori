# Verifikasi Metadata Database Aktif

**Tahap:** 4.4.8 â€” Verifikasi metadata database aktif (read-only)
**Waktu pemeriksaan:** 4 Desember 2026, 01:35 WIB (Asia/Jakarta)
**Status:** Koneksi dan query metadata berhasil; pemeriksaan ini tidak mengubah database.

## 1. Tujuan dan batas pemeriksaan

Memeriksa database yang benar-benar dipakai oleh koneksi Laravel lokal dan membandingkan metadata aktif dengan `DATABASE_GAP_ANALYSIS.md`, `DATABASE_FINAL_DESIGN.md`, `DATABASE_MIGRATION_PLAN.md`, SQL dump, migration V001â€“V004, serta catatan `DEVELOPMENT_LOG.md`.

Pemeriksaan dibatasi pada koneksi/versi, `SHOW CREATE TABLE`, `SHOW TRIGGERS`/`SHOW CREATE TRIGGER`, `information_schema`, dan query `SELECT` agregat. Tidak ada SQL tulis, migration, seeder, atau perintah Artisan migrasi yang dijalankan. Kredensial tidak dibaca/ditampilkan dalam laporan.

## 2. Koneksi dan identitas database

| Pemeriksaan | Hasil |
|---|---|
| Koneksi Laravel | Berhasil melalui koneksi `mysql` yang dikonfigurasi pada aplikasi. |
| `DATABASE()` | `db_inventori_kolaborasi` |
| `VERSION()` | `10.4.32-MariaDB` |
| `.env` | Tersedia; isi/kredensial tidak ditampilkan. |

## 3. Struktur aktif lima tabel

Struktur berikut dikonfirmasi dari `SHOW CREATE TABLE` dan metadata kolom. Semua lima tabel aktif menggunakan InnoDB, `utf8mb4_general_ci`. Kolom yang tidak menyebut default tercatat tanpa default eksplisit. Tidak ada `created_at`/`updated_at` pada tabel inventori; `transaksi.tanggal` tersedia.

### 3.1 `kategori`

| Kolom | Tipe aktif | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_kategori` | `int(11)` | NO | â€” | PK, auto_increment |
| `nama_kategori` | `varchar(80)` | NO | â€” | UNIQUE |
| `jenis_bahan` | `enum('PRIMER','SEKUNDER')` | NO | `'PRIMER'` | â€” |
| `satuan_basis` | `varchar(30)` | NO | `'Unit'` | â€” |

### 3.2 `pengguna`

| Kolom | Tipe aktif | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_user` | `int(11)` | NO | â€” | PK, auto_increment |
| `nama_lengkap` | `varchar(100)` | NO | â€” | â€” |
| `username` | `varchar(50)` | NO | â€” | UNIQUE |
| `role` | `enum('ADMIN','PETUGAS','MANAJER')` | NO | `'PETUGAS'` | â€” |

Tidak ada kolom password/hash, email, status aktif, `created_at`, atau `updated_at`.

### 3.3 `barang`

| Kolom | Tipe aktif | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_barang` | `int(11)` | NO | â€” | PK, auto_increment |
| `kode_barang` | `varchar(30)` | NO | â€” | UNIQUE |
| `nama_barang` | `varchar(120)` | NO | â€” | â€” |
| `satuan` | `varchar(20)` | NO | `'pcs'` | Teks bebas |
| `id_kategori` | `int(11)` | NO | â€” | FK |
| `harga` | `decimal(12,2)` | NO | `0.00` | â€” |
| `stok_awal` | `int(11)` | NO | `0` | â€” |
| `stok_ditambahkan` | `int(11)` | NO | `0` | â€” |
| `stok_tersedia` | `int(11)` | NO | `0` | â€” |
| `stok_minimum` | `int(11)` | NO | `5` | â€” |

### 3.4 `transaksi`

| Kolom | Tipe aktif | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_transaksi` | `int(11)` | NO | â€” | PK, auto_increment |
| `nomor_transaksi` | `varchar(40)` | NO | â€” | UNIQUE |
| `tanggal` | `datetime` | NO | `current_timestamp()` | â€” |
| `jenis` | `enum('MASUK','KELUAR','PENYESUAIAN')` | NO | â€” | â€” |
| `id_user` | `int(11)` | NO | â€” | FK |
| `keterangan` | `text` | YES | `NULL` | â€” |

### 3.5 `detail_transaksi`

| Kolom | Tipe aktif | Null | Default | Keterangan |
|---|---|---|---|---|
| `id_detail` | `int(11)` | NO | â€” | PK, auto_increment |
| `id_transaksi` | `int(11)` | NO | â€” | FK |
| `id_barang` | `int(11)` | NO | â€” | FK |
| `jumlah` | `int(11)` | NO | â€” | â€” |

## 4. Key, relasi, index, dan constraint

| Tabel/constraint | Kolom/relasi | Aturan aktif |
|---|---|---|
| PK `kategori` | `id_kategori` | Primary key |
| UNIQUE `kategori` | `nama_kategori` | Unique |
| PK `pengguna` | `id_user` | Primary key |
| UNIQUE `pengguna` | `username` | Unique |
| PK `barang` | `id_barang` | Primary key |
| UNIQUE `barang` | `kode_barang` | Unique |
| FK `fk_barang_kategori` | `barang.id_kategori` â†’ `kategori.id_kategori` | UPDATE CASCADE, DELETE RESTRICT |
| PK `transaksi` | `id_transaksi` | Primary key |
| UNIQUE `transaksi` | `nomor_transaksi` | Unique |
| FK `fk_transaksi_user` | `transaksi.id_user` â†’ `pengguna.id_user` | UPDATE CASCADE, DELETE RESTRICT |
| PK `detail_transaksi` | `id_detail` | Primary key |
| FK `fk_detail_barang` | `detail_transaksi.id_barang` â†’ `barang.id_barang` | UPDATE CASCADE, DELETE RESTRICT |
| FK `fk_detail_transaksi` | `detail_transaksi.id_transaksi` â†’ `transaksi.id_transaksi` | UPDATE CASCADE, DELETE CASCADE |

Indeks FK tersedia untuk relasi yang disebut. Tidak ada unique constraint pada pasangan `(id_transaksi,id_barang)`; baris barang berulang dapat disimpan. `SHOW CREATE TABLE` tidak menunjukkan CHECK constraint pada kelima tabel aktif.

## 5. Trigger aktif

`SHOW TRIGGERS` mengembalikan satu trigger pada database ini. `SHOW CREATE TRIGGER` mengonfirmasi definisinya:

| Nama | Event/timing | Tabel | Perilaku stok |
|---|---|---|---|
| `trg_revisi_stok_before_insert` | BEFORE INSERT | `detail_transaksi` | MASUK menambah `barang.stok_ditambahkan` dan `barang.stok_tersedia`; KELUAR memeriksa kecukupan lalu mengurangi `stok_tersedia`; bila kurang, trigger mengeluarkan SQLSTATE `45000`. Tidak ada cabang PENYESUAIAN. |

Variabel lokal trigger `v_jenis` dideklarasikan sebagai `ENUM('MASUK','KELUAR')`, sedangkan kolom sumber `transaksi.jenis` juga mengizinkan PENYESUAIAN. Dampak tepat memasukkan detail PENYESUAIAN melalui trigger perlu diuji pada lingkungan terisolasi sebelum dipakai; tahap ini tidak menjalankan transaksi uji.

Tidak ditemukan nama trigger lain pada database aktif saat pemeriksaan. Trigger aktif ini adalah penulis saldo; Laravel Service **tidak boleh** menulis saldo bersamaan dengannya. Cutover belum dilakukan.

## 6. Tabel pendukung Laravel dan status migration

Pemeriksaan `information_schema.TABLES` untuk `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `migrations` tidak menemukan satu pun tabel tersebut pada schema aktif.

Karena tabel `migrations` tidak ada, tidak ada ledger migration Laravel yang dapat dibaca di database ini. Tidak dijalankan `php artisan migrate:status` atau perintah migration lain. Keberadaan migration scaffold di file aplikasi tidak berarti tabelnya telah dibuat pada database.

## 7. Kondisi data agregat

| Pemeriksaan | Hasil aktif |
|---|---:|
| `kategori` | 18 baris |
| `pengguna` | 4 baris |
| `barang` | 79 baris |
| `transaksi` | 2 baris: 1 MASUK, 1 KELUAR; tidak ada PENYESUAIAN |
| `detail_transaksi` | 27 baris |
| Barang dengan salah satu kolom stok negatif | 0 |
| NULL pada empat kolom stok barang | 0 |
| Pecahan pada empat kolom stok barang | 0 |
| Detail dengan jumlah negatif/NULL/pecahan | 0 / 0 / 0 |
| Orphan barangâ†’kategori | 0 |
| Orphan transaksiâ†’pengguna | 0 |
| Orphan detailâ†’transaksi | 0 |
| Orphan detailâ†’barang | 0 |

Karena tipe aktual semua kuantitas adalah integer, hasil pecahan nol juga konsisten dengan representasi saat ini dan bukan bukti bahwa proses bisnis tidak memerlukan pecahan.

### Rekonsiliasi saldo yang dapat dihitung

Untuk snapshot saat ini, tanpa transaksi PENYESUAIAN, query agregat membandingkan setiap barang dengan rumus pemeriksaan:

```text
stok_tersedia = stok_awal + jumlah detail MASUK - jumlah detail KELUAR
```

Hasil: 79 barang dibandingkan, 0 selisih. `stok_ditambahkan` juga sama dengan agregat jumlah detail MASUK untuk seluruh barang (0 mismatch). Ini hanya mengonfirmasi kesesuaian snapshot terhadap trigger/ledger yang ada; tidak menetapkan semantik bisnis final, tidak membuktikan riwayat lengkap, dan perlu dihitung ulang saat ada adjustment/retur/kompensasi.

## 8. Perbandingan dokumentasi sebelumnya

### TERKONFIRMASI DARI DATABASE AKTIF

- Lima tabel, nama kolom, tipe data, nullability/default, PK, unique, enum dan relasi utama sesuai definisi utama dalam dump dan `DATABASE_GAP_ANALYSIS.md`.
- Seluruh tabel aktual InnoDB. Dump tidak menyebut engine untuk barang/detail, sehingga engine aktif kini terkonfirmasi lebih lengkap daripada dump.
- FK delete rules aktual adalah RESTRICT untuk barangâ†’kategori, penggunaâ†’transaksi dan detailâ†’barang, serta CASCADE untuk transaksiâ†’detail. Ini sesuai V001â€“V002 dan gap analysis yang membedakan dump dari migration.
- CHECK tidak tampil pada `SHOW CREATE TABLE`; hal ini konsisten dengan dump, berbeda dari definisi CHECK pada V001â€“V002.
- Trigger aktif tepat `trg_revisi_stok_before_insert` seperti dump, dan tidak ditemukan trigger V003 `trg_validasi_dan_update_stok` maupun dua nama yang dicoba dihapus V004.
- Jumlah baris utama sama dengan angka yang dicatat pada tahap sebelumnya; FK tidak menghasilkan orphan pada pemeriksaan agregat.
- Autentikasi scaffold tidak memiliki tabel pendukungnya pada schema aktif. Tabel `pengguna` aktif tidak punya password/hash/status akun.

### BERBEDA DARI DOKUMENTASI

- Tidak ditemukan perbedaan struktur inti terhadap dump pada tabel yang diperiksa. Perbedaan engine barang/detail kini diketahui: aktif InnoDB, sedangkan dump tidak menyatakannya.
- `DATABASE_GAP_ANALYSIS.md`, `DATABASE_FINAL_DESIGN.md`, dan `DATABASE_MIGRATION_PLAN.md` sebelumnya menandai metadata live sebagai belum diverifikasi. Pemeriksaan ini menutup kekosongan bukti untuk kondisi pada waktu laporan ini, namun tidak otomatis menyetujui desain/usulan di dokumen tersebut.
- Migration menyatakan CHECK dan aksi delete eksplisit; database aktif tidak menunjukkan CHECK, tetapi aksi FK aktual cocok dengan aturan RESTRICT/CASCADE migration.

### BELUM DAPAT DIVERIFIKASI

- Perilaku trigger untuk jenis PENYESUAIAN pada saat insert detail, termasuk dampak deklarasi enum lokal yang lebih sempit. Tidak ada transaksi uji yang dijalankan.
- Keutuhan historis di luar data/baris yang saat ini ada, maksud bisnis `stok_awal`/`stok_ditambahkan`, kebutuhan skala pecahan, serta perilaku stok terhadap retur/karantina/kompensasi.
- Apakah aplikasi lain, script eksternal, atau operator manual menjadi penulis database di luar jalur yang terlihat dalam repository.
- Status/struktur schema pada masa mendatang; hasil ini hanya snapshot waktu pemeriksaan.

### MEMERLUKAN PERSETUJUAN

- Cutover trigger sebelum Laravel Service menulis stok.
- Presisi final DECIMAL dan aturan satuan.
- Semantik saldo, PENYESUAIAN, retur, kompensasi, status posted, referensi asal, kondisi karantina, dan autentikasi.
- Perubahan FK/status/kolom/tabel yang dirancang pada `DATABASE_FINAL_DESIGN.md`; tidak satu pun diterapkan oleh verifikasi ini.

## 9. Temuan, risiko, dan rekomendasi

1. **Risiko hitung stok ganda â€” tinggi sebelum cutover.** Trigger aktif sudah mengubah saldo ketika detail dimasukkan. Laravel Service belum boleh menambah/mengurangi saldo sampai trigger aktual dihapus terencana dan hanya ada satu writer.
2. **PENYESUAIAN belum ditangani trigger.** Jangan mem-posting jenis tersebut sebelum semantik dan jalur yang akan mengubah saldo diputuskan serta diverifikasi terpisah.
3. **Tidak ada CHECK aktif pada tabel.** Validasi kuantitas/nonnegatif saat ini tidak dilindungi oleh CHECK yang terlihat; aturan aplikasi dan rencana constraint harus ditinjau, tanpa menganggap V001â€“V002 telah diterapkan.
4. **Penghapusan transaksi posted berisiko menghapus detail.** FK aktif transaksiâ†’detail menggunakan DELETE CASCADE. Aplikasi harus melindungi posted dari delete langsung; perubahan FK hanya melalui rencana skema yang disetujui.
5. **Tidak ada autentikasi pengguna inventori.** Tabel `pengguna` tidak memiliki password/status dan tabel pendukung Laravel tidak ada. Login memerlukan desain dan migration yang ditinjau.
6. **Kuantitas belum mendukung pecahan.** Kolom stok dan jumlah masih `INT(11)`; nol pecahan pada agregat tidak mengubah kebutuhan yang telah dikonfirmasi. Presisi final tetap perlu disetujui.
7. Rekonsiliasi saldo saat ini cocok untuk data yang ada, tetapi tidak boleh dijadikan bukti bahwa rumus dan `stok_ditambahkan` final untuk jenis transaksi yang belum ada.

Rekomendasi berikutnya adalah meninjau temuan live ini, menutup keputusan bisnis, lalu menyusun migration additive dan cutover pada salinan/staging yang sudah dipulihkan dari backup. Tidak ada perubahan disarankan untuk dilakukan langsung berdasarkan laporan baca-saja ini.

## 10. Perintah dan query read-only yang dijalankan

- Pengecekan filesystem `Test-Path` untuk `.env`, `artisan`, dan `vendor/autoload.php`; status Git dibaca tanpa staging.
- Percobaan `php artisan tinker --execute` tidak menjalankan query karena PsySH menolak penulisan file history pada direktori profil yang tidak diizinkan. Percobaan PHP awal juga ditolak batas akses socket sandbox; setelah akses query lokal diizinkan, bootstrap PHP Laravel langsung berhasil. Percobaan yang gagal tidak mengubah database.
- PHP CLI mem-bootstrap Laravel dan menjalankan `SELECT DATABASE(), VERSION()`; koneksi sukses dan hasil identitas dicatat di atas.
- `SHOW CREATE TABLE` untuk kelima tabel; `SELECT` dari `information_schema.TABLES`, `COLUMNS`, `TABLE_CONSTRAINTS`, `KEY_COLUMN_USAGE`, dan `REFERENTIAL_CONSTRAINTS`.
- `SHOW TRIGGERS`, `SHOW CREATE TRIGGER` untuk trigger aktif; `SELECT` `information_schema.TABLES` untuk tabel pendukung Laravel.
- `SELECT COUNT(*)` untuk tiap tabel; query agregat SELECT untuk nilai negatif/NULL/pecahan, orphan FK, jenis transaksi, dan rekonsiliasi saldo.

Seluruh query database yang berhasil dijalankan bersifat baca-saja. Tidak ada perintah SQL tulis, migration, seeder, atau perubahan database/aplikasi.
