# Dokumentasi Database Inventori

Dokumen ini merangkum struktur yang tertulis dalam dump `db_inventori_kolaborasi.sql` dan migration V001–V004. Perbedaan sumber tidak digabungkan menjadi satu skema seolah-olah sudah dipastikan. Dump mendeskripsikan lima tabel: `kategori`, `pengguna`, `barang`, `transaksi`, dan `detail_transaksi`.

> **Perlu verifikasi:** Tidak ada koneksi ke database aktual yang diperiksa. Struktur di bawah adalah struktur yang tertulis pada file repository, bukan konfirmasi terhadap database yang sedang berjalan.

## 1. `kategori`

| Kolom | Tipe pada dump revisi | Catatan migration |
|---|---|---|
| `id_kategori` | `INT(11)`, auto-increment | `INT AUTO_INCREMENT PRIMARY KEY` pada V001 |
| `nama_kategori` | `VARCHAR(80) NOT NULL` | Unik pada V001 |
| `jenis_bahan` | `ENUM('PRIMER','SEKUNDER') NOT NULL DEFAULT 'PRIMER'` | Ditambahkan oleh V004 |
| `satuan_basis` | `VARCHAR(30) NOT NULL DEFAULT 'Unit'` | Ditambahkan oleh V004 |

**Primary key:** `id_kategori`. **Unique:** `nama_kategori`. **Foreign key keluar:** tidak ada.

## 2. `pengguna`

| Kolom | Tipe pada dump dan migration |
|---|---|
| `id_user` | `INT(11)`, auto-increment |
| `nama_lengkap` | `VARCHAR(100) NOT NULL` |
| `username` | `VARCHAR(50) NOT NULL` |
| `role` | `ENUM('ADMIN','PETUGAS','MANAJER') NOT NULL DEFAULT 'PETUGAS'` |

**Primary key:** `id_user`. **Unique:** `username`. Tabel ini menjadi induk relasi transaksi.

## 3. `barang`

| Kolom | Tipe pada dump revisi | Catatan migration |
|---|---|---|
| `id_barang` | `INT(11)`, auto-increment | PK pada V001 |
| `kode_barang` | `VARCHAR(30) NOT NULL` | Unik |
| `nama_barang` | `VARCHAR(120) NOT NULL` | — |
| `satuan` | `VARCHAR(20) NOT NULL DEFAULT 'pcs'` | Ditambahkan oleh V004 |
| `id_kategori` | `INT(11) NOT NULL` | FK ke `kategori.id_kategori` |
| `harga` | `DECIMAL(12,2) NOT NULL DEFAULT 0.00` | V001 memiliki `CHECK (harga >= 0)` |
| `stok_awal` | `INT(11) NOT NULL DEFAULT 0` | Ditambahkan oleh V004 |
| `stok_ditambahkan` | `INT(11) NOT NULL DEFAULT 0` | Ditambahkan oleh V004 |
| `stok_tersedia` | `INT(11) NOT NULL DEFAULT 0` | V001 awalnya `stok`; diubah namanya oleh V004 |
| `stok_minimum` | `INT(11) NOT NULL DEFAULT 5` | V001 tidak mendefinisikan `CHECK` khusus untuk kolom ini |

**Primary key:** `id_barang`. **Unique:** `kode_barang`. **Foreign key:** `id_kategori` → `kategori.id_kategori`.

## 4. `transaksi`

| Kolom | Tipe pada dump dan migration |
|---|---|
| `id_transaksi` | `INT(11)`, auto-increment |
| `nomor_transaksi` | `VARCHAR(40) NOT NULL` |
| `tanggal` | `DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `jenis` | `ENUM('MASUK','KELUAR','PENYESUAIAN') NOT NULL` |
| `id_user` | `INT(11) NOT NULL` |
| `keterangan` | `TEXT NULL` |

**Primary key:** `id_transaksi`. **Unique:** `nomor_transaksi`. **Foreign key:** `id_user` → `pengguna.id_user`.

## 5. `detail_transaksi`

| Kolom | Tipe pada dump dan migration |
|---|---|
| `id_detail` | `INT(11)`, auto-increment |
| `id_transaksi` | `INT(11) NOT NULL` |
| `id_barang` | `INT(11) NOT NULL` |
| `jumlah` | `INT(11) NOT NULL` |

**Primary key:** `id_detail`. **Foreign key:** `id_transaksi` → `transaksi.id_transaksi`; `id_barang` → `barang.id_barang`. V002 memiliki `CHECK (jumlah > 0)`.

## Relasi dan kebijakan foreign key

- `kategori` 1—banyak `barang`.
- `pengguna` 1—banyak `transaksi`.
- `transaksi` 1—banyak `detail_transaksi`.
- `barang` 1—banyak `detail_transaksi`.

V001–V002 secara eksplisit menetapkan `ON UPDATE CASCADE`; penghapusan kategori, pengguna, dan barang menggunakan `RESTRICT`, sementara penghapusan transaksi menghapus detail terkait dengan `CASCADE`. Pada dump, `ON UPDATE CASCADE` tertulis untuk semua FK dan `ON DELETE CASCADE` tertulis pada FK detail ke transaksi. Kebijakan `ON DELETE` untuk FK lainnya tidak dicantumkan eksplisit dalam dump.

## Temuan perbedaan dump dan migration

1. **Kolom stok:** V001 membuat `barang.stok`; V004 menggantinya menjadi `stok_tersedia` dan menambah `stok_awal` serta `stok_ditambahkan`. Dump hanya menunjukkan struktur revisi.
2. **Kategori dan satuan:** `jenis_bahan`, `satuan_basis`, dan `barang.satuan` ditambahkan di V004 dan tersedia pada dump.
3. **Tipe kuantitas:** Kolom stok dan `detail_transaksi.jumlah` masih `INT` pada dump revisi. Perubahan ke `DECIMAL` adalah keputusan pengembangan yang belum diterapkan; presisi dan skala perlu diverifikasi.
4. **Constraint CHECK:** V001–V002 mendefinisikan batas harga, stok, dan jumlah. Constraint tersebut tidak terlihat pada definisi tabel dump.
5. **Foreign key:** Migration secara eksplisit menggunakan `ON DELETE RESTRICT` untuk relasi kategori–barang, pengguna–transaksi, dan barang–detail. Dump tidak mencantumkan klausa delete tersebut untuk relasi-relasi itu.
6. **Trigger stok:** V003 membuat `trg_validasi_dan_update_stok`, termasuk logika `PENYESUAIAN`. V004 mencoba menghapus nama trigger yang berbeda (`trg_validasi_stok` dan `before_insert_detail_transaksi`) sebelum membuat `trg_revisi_stok_before_insert`. Dump hanya berisi trigger revisi yang menangani `MASUK` dan `KELUAR`. Keberadaan dan status trigger aktual **perlu verifikasi**.
7. **Skema final migration:** Karena perbedaan nama trigger dan perbedaan definisi tersebut, hasil migration berurutan tidak boleh diasumsikan sama dengan dump tanpa pemeriksaan dan rekonsiliasi.

## Hal yang perlu diverifikasi sebelum implementasi

- Skema dan trigger aktual pada database target.
- Engine dan versi MySQL/MariaDB yang digunakan.
- Apakah constraint `CHECK` benar-benar aktif pada target.
- Presisi dan skala `DECIMAL` untuk stok dan jumlah detail.
- Kebijakan penghapusan yang diinginkan untuk setiap relasi.
- Perilaku yang diinginkan untuk transaksi `PENYESUAIAN` dan saldo awal.
