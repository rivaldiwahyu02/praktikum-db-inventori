# Log Pengembangan

## Tahap 1 — Audit repository

**Status: Selesai.** Audit baca-saja repository telah dilakukan.

Temuan penting:

- Repository berisi README dan skrip SQL: migration V001–V004, dump database, query laporan/pengujian, serta seed data.
- Belum ada struktur aplikasi Laravel atau `composer.json` pada root repository.
- Migration V003 dan V004 memiliki potensi ketidaksesuaian nama trigger: V004 tidak menyebut nama trigger yang dibuat V003 dalam perintah `DROP TRIGGER`.
- Dump dan migration berbeda pada struktur stok, trigger, constraint `CHECK`, dan sebagian aturan penghapusan foreign key.
- Seeder menghapus isi tabel dan mengatur ulang `AUTO_INCREMENT`; skrip itu dapat mereset data.
- Audit tidak menjalankan SQL, migration, maupun seeder dan tidak mengubah file atau database.

## Keputusan teknis yang disepakati

1. Laravel Service menjadi satu-satunya pengelola perubahan stok.
2. Kuantitas barang akan mendukung pecahan dengan tipe `DECIMAL`; presisi dan skala masih perlu diverifikasi.
3. Aplikasi Laravel akan ditempatkan pada `web/` di root repository.
4. Trigger stok lama harus diperiksa dan dinonaktifkan secara terencana melalui perubahan skema terdokumentasi sebelum Laravel mengambil alih pengelolaan stok.

## Tahap 2 — Persiapan dokumentasi proyek

**Status saat pencatatan:** Sedang dikerjakan. Dokumen teknis, log ini, dan dokumentasi database sedang disusun.

**Pembaruan penyelesaian:** Tahap 2 selesai setelah ketiga dokumen dimasukkan ke `docs/`. Folder `docs/` dan `BLUEPRINT_STRUKTUR_WEB.md` yang disebutkan sebagai bahan awal tidak ditemukan di repository saat pemeriksaan. Blueprint tidak dibuat atau diubah; ketiadaannya dicatat untuk verifikasi.
