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