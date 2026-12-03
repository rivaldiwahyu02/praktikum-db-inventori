# BLUEPRINT STRUKTUR WEBSITE INVENTORI KAFE

**Nama proyek:** Sistem Informasi Inventori Kafe  
**Database:** `db_inventori_kolaborasi`  
**Framework:** Laravel  
**Database engine:** MySQL / MariaDB  
**Frontend:** Laravel Blade + Tailwind CSS  
**Arsitektur:** Monolithic MVC  
**Dokumen:** Blueprint struktur website dan modul aplikasi

---

## 1. Tujuan Pengembangan

Mengembangkan database inventori kafe yang sudah tersedia menjadi aplikasi website yang dapat digunakan untuk mengelola data master, aktivitas barang masuk dan keluar, transaksi, pengguna, serta laporan inventori.

Aplikasi menggunakan database yang sudah ada sebagai dasar pengembangan. Perubahan struktur database hanya dilakukan jika memang diperlukan dan harus dicatat melalui migration Laravel agar perubahan dapat ditinjau dan dikelola bersama.

## 2. Ruang Lingkup Fungsional

Aplikasi mencakup pengelolaan seluruh lima tabel database:

1. `barang`
2. `kategori`
3. `pengguna`
4. `transaksi`
5. `detail_transaksi`

Semua tabel memiliki fungsi CRUD, tetapi operasi penghapusan dan perubahan transaksi dibatasi oleh aturan integritas data dan dampaknya terhadap stok.

### 2.1 Matriks CRUD

| Modul / Tabel | Create | Read | Update | Delete | Ketentuan |
|---|---:|---:|---:|---:|---|
| Barang (`barang`) | Ya | Ya | Ya | Terbatas | Tidak boleh dihapus jika sudah memiliki riwayat transaksi |
| Kategori (`kategori`) | Ya | Ya | Ya | Terbatas | Tidak boleh dihapus jika masih digunakan oleh barang |
| Pengguna (`pengguna`) | Ya | Ya | Ya | Terbatas | Tidak boleh dihapus jika memiliki riwayat transaksi; akun dapat dinonaktifkan |
| Transaksi (`transaksi`) | Ya | Ya | Terbatas | Terbatas | Perubahan/pembatalan harus menjaga konsistensi stok dan riwayat |
| Detail Transaksi (`detail_transaksi`) | Ya | Ya | Ya | Terbatas | Dikelola melalui transaksi induk; perubahan jumlah harus memperhitungkan stok |

**Catatan:** CRUD bukan berarti seluruh data dapat dihapus secara bebas. Riwayat transaksi harus tetap dapat diaudit. Untuk transaksi yang sudah diproses, pendekatan pembatalan/void lebih aman daripada penghapusan permanen.

## 3. Struktur Menu Website

```text
SISTEM INVENTORI KAFE
│
├── Autentikasi
│   ├── Login
│   └── Logout
│
├── Dashboard
│   ├── Ringkasan jumlah barang
│   ├── Ringkasan stok tersedia
│   ├── Peringatan stok minimum
│   ├── Ringkasan barang masuk
│   └── Ringkasan barang keluar
│
├── Master Data
│   ├── Data Barang
│   │   ├── Daftar Barang
│   │   ├── Tambah Barang
│   │   ├── Detail Barang
│   │   ├── Edit Barang
│   │   └── Hapus Barang (sesuai validasi)
│   │
│   ├── Data Kategori
│   │   ├── Daftar Kategori
│   │   ├── Tambah Kategori
│   │   ├── Edit Kategori
│   │   └── Hapus Kategori (sesuai validasi)
│   │
│   └── Data Pengguna
│       ├── Daftar Pengguna
│       ├── Tambah Pengguna
│       ├── Detail Pengguna
│       ├── Edit Pengguna
│       ├── Nonaktifkan Pengguna
│       └── Hapus Pengguna (sesuai validasi)
│
├── Transaksi Inventori
│   ├── Barang Masuk
│   │   ├── Daftar transaksi masuk
│   │   └── Input transaksi masuk
│   │
│   ├── Barang Keluar
│   │   ├── Daftar transaksi keluar
│   │   └── Input transaksi keluar
│   │
│   ├── Penyesuaian Stok
│   │   ├── Daftar penyesuaian
│   │   └── Input penyesuaian
│   │
│   └── Riwayat Transaksi
│       ├── Detail transaksi
│       ├── Edit transaksi (sesuai status/aturan)
│       └── Batalkan transaksi (jika diizinkan)
│
└── Laporan
    ├── Laporan stok saat ini
    ├── Laporan barang masuk
    ├── Laporan barang keluar
    └── Riwayat pergerakan stok
```

## 4. Rancangan Hak Akses

Database saat ini mengenal tiga role: `ADMIN`, `PETUGAS`, dan `MANAJER`.

| Fitur | ADMIN | PETUGAS | MANAJER |
|---|---:|---:|---:|
| Melihat dashboard | Ya | Ya | Ya |
| Mengelola barang | Ya | Lihat | Lihat |
| Mengelola kategori | Ya | Lihat | Lihat |
| Mengelola pengguna | Ya | Tidak | Tidak |
| Membuat transaksi masuk/keluar | Ya | Ya | Tidak |
| Melihat riwayat transaksi | Ya | Ya | Ya |
| Mengubah/membatalkan transaksi | Ya, dengan validasi | Terbatas | Tidak |
| Melihat laporan | Ya | Terbatas | Ya |

Matriks ini merupakan rancangan awal. Hak akses akhir perlu disepakati oleh tim sebelum implementasi.

## 5. Arsitektur Teknologi

| Lapisan | Teknologi | Tanggung jawab |
|---|---|---|
| Presentation | Blade, HTML, Tailwind CSS, JavaScript | Halaman, form, tabel, navigasi, interaksi |
| Application | Laravel | Routing, validasi, autentikasi, otorisasi, alur bisnis |
| Business logic | Service classes / Actions | Proses transaksi dan perhitungan stok |
| Data access | Eloquent ORM | Akses dan relasi database |
| Database | MySQL / MariaDB | Penyimpanan data inventori |
| Version control | Git dan GitHub | Kolaborasi, review, riwayat perubahan |

### 5.1 Pola Arsitektur

Aplikasi menggunakan pola MVC:

- **Model:** merepresentasikan tabel dan relasi database.
- **View:** menampilkan halaman melalui Blade.
- **Controller:** menerima request dan mengatur alur aplikasi.
- **Service:** menangani logika bisnis yang perlu konsisten, khususnya transaksi stok.

Controller sebaiknya tidak menampung seluruh logika perhitungan stok. Proses transaksi ditempatkan pada service agar dapat diuji dan digunakan kembali.

## 6. Pemetaan Database ke Model Laravel

| Tabel | Model Laravel | Primary key | Konfigurasi khusus |
|---|---|---|---|
| `barang` | `Barang` | `id_barang` | `timestamps` nonaktif jika kolom waktu belum tersedia |
| `kategori` | `Kategori` | `id_kategori` | `timestamps` nonaktif jika kolom waktu belum tersedia |
| `pengguna` | `Pengguna` | `id_user` | `timestamps` nonaktif jika kolom waktu belum tersedia |
| `transaksi` | `Transaksi` | `id_transaksi` | `timestamps` nonaktif jika kolom waktu belum tersedia |
| `detail_transaksi` | `DetailTransaksi` | `id_detail` | `timestamps` nonaktif jika kolom waktu belum tersedia |

Karena nama tabel dan primary key tidak sepenuhnya mengikuti konvensi default Laravel, setiap model harus mendefinisikan nama tabel dan primary key secara eksplisit. Periksa juga tipe data primary key dan foreign key agar konfigurasi model sesuai dengan skema aktual.

### 6.1 Relasi Model

- `Kategori` memiliki banyak `Barang`.
- `Barang` dimiliki oleh satu `Kategori`.
- `Pengguna` memiliki banyak `Transaksi`.
- `Transaksi` memiliki banyak `DetailTransaksi`.
- `DetailTransaksi` dimiliki oleh satu `Transaksi`.
- `Barang` memiliki banyak `DetailTransaksi`.
- `DetailTransaksi` mengacu pada satu `Barang`.

## 7. Rancangan Struktur Folder Laravel

```text
inventori-kafe/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   ├── DashboardController.php
│   │   │   ├── BarangController.php
│   │   │   ├── KategoriController.php
│   │   │   ├── PenggunaController.php
│   │   │   ├── TransaksiController.php
│   │   │   └── LaporanController.php
│   │   └── Middleware/
│   │
│   ├── Models/
│   │   ├── Barang.php
│   │   ├── Kategori.php
│   │   ├── Pengguna.php
│   │   ├── Transaksi.php
│   │   └── DetailTransaksi.php
│   │
│   └── Services/
│       └── Inventori/
│           └── StokService.php
│
├── database/
│   ├── migrations/
│   └── seeders/
│
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   ├── components/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── barang/
│   │   ├── kategori/
│   │   ├── pengguna/
│   │   ├── transaksi/
│   │   └── laporan/
│   ├── css/
│   └── js/
│
├── routes/
│   └── web.php
│
├── tests/
│   ├── Feature/
│   └── Unit/
│
├── docs/
│   └── BLUEPRINT_STRUKTUR_WEB.md
│
├── .env
└── README.md
```

Struktur ini adalah target pengorganisasian kode, bukan daftar file yang harus dibuat sekaligus. Laravel akan menghasilkan sebagian besar struktur dasar melalui perintah instalasi.

## 8. Aturan Bisnis dan Integritas Stok

1. Barang masuk menambah stok barang.
2. Barang keluar mengurangi stok barang.
3. Barang keluar tidak boleh membuat stok menjadi negatif.
4. Penyesuaian stok harus memiliki keterangan dan pengguna yang melakukan.
5. Setiap transaksi memiliki satu atau lebih detail transaksi sesuai aturan aplikasi.
6. Perubahan atau pembatalan transaksi harus memperhitungkan dampak stok secara atomik.
7. Gunakan database transaction (`DB::transaction`) untuk menyimpan header transaksi, detail transaksi, dan perubahan stok sebagai satu kesatuan.
8. Validasi foreign key dan relasi sebelum mengubah atau menghapus data master.
9. Simpan jejak pembatalan/perubahan transaksi bila diperlukan untuk audit.

### 8.1 Perhatian Khusus: Trigger Stok

Dump database yang tersedia memiliki trigger `trg_revisi_stok_before_insert` pada `detail_transaksi` yang memperbarui stok untuk transaksi `MASUK` dan `KELUAR`.

Sebelum membuat `StokService`, tim harus memeriksa definisi trigger yang benar-benar terpasang pada database lokal. Pilih satu mekanisme utama untuk memperbarui stok:

- **Opsi A:** trigger database menjadi pengelola perubahan stok; aplikasi hanya memasukkan transaksi dan detail.
- **Opsi B:** Laravel service menjadi pengelola perubahan stok; trigger terkait dinonaktifkan/dihapus melalui perubahan skema yang disetujui dan terdokumentasi.

Jangan menjalankan trigger dan logika Laravel yang sama-sama menambah/mengurangi stok karena dapat menyebabkan stok berubah dua kali. Perhatikan pula bahwa trigger saat ini mungkin hanya menangani `INSERT`; alur `UPDATE`, `DELETE`, dan pembatalan harus dirancang serta diuji secara eksplisit.

## 9. Autentikasi dan Keamanan

Tabel `pengguna` pada skema yang telah ditinjau belum memiliki kolom password. Karena itu, login Laravel belum dapat langsung menggunakan tabel tersebut tanpa penyesuaian.

Sebelum implementasi autentikasi, tentukan salah satu pendekatan:

1. Menambahkan kolom password yang disimpan menggunakan hashing Laravel serta kolom pendukung yang dibutuhkan; atau
2. Membuat tabel autentikasi terpisah yang terhubung ke `pengguna`.

Jangan menyimpan password dalam bentuk teks biasa. Terapkan validasi server-side, middleware autentikasi, otorisasi berdasarkan role, CSRF protection, dan pembatasan akses untuk operasi sensitif.

## 10. Konfigurasi Koneksi Database

Contoh konfigurasi `.env` untuk pengembangan lokal XAMPP. Sesuaikan nama database, username, password, host, dan port dengan konfigurasi lokal:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_inventori_kolaborasi
DB_USERNAME=root
DB_PASSWORD=
```

Jangan mengunggah file `.env` ke GitHub. Pastikan `.env` masuk ke `.gitignore`; bagikan contoh konfigurasi melalui `.env.example` tanpa kredensial pribadi.

## 11. Strategi Integrasi Database yang Sudah Ada

1. Pastikan database `db_inventori_kolaborasi` sudah diimpor dan dapat diakses melalui phpMyAdmin.
2. Periksa struktur tabel, primary key, foreign key, indeks, enum, dan trigger.
3. Buat proyek Laravel dan konfigurasi koneksi `.env`.
4. Buat model Eloquent sesuai nama tabel dan primary key aktual.
5. Uji koneksi serta operasi baca terlebih dahulu.
6. Implementasikan CRUD master data.
7. Implementasikan transaksi dengan satu mekanisme pengelolaan stok yang dipilih.
8. Tambahkan autentikasi dan otorisasi.
9. Implementasikan dashboard dan laporan.
10. Tambahkan pengujian untuk skenario normal dan skenario gagal.

**Penting:** jangan menjalankan seluruh migration V001–V004 atau `seeds/seed_data.sql` di atas database yang sudah diimpor tanpa memeriksa dampaknya. Migration tersebut merupakan rangkaian pembentukan/perubahan skema, sedangkan seed dapat menghapus data yang sudah ada. Buat backup sebelum perubahan skema atau data.

## 12. Tahapan Pengembangan

| Tahap | Pekerjaan | Hasil |
|---|---|---|
| 1 | Audit database dan trigger | Catatan skema dan keputusan pengelolaan stok |
| 2 | Inisialisasi Laravel dan koneksi DB | Laravel terhubung ke MariaDB |
| 3 | Model dan relasi | Lima model dan relasi teruji |
| 4 | Layout dan autentikasi | Kerangka UI dan login |
| 5 | CRUD kategori, barang, pengguna | Modul master data |
| 6 | Transaksi masuk, keluar, penyesuaian | Proses inventori dan stok konsisten |
| 7 | Riwayat dan detail transaksi | Riwayat transaksi dapat ditelusuri |
| 8 | Dashboard dan laporan | Informasi inventori |
| 9 | Pengujian dan dokumentasi | Aplikasi siap ditinjau |

## 13. Strategi Git dan Kolaborasi

- `main` menjadi branch stabil.
- Setiap anggota mengerjakan fitur pada branch masing-masing.
- Buat branch fitur dengan nama yang jelas, misalnya `feature/crud-barang` atau `feature/transaksi-masuk`.
- Commit perubahan kecil dengan pesan yang menjelaskan isi perubahan.
- Push ke branch masing-masing.
- Gabungkan perubahan ke `main` melalui Pull Request setelah ditinjau.
- Jangan commit `.env`, password, token, atau data sensitif.
- Hindari mengedit file yang sama secara bersamaan tanpa koordinasi.

Contoh alur:

```bash
git checkout -b feature/crud-barang
git add .
git commit -m "feat: add barang CRUD module"
git push -u origin feature/crud-barang
```

## 14. Kriteria Keberhasilan

- Laravel dapat terhubung ke database yang sudah ada.
- Seluruh lima tabel dapat ditampilkan dan dikelola melalui modul yang sesuai.
- Validasi mencegah penghapusan data master yang masih direferensikan.
- Transaksi masuk dan keluar memperbarui stok tepat satu kali.
- Stok tidak dapat menjadi negatif melalui transaksi keluar.
- Hak akses diterapkan berdasarkan role.
- Dashboard dan laporan menampilkan data aktual dari database.
- Perubahan kode dan skema terdokumentasi serta dapat ditinjau melalui GitHub.

## 15. Keputusan yang Harus Disepakati Sebelum Implementasi

- Mekanisme pembaruan stok: trigger database atau Laravel service.
- Desain autentikasi karena tabel `pengguna` belum memiliki password.
- Hak akses final ADMIN, PETUGAS, dan MANAJER.
- Apakah transaksi yang telah disimpan boleh diedit, atau hanya dapat dibatalkan melalui proses koreksi.
- Apakah perlu kolom status, waktu dibuat/diubah, dan jejak audit tambahan.

---

**Status dokumen:** Blueprint awal untuk disepakati tim sebelum implementasi.  
**Prinsip utama:** gunakan database yang sudah tersedia sebagai dasar, jaga konsistensi stok, dan dokumentasikan setiap perubahan skema.
