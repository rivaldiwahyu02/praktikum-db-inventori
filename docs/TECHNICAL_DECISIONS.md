# Keputusan Teknis

Dokumen ini mencatat keputusan dasar untuk pengembangan Sistem Informasi Inventori Kafe berbasis Laravel. Keputusan ini tidak mengubah skema database yang ada.

## 1. Laravel Service menjadi satu-satunya pengelola perubahan stok

**Keputusan:** Perubahan stok dipusatkan pada Laravel Service. Aplikasi tidak akan membagi tanggung jawab perubahan stok antara service dan trigger database.

**Alasan:** Satu jalur pengelolaan membuat aturan transaksi, validasi, dan pencatatan perubahan lebih mudah ditinjau dan diuji. Ini juga mencegah stok dihitung dua kali ketika trigger dan aplikasi sama-sama mengubahnya.

**Dampak terhadap database:** Trigger stok lama perlu diperiksa dan dinonaktifkan secara terencana melalui perubahan skema yang terdokumentasi sebelum Laravel mengambil alih pengelolaan stok. Langkah tersebut belum dilakukan. Foreign key dan constraint database yang masih disepakati tetap perlu dipertahankan dan diverifikasi.

**Dampak terhadap aplikasi:** Operasi masuk, keluar, dan penyesuaian stok perlu melalui service yang sama. Penulisan header transaksi, detail transaksi, dan saldo stok perlu dikelola secara atomik. Perilaku untuk edit, hapus, pembatalan transaksi, serta transaksi bersamaan perlu ditetapkan saat desain layanan.

## 2. Kuantitas barang menggunakan DECIMAL

**Keputusan:** Kuantitas dan perubahan stok direncanakan menggunakan tipe `DECIMAL` agar nilai pecahan dapat disimpan.

**Alasan:** Barang yang diukur dalam kilogram atau liter dapat dicatat dalam pecahan, misalnya sebagian kilogram atau liter. Tipe bilangan bulat pada skema saat ini tidak mewakili kebutuhan tersebut.

**Dampak terhadap database:** Kolom kuantitas terkait—termasuk saldo awal, saldo tersedia, tambahan stok, jumlah detail, dan batas minimum bila semuanya memang menyatakan kuantitas—perlu ditinjau untuk migrasi ke `DECIMAL(p,s)`. Nilai presisi `p` dan skala `s` **belum diputuskan dan perlu verifikasi** berdasarkan rentang serta ketelitian operasional. Harga tetap berupa nilai uang dan tidak otomatis menjadi kuantitas.

**Dampak terhadap aplikasi:** Validasi, form, pemformatan, perhitungan, laporan, dan pengujian harus menerima angka pecahan dengan aturan pembulatan dan pemisah desimal yang ditetapkan. Konversi nilai dari skema lama juga harus direncanakan.

## 3. Lokasi aplikasi Laravel

**Keputusan:** Aplikasi Laravel akan ditempatkan di folder `web/` pada root repository.

**Alasan:** Lokasi terpisah menjaga file aplikasi tetap terorganisasi dan membedakannya dari dokumentasi serta skrip database praktikum yang sudah ada.

**Dampak terhadap repository dan aplikasi:** Struktur standar Laravel, termasuk `composer.json`, akan berada di dalam `web/`. Konfigurasi proyek, instruksi setup, dan perintah pengembangan berikutnya harus menjadikan `web/` sebagai direktori kerja aplikasi. Folder tersebut belum dibuat pada tahap dokumentasi ini.

## Prasyarat sebelum pengalihan pengelolaan stok

Sebelum service Laravel memproses transaksi stok, inventarisasi trigger pada database target harus dilakukan. Nama trigger aktual, isi trigger, engine database, dan kondisi skema target perlu diverifikasi. Rencana perubahan skema harus mencatat trigger yang terdampak, urutan penerapan, langkah validasi, serta cara pemulihan. Trigger tidak boleh dinonaktifkan tanpa perubahan skema yang telah ditinjau dan didokumentasikan.

**Status:** Belum diverifikasi atau diterapkan. Tidak ada trigger atau tabel yang diubah saat penyusunan dokumen ini.

## Hal yang masih perlu verifikasi

- Presisi dan skala `DECIMAL` yang sesuai untuk tiap kuantitas.
- Kolom mana saja yang secara bisnis harus mendukung pecahan.
- Trigger yang benar-benar ada pada database target dan perilakunya.
- Versi Laravel, PHP, serta MySQL/MariaDB yang akan digunakan.
- Aturan pembulatan, konversi satuan, penyesuaian, dan pembatalan transaksi.
