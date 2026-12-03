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

**Status: Selesai.** Dokumentasi teknis, dokumentasi database, log pengembangan, dan blueprint telah disiapkan.

File blueprint `docs/BLUEPRINT_STRUKTUR_WEB_INVENTORI.md` ditambahkan secara manual. Keempat dokumen tersebut telah dimasukkan ke commit `docs: add project blueprint and technical documentation`, lalu commit telah di-push ke `origin/main`.

## Tahap 3 — Instalasi Laravel dan verifikasi koneksi

**Status: Selesai.** Laravel Framework 13.45.0 berhasil diinstal pada folder `web/`.

Lingkungan yang digunakan:

- PHP 8.3.4
- Composer 2.10.3
- Node.js 24.14.1
- npm 11.11.0

Konfigurasi koneksi ke MariaDB berhasil diuji. Database `db_inventori_kolaborasi` berhasil dibaca. Pada tahap ini tidak ada migration atau perubahan struktur database yang dijalankan.

## Tahap 4.1 — Audit skema database untuk Eloquent

**Status: Selesai.** Lima tabel (`kategori`, `pengguna`, `barang`, `transaksi`, dan `detail_transaksi`) beserta relasi antar tabel diaudit dari metadata database aktual.

Trigger `trg_revisi_stok_before_insert` terdeteksi aktif pada `detail_transaksi` untuk `BEFORE INSERT`. Audit mengidentifikasi risiko penghitungan stok ganda apabila Laravel Service dan trigger sama-sama memperbarui stok. Tidak ada tabel atau trigger yang diubah.

## Tahap 4.2 — Implementasi model Eloquent

**Status: Selesai.** Lima model Eloquent dibuat untuk tabel `barang`, `kategori`, `pengguna`, `transaksi`, dan `detail_transaksi`.

Seluruh relasi Eloquent diuji dengan membaca contoh data yang tersedia. Cast `tanggal` pada model `Transaksi` berhasil diuji dan menghasilkan objek Carbon. Pemeriksaan data dan relasi database dilakukan secara baca-saja; tidak ada migration atau seeder yang dijalankan.

## Tahap 4.3 — Audit dan desain pengelolaan stok

**Status: Selesai.** Audit dan dokumen desain pengelolaan stok telah disetujui sebagai baseline arsitektur.

- Audit baca-saja mengonfirmasi trigger aktif `trg_revisi_stok_before_insert` pada `BEFORE INSERT` tabel `detail_transaksi`. Trigger mengubah saldo untuk transaksi `MASUK` dan `KELUAR`; trigger ini tidak menangani `PENYESUAIAN`.
- Tipe aktual `barang.stok_awal`, `stok_ditambahkan`, `stok_tersedia`, `stok_minimum`, dan `detail_transaksi.jumlah` masih `INT(11)`.
- Laravel Service ditetapkan sebagai satu-satunya pengelola perubahan saldo agar tidak terjadi penghitungan stok ganda.
- Rancangan posting memakai database transaction yang atomik, row locking pada barang yang terdampak, serta idempotensi: nomor transaksi unik dilengkapi pemeriksaan payload saat request dikirim ulang.
- Transaksi yang sudah diposting tidak boleh diedit atau dihapus langsung. Koreksi dilakukan melalui transaksi kompensasi dengan jejak audit.
- Cutover direncanakan menggunakan `DROP TRIGGER` terhadap trigger aktual setelah backup, penghentian seluruh jalur tulis stok, dan verifikasi. Tidak ada cutover yang dilakukan pada tahap desain.
- Baseline desain: `docs/STOCK_MANAGEMENT_DESIGN.md`.

**Masih pending:** Presisi dan skala `DECIMAL`, semantik `PENYESUAIAN`, makna operasional kolom saldo/agregat, serta beberapa keputusan operasional dan detail mekanisme cutover masih memerlukan persetujuan sebelum implementasi.

## Tahap 4.4.1 — Audit kuantitas dan satuan barang

**Status: Selesai.** Audit baca-saja mencakup 79 barang dan 27 detail transaksi serta menemukan 10 variasi satuan. Satuan `kg` digunakan oleh 24 barang dan `liter` oleh 18 barang.

- Seluruh kolom kuantitas yang diperiksa masih menggunakan `INT(11)`. Data historis tidak mengandung pecahan dan tidak ditemukan nilai negatif.
- Rekonsiliasi data transaksi yang diperiksa tidak menemukan selisih.
- Ditemukan potensi ketidaksesuaian kategori dan satuan pada Garam Dapur.
- Kebutuhan kuantitas pecahan masih perlu dikonfirmasi berdasarkan proses operasional. Presisi final `DECIMAL` belum ditentukan.
- Laporan audit: `docs/QUANTITY_AND_UNIT_AUDIT.md`.

## Tahap 4.4.2 — Finalisasi aturan kuantitas dan presisi desimal

**Status: Selesai untuk rekomendasi; menunggu konfirmasi keputusan.** Berdasarkan audit kuantitas dan konfirmasi bahwa pecahan dibutuhkan terutama untuk `kg` dan `liter`, dokumen `docs/QUANTITY_RULES.md` disusun sebagai dasar peninjauan.

- Satuan `kg` dan `liter` direkomendasikan menerima pecahan sampai 3 angka desimal; satuan diskret (`pack`, `pcs`, `roll`, `unit`, `tabung`, `botol`, `box`, `kaleng`) direkomendasikan menerima bilangan bulat dengan validasi aplikasi.
- Rekomendasi awal adalah `DECIMAL(12,3)` secara konsisten untuk `barang.stok_awal`, `stok_ditambahkan`, `stok_tersedia`, `stok_minimum`, dan `detail_transaksi.jumlah`. Ini belum menjadi keputusan final dan tidak mengubah skema.
- Dampak pada transaksi masuk, keluar, penyesuaian, saldo minimum, dan validasi didokumentasikan. Semantik `PENYESUAIAN`, batas maksimum, presisi final, aturan pembulatan, dan beberapa aturan operasional tetap menunggu konfirmasi.
- Tidak ada database, migration, trigger, model, atau kode aplikasi yang diubah.

## Tahap 4.4.3 — Perancangan aturan satuan kemasan dan konversi kapasitas

**Status: Selesai untuk rancangan konseptual; keputusan operasional menunggu konfirmasi.** Dokumen `docs/PACKAGING_AND_UNIT_CONVERSION.md` disusun untuk membedakan satuan stok dari kapasitas isi barang.

- Rancangan membedakan barang bersatuan langsung (misalnya tepung dalam kg, susu curah dalam liter, dan telur dalam pcs) dari barang berbasis kemasan (misalnya galon, tabung LPG, dan botol minyak).
- Total kapasitas isi dihitung sebagai jumlah kemasan dikali kapasitas per kemasan. Angka contoh kapasitas harus diverifikasi dari spesifikasi barang; contoh LPG 3 kg merujuk pada berat bersih isi gas, bukan berat tabung.
- Stok kemasan direkomendasikan berupa bilangan bulat. Kapasitas isi dapat menggunakan `DECIMAL` dengan presisi yang masih menunggu keputusan. Pemakaian sebagian isi tidak otomatis mengurangi jumlah kemasan; pencatatan isi parsial merupakan fitur terpisah.
- Atribut data yang diusulkan bersifat konseptual, bukan perubahan skema. Kewajiban kapasitas, varian kemasan, penanganan kemasan terbuka, konversi otomatis, dan sumber spesifikasi masih pending.
- Tidak ada database, migration, trigger, model, data barang, atau kode aplikasi yang diubah.

## Tahap 4.4.4 — Analisis kebijakan pengelolaan barang kemasan

**Status: Selesai untuk analisis dan rekomendasi; keputusan operasional menunggu persetujuan.** Dokumen `docs/PACKAGING_POLICY_DECISIONS.md` menganalisis variasi ukuran, kemasan terbuka, konversi, perubahan kapasitas, kewajiban kapasitas, dan transisi data barang lama.

- Direkomendasikan kode barang berbeda untuk varian ukuran kemasan yang dapat memiliki saldo/transaksi sendiri, dan penyimpanan versi atau snapshot kapasitas agar histori tidak berubah.
- Jumlah wadah yang sudah dibuka tetap dihitung sebagai wadah; kapasitas nominal tidak dianggap sebagai sisa isi aktual. Pelacakan isi parsial memerlukan fitur terpisah.
- Konversi otomatis direkomendasikan hanya sebagai informasi turunan pada spesifikasi terverifikasi dan satuan yang kompatibel; konversi untuk posting stok masih menunggu persetujuan.
- Kapasitas direkomendasikan wajib bila dipakai untuk konversi/laporan isi, dan dapat kosong bila belum diketahui serta fitur konversi diblokir. Transisi barang lama harus mempertahankan saldo dan semantik sampai dipetakan serta direkonsiliasi.
- Keputusan kode varian, aturan kemasan terbuka, kapasitas wajib, versi/snapshot, konversi otomatis, sumber spesifikasi, dan kebijakan `DECIMAL` masih pending.
- Tidak ada database, migration, trigger, model, data barang, atau kode aplikasi yang diubah.

## Tahap 4.4.5 — Finalisasi kebijakan stok dan transaksi

**Status: Selesai untuk rekomendasi; keputusan bisnis menunggu konfirmasi.** Dokumen `docs/STOCK_AND_TRANSACTION_POLICIES.md` merangkum definisi stok tersedia, alur masuk/keluar, penyesuaian, koreksi/pembatalan, idempotensi, dan pengamanan konkurensi.

- Stok tersedia direkomendasikan sebagai saldo tercatat dalam satuan stok barang yang dapat dikeluarkan; jumlah wadah, kapasitas nominal, dan sisa isi aktual dibedakan.
- Jumlah transaksi harus positif dan sesuai satuan; detail barang berulang divalidasi dengan jumlah agregat. MASUK menambah dan KELUAR mengurangi saldo secara atomik setelah cek kecukupan.
- Untuk stock opname, saldo fisik akhir direkomendasikan sebagai input dan delta dihitung dari saldo terkunci; semantik final `PENYESUAIAN` masih pending.
- Transaksi posted tetap tidak boleh diedit/dihapus. Koreksi/pembatalan direkomendasikan melalui transaksi kompensasi dengan jejak audit dan idempotensi nomor transaksi plus kesamaan payload.
- Database transaction, `lockForUpdate`, urutan lock konsisten, dan Laravel Service sebagai satu-satunya penulis saldo setelah cutover trigger tetap menjadi rekomendasi arsitektur.
- Makna kolom saldo, status/void, detail audit, aturan detail duplikat, reservasi/blokir, presisi final, dan rencana operasional cutover masih memerlukan persetujuan.
- Tidak ada database, migration, trigger, model, data barang/transaksi, atau kode aplikasi yang diubah.

## Tahap 4.4.6.1 — Finalisasi konsep dan makna kolom saldo barang

**Status: Selesai untuk analisis dan rekomendasi; keputusan bisnis menunggu persetujuan.** Dokumen `docs/STOCK_BALANCE_SEMANTICS.md` menelaah `stok_awal`, `stok_ditambahkan`, `stok_tersedia`, dan `stok_minimum` berdasarkan dokumentasi skema serta audit yang tersedia.

- `stok_awal` direkomendasikan sebagai baseline bertanggal; `stok_tersedia` sebagai saldo operasional/cache yang direkonsiliasi terhadap baseline dan pergerakan; `stok_minimum` sebagai ambang restock yang terpisah dari saldo.
- `stok_ditambahkan` direkomendasikan tidak menjadi komponen rumus saldo. Akumulasi masuk sebaiknya dihitung dari riwayat transaksi; kolom tidak dihapus atau diubah pada tahap ini.
- Contoh tepung menunjukkan saldo 10 kg + 5 kg masuk - 3 kg keluar = 12 kg, lalu penyesuaian hasil hitung 11,5 kg menghasilkan delta -0,5 kg. Agregat 5 kg masuk tidak ditambahkan lagi ke saldo tersedia.
- Dampak MASUK, KELUAR, PENYESUAIAN, retur, dan kompensasi dijelaskan; definisi final beberapa arus dan agregat masih pending.
- Makna/tanggal `stok_awal`, fungsi atau deprekasi `stok_ditambahkan`, rumus resmi saldo, retur, reservasi, stok minimum, penyimpanan cache, dan presisi `DECIMAL` memerlukan persetujuan.
- Tidak ada database, migration, trigger, model, data barang/transaksi, atau kode aplikasi yang diubah.

## Tahap 4.4.6.2 — Finalisasi semantik PENYESUAIAN stok

**Status: Selesai untuk analisis dan rekomendasi; semantik bisnis menunggu konfirmasi.** Dokumen `docs/STOCK_ADJUSTMENT_SEMANTICS.md` menganalisis stock opname dengan jumlah fisik aktual sebagai input dan delta sistem sebagai hasil perhitungan.

- Rekomendasi membedakan penyesuaian positif, negatif, dan nol; jumlah fisik harus nonnegatif, sedangkan delta dihitung dari jumlah fisik dikurangi saldo terkunci.
- `stok_tersedia` direkomendasikan diperbarui satu kali ke target fisik (atau secara ekuivalen dengan delta, bukan keduanya). `stok_awal`, `stok_ditambahkan`, dan `stok_minimum` tidak berubah otomatis.
- Informasi audit yang tersedia pada header/detail dibedakan dari saldo sebelum, delta, saldo sesudah, cut-off hitung, alasan terstruktur, dan referensi koreksi yang memerlukan pengembangan lanjutan.
- Dicatat perhatian kompatibilitas: V002 mendefinisikan `CHECK (jumlah > 0)`, dump tidak menampilkan constraint tersebut, dan trigger revisi yang diaudit tidak menangani `PENYESUAIAN`; target nol atau delta bertanda memerlukan verifikasi serta desain terpisah.
- Kebijakan delta nol, prosedur cut-off, alasan/otorisasi, representasi audit, presisi kuantitas, dan perilaku constraint aktual masih menunggu konfirmasi.
- Tidak ada kode Laravel, migration, database, trigger, model, atau data barang/transaksi yang diubah.

## Tahap 4.4.6.3 — Analisis kebijakan retur dan transaksi kompensasi

**Status: Selesai untuk analisis dan rekomendasi; keputusan bisnis menunggu konfirmasi.** Dokumen `docs/RETURNS_AND_COMPENSATION_POLICY.md` menganalisis retur dari transaksi `KELUAR`, retur kepada pemasok dari `MASUK`, serta kompensasi penuh dan sebagian.

- Retur pemakai direkomendasikan merujuk transaksi `KELUAR` asal; hanya barang yang diperiksa dan layak yang dapat menambah stok tersedia. Barang rusak/karantina tidak otomatis menambah saldo yang dapat dikeluarkan.
- Retur pemasok direkomendasikan merujuk penerimaan `MASUK`, dibatasi kuantitas asal yang masih memenuhi syarat, dan mengurangi stok yang benar-benar dikirim kembali.
- Transaksi posted tetap dipertahankan. Koreksi direkomendasikan sebagai transaksi kompensasi baru yang merujuk asal dan alasan; contoh koreksi dapat memakai kompensasi selisih atau pembalikan penuh lalu transaksi pengganti, tetapi satu pola harus dipilih agar saldo tidak berganda.
- Audit membedakan field header/detail yang terdokumentasi dari kebutuhan referensi asal, kondisi barang, status, alasan terstruktur, dan kuantitas kumulatif. Idempotensi payload, database transaction, dan `lockForUpdate` direkomendasikan untuk mencegah posting ulang serta benturan bersamaan.
- Semantik saldo retur/kompensasi, jenis transaksi dan skema referensi, kondisi karantina, batas kelayakan retur, pola koreksi, presisi kuantitas, dan prosedur cutover masih pending.
- Tidak ada kode Laravel, database, data, migration, trigger, model, atau dokumen kebijakan sebelumnya yang diubah.

## Tahap 4.4.6.4 — Database gap analysis

**Status: Selesai untuk audit berkas dan rekomendasi; perubahan skema dan keputusan bisnis belum disetujui.** Dokumen `docs/DATABASE_GAP_ANALYSIS.md` membandingkan SQL dump, migration praktikum, model Laravel, scaffold, blueprint, dan kebijakan inventori.

- Dump mencantumkan lima tabel inti, relasi FK, unique key, enum role/jenis, serta trigger `trg_revisi_stok_before_insert`; kuantitas saldo/detail masih `INT(11)`. Dump tidak menampilkan CHECK yang dicantumkan V001–V002.
- Perbedaan riwayat trigger V003/V004 dengan dump dicatat; metadata database aktif perlu diverifikasi sebelum cutover. Tahap ini mengaudit berkas dan tidak melakukan introspeksi live.
- Lima model Eloquent tersedia. Autentikasi scaffold masih memakai `User`/tabel `users`, sedangkan tabel `pengguna` tidak memiliki password/hash atau status akun.
- Status posting, referensi asal retur/kompensasi, kondisi/karantina, autentikasi, audit terstruktur, kuantitas DECIMAL, dan kebutuhan laporan diklasifikasikan menurut prioritas fitur.
- `DECIMAL(12,3)` tetap rekomendasi belum final; kapasitas kemasan dan harga historis hanya diperlukan bila fitur terkait disetujui.
- Tidak ada database, migration, trigger, model, data, konfigurasi, atau kode aplikasi yang diubah; tidak ada SQL, migration, atau seeder yang dijalankan.

## Tahap 4.4.7 — Finalisasi desain database inventori

**Status: Selesai sebagai rancangan untuk ditinjau; keputusan bisnis dan perubahan skema belum disetujui atau diterapkan.** Dokumen `docs/DATABASE_FINAL_DESIGN.md` menyusun data dictionary dan ERD konseptual; `docs/DATABASE_MIGRATION_PLAN.md` mencatat persiapan, validasi, cutover, serta pemulihan.

- Rancangan mempertahankan lima tabel existing, mengusulkan integrasi Laravel Authentication ke `pengguna`, dan memperlakukan detail posted sebagai ledger dengan arah pergerakan eksplisit. Status posted, relasi sumber, audit stock opname, dan katalog satuan ditandai menurut prioritas/persetujuan.
- Dicatat konflik dump–migration terkait CHECK, foreign key delete actions, engine, dan trigger V003/V004; kondisi database aktif belum diverifikasi ulang pada tahap ini.
- `DECIMAL(12,3)` tetap provisional. Retur/kompensasi, penyesuaian, autentikasi, kemasan dan atribut audit tambahan hanya menjadi rekomendasi sesuai keputusan bisnis pending.
- Rencana migrasi mensyaratkan backup yang teruji, inspeksi target, stop-write, cutover `DROP TRIGGER` terhadap trigger aktual yang diverifikasi, rekonsiliasi saldo, serta pemulihan yang tidak mengaktifkan dua penulis bersamaan.
- Tidak ada database, dump, migration, trigger, model, data, konfigurasi, atau kode aplikasi yang diubah; tidak ada SQL, migration, atau seeder yang dijalankan.

## Tahap 4.4.8 — Verifikasi metadata database aktif

**Status: Selesai; pemeriksaan read-only berhasil pada MariaDB aktif.** Laravel terhubung ke `db_inventori_kolaborasi` pada MariaDB `10.4.32-MariaDB`. Hasil rinci dicatat di `docs/DATABASE_LIVE_VERIFICATION.md`.

- Metadata aktif mengonfirmasi lima tabel menggunakan InnoDB; tipe kuantitas tetap `INT(11)`, tidak ada CHECK pada `SHOW CREATE TABLE`, dan aksi FK aktif meliputi RESTRICT serta CASCADE sesuai rincian laporan.
- Satu trigger aktif `trg_revisi_stok_before_insert` mengubah saldo untuk MASUK/KELUAR; tidak ada trigger lain yang ditemukan. Cutover belum dilakukan.
- Data: kategori 18, pengguna 4, barang 79, transaksi 2, detail_transaksi 27; tidak ditemukan kuantitas negatif/NULL/pecahan atau orphan FK. Rekonsiliasi snapshot stok_awal + MASUK - KELUAR cocok pada 79 barang; stok_ditambahkan cocok dengan agregat MASUK.
- Tabel pendukung Laravel yang diperiksa, termasuk `migrations`, belum tersedia pada schema aktif. Pemeriksaan live ini memperjelas temuan gap analysis, tetapi tidak menyetujui perubahan skema atau keputusan bisnis.
- Tidak ada database, aplikasi, migration, seeder, trigger, data, model, konfigurasi, atau kode yang diubah; tidak ada query tulis yang dijalankan.

## Fase 2 — Finalisasi dan implementasi desain database inventori

**Status: rancangan dan artefak manual selesai untuk review; belum diterapkan ke database atau aplikasi.** Addendum desain final terdapat pada `docs/DATABASE_FINAL_DESIGN.md` dan `docs/DATABASE_MIGRATION_PLAN.md`; draft SQL bernomor 001–008 berada di `web/database/manual_migrations/`.

- Baseline kuantitas teknis yang direkomendasikan adalah `DECIMAL(12,3)` secara konsisten untuk saldo barang, jumlah detail, dan kuantitas stock opname. Nilai lama INT dapat dikonversi tepat sebagai angka desimal; validasi satuan tetap membatasi barang diskret ke bilangan bulat. Persetujuan bisnis atas rentang maksimum, pembulatan dan presisi operasional tetap diperlukan.
- Rancangan mempertahankan lima tabel inti, memakai detail transaksi posted sebagai ledger dengan arah stok terpisah, dan membatasi satu-satunya penulisan saldo ke Laravel Service setelah cutover. `stok_awal` tidak digabungkan lagi dengan `stok_ditambahkan`; fungsi agregat `stok_ditambahkan` pasca-cutover belum ditetapkan.
- Draft perubahan schema mencakup status posting, arah detail, referensi sumber, informasi autentikasi pada `pengguna`, audit transaksi, dan detail stock opname. Posted tidak diedit/dihapus; pembatalan hanya berlaku untuk draft, sedangkan koreksi posted menggunakan transaksi kompensasi berjejak audit. Rincian jenis/arus, autentikasi, dan persetujuan operasional masih menunggu keputusan bisnis.
- Preflight dan backfill mengandalkan hasil live Tahap 4.4.8: database MariaDB 10.4.32; lima tabel InnoDB; trigger `trg_revisi_stok_before_insert`; tanpa tabel `migrations`; transaksi ID 1 `MASUK` (10 detail) dan ID 2 `KELUAR` (17 detail). Backfill hanya memetakan status dan arah dua transaksi tersebut serta mencatat waktu migrasi, tidak mengubah saldo dan tidak mengarang waktu/poster/snapshot historis. Perbedaan pada preflight menjadi kondisi berhenti.
- Urutan rencana memisahkan pemeriksaan read-only, schema expand, backfill, validasi constraint, pre-cutover gate, dan `DROP TRIGGER` aktual sebagai tindakan terpisah setelah backup teruji, stop-write, verifikasi definisi, rekonsiliasi, dan persetujuan. Tidak diasumsikan ada toggle trigger.
- Strategi Laravel menghindari menjalankan migration scaffold secara buta pada schema existing. Karena tabel `migrations` belum tersedia saat verifikasi, baseline/schema assertion dan pendaftaran migration ledger harus ditinjau sebelum menjalankan migration apa pun.
- File SQL adalah draft yang belum dieksekusi; tidak ada perubahan database, SQL dump, trigger, data, Laravel migration/model/controller/service, atau konfigurasi aplikasi. Tidak dilakukan staging, commit, atau push.
- Keputusan bisnis yang masih pending meliputi persetujuan implementasi baseline teknis `DECIMAL(12,3)` beserta rentang maksimum/pembulatan dan satuan pecahan, autentikasi/enrollment dan role, makna saldo dan `stok_ditambahkan`, jenis dan validasi retur/kompensasi, stock opname, satuan/kemasan, alasan/otorisasi audit, serta persetujuan cutover dan rencana operasi.

## FASE 4 — Implementasi logika inventori Laravel

**Status: Fondasi fitur backend dan pengujian terisolasi selesai; posting produksi tetap tertutup.** Implementasi berada di `web/` dan tidak menjalankan SQL manual, migration, seeder, maupun koneksi/tulisan ke database aktif.

- Master data kategori/barang memakai Form Request dan Service Layer. API menyediakan daftar/pencarian/paginasi, tambah, ubah, dan hapus aman; kategori yang masih memiliki barang serta barang yang memiliki detail transaksi ditolak saat dihapus. Kolom saldo tidak dapat dikirim lewat endpoint master barang. Penghapusan lunak/nonaktif tidak dibuat karena skema yang tersedia belum menyediakan status aktif barang/kategori.
- Transaksi MASUK/KELUAR dibuat sebagai draft atomik bersama detail dan snapshot barang/satuan. Posting mengunci header dan barang dengan `lockForUpdate`, mengagregasi baris barang yang sama, memvalidasi kuantitas dan kecukupan saldo, lalu menulis saldo, arah detail, status posting, dan audit dalam satu transaksi database. `stok_ditambahkan` sengaja tidak ikut diperbarui atau dijumlahkan ke saldo.
- Nomor transaksi dan hash payload ternormalisasi dipakai untuk idempotensi: payload sama mengembalikan dokumen yang ada, sedangkan nomor sama dengan isi berbeda menghasilkan HTTP 409. Transaksi posted tidak memiliki endpoint edit/hapus; hanya draft dapat dibatalkan dan peristiwanya diaudit.
- Retur pemakai, retur pemasok, dan kompensasi memakai referensi header/detail asal yang wajib, pemeriksaan status/jenis/arah/satuan sumber, batas kuantitas kumulatif, lock sumber saat posting, dan idempotensi yang sama. Hanya retur pemakai berkondisi `LAYAK` menambah stok tersedia; `KARANTINA`/`RUSAK` dicatat tanpa menambah saldo tersedia. Saldo/lokasi karantina terpisah belum tersedia.
- Stock opname memiliki alur dua tahap: sesi menangkap snapshot saldo dan satuan sebelum hitung, lalu hasil fisik dicatat. Posting mengunci saldo, menolak sesi bila saldo atau satuan berubah sejak snapshot, menghitung delta dengan integer milliunit, menyimpan magnitudo positif dan arah, memperbarui saldo tepat sekali, dan mencatat delta nol tanpa pergerakan detail. Snapshot, hasil fisik, petugas, waktu, alasan, dan hubungan detail tersaji melalui relasi model.
- Validasi mengikuti baseline teknis tiga angka desimal pada kuantitas. `kg`/`liter` dapat memakai pecahan; `pack`, `pcs`, `roll`, `unit`, `tabung`, `botol`, `box`, dan `kaleng` hanya menerima nilai bulat; satuan yang belum dipetakan ditolak. Nilai input API harus berupa string desimal agar perhitungan aplikasi dapat memakai milliunit integer, bukan floating point. Validasi `stok_minimum` membaca tipe kolom aktual: skema INT tetap menerima integer, skema DECIMAL mendukung skala tiga untuk kg/liter.
- Safe gate menolak seluruh pembuatan/posting transaksi kecuali kolom/tabel target lengkap, tabel memakai InnoDB, kuantitas tepat `DECIMAL(12,3)`, enum/status final, FK/UNIQUE/CHECK yang disyaratkan tersedia, data legacy tidak memiliki status/arah posting tak terpetakan, tidak ada trigger yang dapat menulis stok, dan konfigurasi `INVENTORY_STOCK_POSTING_ENABLED` diaktifkan secara eksplisit. Konfigurasi default `false`; skema aktif saat ini masih INT, belum memiliki tabel audit/opname/status, dan trigger lama aktif, sehingga jalur posting produksi saat ini **tertutup**.
- Endpoint API meliputi autentikasi Fase 3; kategori dan barang; transaksi daftar/detail/draft/posting/pembatalan draft; stock opname mulai sesi, kirim hasil hitung, dan posting; serta laporan rekonsiliasi baca-saja. Otorisasi role Fase 3 dipertahankan: ADMIN/MANAJER mengelola master data dan rekonsiliasi; ADMIN/PETUGAS/MANAJER menangani transaksi. Pilihan ini belum menggantikan persetujuan matriks role bisnis.
- Pengujian PHPUnit dijalankan pada SQLite `:memory:` yang dibuat oleh test harness, termasuk transaksi masuk/keluar, saldo negatif, idempotensi, stock opname positif/negatif/nol/cutoff, retur dan kompensasi, batas sumber, rekonsiliasi baca-saja, proteksi master data, unit diskret, schema tidak lengkap, dan trigger simulasi. Hasil akhir: **28 test, 164 assertions lulus**. Ini tidak membuktikan locking/concurrency MariaDB atau deployment; pengujian paralel pada clone MariaDB belum dilakukan.
- Fitur penghitungan nilai transaksi/harga historis tidak ditambahkan karena basis harga per satuan belum ditetapkan. Tidak ada konversi kemasan otomatis. Sesi stock opname yang gagal cutoff harus dihitung ulang; transaksi draft tidak dapat diedit setelah dibuat. Kedua keterbatasan perlu dinilai sebelum integrasi UI.
- Sebelum posting dapat dibuka, tetap diperlukan keputusan/persetujuan bisnis untuk presisi dan rentang DECIMAL, makna `stok_awal`/`stok_ditambahkan`, semantik PENYESUAIAN dan alasan, kelayakan retur/karantina serta pola kompensasi, satuan yang boleh pecahan, role/approval, dan prosedur cutover. Cutover harus melalui backup teruji, penghentian jalur tulis, verifikasi trigger aktual, perubahan skema terdokumentasi termasuk `DROP TRIGGER`, rekonsiliasi, dan persetujuan terpisah. Fase 4 tidak melakukan cutover atau perubahan database.
