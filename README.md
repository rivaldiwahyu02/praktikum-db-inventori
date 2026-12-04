# Praktikum Database: Sistem Inventori Kafe ☕

Repositori ini berisi tugas praktikum kolaborasi pembuatan database inventori kafe menggunakan MySQL. Proyek ini mendemonstrasikan perancangan skema database, migrasi tabel terurut, pengisian data awal (seeding), dan penerapan Trigger untuk validasi stok otomatis.

## 👥 Tim Kolaborasi
1. *Rivaldi* (Setup Repository, Lead & Master Data)
2. *Hermawan* (Transaksi & Trigger Validasi)
3. *Dzaki* (QA, Testing Skenario Error & Dokumentasi)
4. *Lulu* (Migration Revisi, Data Bahan Baku & Pelaporan)

## 📂 Struktur Direktori
- migrations/: Skrip SQL untuk membuat dan memperbarui tabel, relasi, constraint, dan trigger secara berurutan.
  - V001__create_master_tables.sql
  - V002__create_transaction_tables.sql
  - V003__add_constraints_and_triggers.sql
  - V004__revisi_struktur_stok_dan_kategori.sql
- seeds/: Skrip SQL untuk mengisi data awal (Kategori Primer/Sekunder, Pengguna, 20 Bahan Baku Kafe, dan Riwayat Transaksi).
  - seed_data.sql
- queries/: Skrip SQL untuk pengujian dan pelaporan.
  - laporan_inventori.sql (Query Join status stok & riwayat transaksi)
  - test_scenarios.sql (Pengujian sistem tolak stok minus)

## 🚀 Cara Menjalankan
1. Eksekusi skrip di dalam folder migrations/ secara berurutan (V001, V002, V003, V004) di MySQL / phpMyAdmin.
2. Eksekusi skrip seeds/seed_data.sql untuk memasukkan data bahan baku dan simulasi transaksi kafe.
3. Jalankan skrip di folder queries/ untuk melihat hasil laporan inventori dan membuktikan sistem validasi stok berjalan dengan baik.

---

# 🌐 Pengembangan Website Sistem Inventori Kafe

Selain perancangan database menggunakan MySQL, project ini dikembangkan lebih lanjut menjadi aplikasi web Sistem Inventori Kafe. Aplikasi ini memanfaatkan database yang telah dirancang pada tahap praktikum sebagai dasar pengelolaan data inventori melalui antarmuka web.

## 🎯 Tujuan Pengembangan

Pengembangan aplikasi web bertujuan untuk mempermudah pengelolaan data inventori kafe, mulai dari pengelolaan data master, pencatatan transaksi, hingga pemantauan persediaan barang. Aplikasi dikembangkan dengan mengintegrasikan database MySQL yang telah dibuat sebelumnya dengan sistem backend dan frontend berbasis web.

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| Laravel 13 | Framework backend aplikasi |
| PHP 8.3 | Bahasa pemrograman backend |
| MySQL / MariaDB | Sistem manajemen basis data |
| HTML, CSS, JavaScript | Pengembangan antarmuka web |
| Vite | Pengelolaan aset frontend |
| Node.js & npm | Menjalankan kebutuhan pengembangan frontend |

## ⚙️ Fitur Aplikasi

Aplikasi web dikembangkan dengan beberapa fitur utama:

1. **Autentikasi Pengguna**
   - Login pengguna.
   - Aktivasi akun.
   - Pengelolaan akses berdasarkan peran pengguna.

2. **Manajemen Pengguna**
   - Pengelolaan akun pengguna.
   - Pembagian hak akses berdasarkan peran.

3. **Manajemen Kategori**
   - Pengelolaan kategori barang.
   - Pengelompokan data inventori.

4. **Manajemen Barang**
   - Pengelolaan data barang inventori.
   - Pemantauan informasi dan jumlah stok barang.

5. **Manajemen Transaksi**
   - Pencatatan transaksi inventori.
   - Pengelolaan detail transaksi.
   - Integrasi pencatatan transaksi dengan data stok.

6. **Validasi dan Pengelolaan Stok**
   - Penerapan validasi untuk menjaga konsistensi stok.
   - Pencegahan kondisi stok yang tidak sesuai dengan ketentuan sistem.

## 🏗️ Arsitektur Aplikasi

Aplikasi menggunakan arsitektur berbasis Laravel dengan pembagian tanggung jawab sebagai berikut:

- **Frontend:** Menampilkan halaman aplikasi dan menyediakan interaksi pengguna.
- **Backend:** Memproses permintaan, menjalankan validasi, serta mengelola logika aplikasi.
- **Database:** Menyimpan data pengguna, kategori, barang, transaksi, dan informasi inventori lainnya.

Alur kerja aplikasi secara umum:

`Pengguna → Antarmuka Web → Laravel Backend → Database MySQL/MariaDB`

## 🚀 Menjalankan Aplikasi Web

### Persyaratan

Pastikan perangkat telah memiliki:

- PHP 8.3 atau versi yang sesuai dengan kebutuhan project.
- Composer.
- Node.js dan npm.
- MySQL atau MariaDB.
- Git.

### 1. Clone Repository

```bash
git clone https://github.com/rivaldiwahyu02/praktikum-db-inventori.git
cd praktikum-db-inventori
```

### 2. Masuk ke Direktori Laravel

```bash
cd web
```

### 3. Instalasi Dependensi Backend

```bash
composer install
```

### 4. Instalasi Dependensi Frontend

```bash
npm install
```

### 5. Konfigurasi Environment

Salin file `.env.example` menjadi `.env`, kemudian sesuaikan konfigurasi database dengan MySQL atau MariaDB lokal.

```bash
copy .env.example .env
```

Buat application key:

```bash
php artisan key:generate
```

### 6. Menjalankan Frontend

```bash
npm run dev
```

### 7. Menjalankan Backend

Buka terminal baru, masuk kembali ke direktori `web`, lalu jalankan:

```bash
php artisan serve
```

### 8. Membuka Aplikasi

Akses aplikasi melalui browser:

```text
http://127.0.0.1:8000
```

**Catatan:** Menjalankan aplikasi pada perangkat baru juga memerlukan database lokal dengan struktur dan data yang sesuai dengan aplikasi. File `.env` tidak disertakan dalam repository, sehingga setiap pengguna harus mengatur konfigurasi masing-masing. Jangan menjalankan migrasi Laravel secara sembarangan karena struktur database inventori tidak seluruhnya dikelola melalui migration bawaan Laravel.

## 👥 Kolaborasi Pengembangan

Pengembangan aplikasi web merupakan kelanjutan dari project praktikum database yang dikerjakan secara kolaboratif oleh tim. Pengembangan dilakukan dengan memanfaatkan repository GitHub sebagai tempat penyimpanan source code dan koordinasi perubahan project.

---

**Repository:** https://github.com/rivaldiwahyu02/praktikum-db-inventori
