# Rencana Migrasi Database Inventori

**Tahap:** 4.4.7 â€” Rencana perubahan skema dan cutover
**Status:** Rencana konseptual untuk review; tidak ada langkah yang telah dieksekusi. Perubahan memerlukan persetujuan terpisah.

Rencana ini melengkapi `DATABASE_FINAL_DESIGN.md`. Targetnya database MariaDB `db_inventori_kolaborasi` yang sudah memiliki data. Jangan memperlakukan V001â€“V004 sebagai rangkaian aman untuk dijalankan ulang. Jangan memakai migration/seeder Laravel bawaan sebelum pemeriksaan target dan persetujuan.

## 1. Kondisi awal dan batas bukti

SQL dump repository menampilkan lima tabel inventori, kuantitas integer, trigger `trg_revisi_stok_before_insert`, FK dan unique key. Dump tidak menampilkan CHECK, engine tidak dinyatakan pada definisi tabel `barang`/`detail_transaksi`, dan definisi trigger/migration berbeda. Audit aktif pada tahapan terdahulu pernah menemukan trigger revisi, tetapi rencana ini tidak melakukan introspeksi ulang terhadap database live.

Sebelum rencana menjadi change plan, wajib diverifikasi pada target yang benar:

- nama host/schema, versi MariaDB, engine setiap tabel dan isolation level;
- `SHOW CREATE TABLE`/metadata kolom, PK, indeks, FK beserta aksi delete/update, CHECK dan default;
- semua trigger (nama, timing, event, definisi, urutan jika beberapa trigger event sama);
- jumlah baris dan rentang/negatif/NULL/pecahan semua kuantitas; rekonsiliasi saldo dengan transaksi;
- tabel `migrations` Laravel dan tabel scaffold yang telah ada, koneksi aplikasi serta seluruh penulis stok (web, job, import, command, admin manual);
- backup yang bisa direstore pada lingkungan terisolasi.

Jika kondisi berbeda dari desain/dump, hentikan persiapan perubahan, catat perbedaan, dan minta review ulang.

## 2. Prinsip perlindungan data

1. Buat backup penuh yang konsisten dan salinan struktur/trigger sebelum DDL. Uji restore pada database terisolasi; backup yang belum teruji bukan rollback terverifikasi.
2. Rekam snapshot row count, ID maksimum, nilai saldo, agregat detail per barang/jenis, unique/FK/CHECK, engine, dan hasil rekonsiliasi sebagai baseline pembanding.
3. Jangan menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, seed lama, `DROP TABLE`, atau SQL V001â€“V004 terhadap database existing.
4. Terapkan satu migration aditif/kecil per perubahan, di staging hasil restore dahulu. Sediakan query validasi sebelum dan sesudah; review SQL yang Laravel hasilkan dan lock/operational impact MariaDB.
5. Pertahankan kolom/data lama selama transisi. Jangan menghapus/rename sebelum seluruh aplikasi dan laporan pindah, data tervalidasi, dan pengguna menyetujui deprecation.
6. Migration DDL MariaDB dapat melakukan implicit commit pada operasi tertentu; jangan mengandalkan DB transaction Laravel untuk membatalkan seluruh DDL. Rollback perlu rencana per langkah dan backup restore.
7. Perubahan berisiko/destruktif memerlukan window maintenance, persetujuan reviewer, stop-write, dan operator yang bertanggung jawab.

## 3. Tahapan perubahan yang direncanakan

Urutan aktual dan cakupan migration masih harus disesuaikan dengan keputusan pada `DATABASE_FINAL_DESIGN.md`.

### Tahap 0 â€” Discovery dan baseline

- Ambil metadata live read-only dan bandingkan dengan SQL dump, V001â€“V004, dokumentasi, serta migration ledger.
- Periksa apakah tabel scaffold `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, dan tabel terkait ada. Jangan asumsikan keberadaan/kosongnya.
- Pastikan semua tabel yang terlibat memakai engine transactional yang sesuai sebelum merencanakan row lock/cutover.
- Pastikan jalur tulis stok dan jadwal operasional diketahui.

### Tahap 1 â€” Persetujuan desain

Selesaikan persetujuan: integrasi auth ke `pengguna`; batas rentang/pembulatan dan unit pecahan untuk baseline `DECIMAL(12,3)`; semantik baseline, `stok_ditambahkan`, saldo, adjustment; jenis event retur/kompensasi; status POSTED; kondisi karantina; relasi asal; dan field audit wajib. Item kemasan/harga historis hanya masuk bila scope disetujui.

Tanpa persetujuan untuk suatu fitur, jangan menambahkan skema spekulatif untuk fitur itu. Fitur baca yang tidak bergantung pada perubahan dapat berjalan terpisah.

### Tahap 2 â€” Baseline dan adopsi tabel existing oleh Laravel

- Pastikan `web/database/migrations` tidak menganggap lima tabel legacy baru. Rancang baseline migration non-destruktif yang memvalidasi keberadaan/struktur existing dan tercatat pada migration ledger, atau tentukan mekanisme adopsi lain yang ditinjau.
- Audit migration Laravel scaffold: migration `create_users_table` juga membuat password reset tokens dan sessions; migration lain membuat cache/job tables. Tinjau setiap objek terhadap live schema sebelum eksekusi.
- Pertimbangkan penyesuaian `User`/provider baru pada tahap kode terpisah; jangan menjalankan migration autentikasi default secara buta.
- Uji rencana adopsi pada restore dump, termasuk kasus migration ledger kosong, tabel pendukung sudah ada, dan deployment ulang.

### Tahap 3 â€” Autentikasi (bila disetujui)

- Pilihan teknis yang direkomendasikan adalah mengadaptasi `pengguna`: kolom password hash, status akun dan provider Laravel; email/reset token/remember token hanya sesuai kebijakan.
- Perencanaan backfill tidak boleh menetapkan password default/plaintext. Akun belum memiliki kredensial sampai proses enrollment/reset aman disiapkan.
- Tambahkan kolom secara aditif dan nullable jika dibutuhkan fase transisi, persiapkan proses onboarding/hash, validasi seluruh akun, kemudian setelah disetujui tegakkan NOT NULL untuk akun yang harus login.
- Verifikasi login hanya untuk akun aktif, username unik/case policy, logout/session invalidation, reset, throttling dan authorization per role.

### Tahap 4 â€” Kuantitas dan aturan saldo (bila disetujui)

- Analisis nilai maksimum, minimum, representasi pecahan dan format seluruh kolom: empat saldo barang serta `detail_transaksi.jumlah`; cek semua tempat di aplikasi, export/import, trigger, query dan test.
- Gunakan baseline teknis `DECIMAL(12,3)` secara konsisten pada seluruh kuantitas yang saling terkait; konfirmasi persetujuan implementasi, rentang maksimum, pembulatan, dan validasi unit berdasarkan proses operasional. Jangan mengubah hanya sebagian kolom sehingga ledger dan saldo memakai skala berbeda.
- Simulasikan konversi INTâ†’DECIMAL pada restore; bandingkan jumlah baris, min/max, nilai setiap barang, agregat detail, saldo hasil ledger, overflow/rounding, default, indeks dan CHECK.
- Periksa seluruh CHECK aktual. Sesuaikan aturan positif/arah sehingga jumlah detail tetap positif dan adjustment fisik nol dapat dicatat melalui struktur yang disetujui.
- `stok_awal` diberi tanggal efektif/baseline yang disepakati; `stok_ditambahkan` tidak dihapus atau dijadikan komponen saldo tanpa keputusan. Saldo berjalan harus direkonsiliasi sebelum dan setelah konversi.

### Tahap 5 â€” Workflow transaksi, stocktake, retur dan kompensasi (bila disetujui)

- Perluas header/detail secara aditif untuk status draft/post, poster/waktu, alasan, relasi asal, arah stok, dan snapshot satuan hanya sesuai desain yang disetujui.
- Rancang relasi asal pada tingkat detail untuk membatasi retur/kompensasi sebagian; validasi akumulasi dan locking sebelum posting.
- Siapkan penyimpanan stocktake (saldo sistem terkunci, jumlah fisik nonnegatif, satuan, petugas/cut-off) serta pergerakan adjustment magnitudo+arah. Uji delta nol dan target fisik nol.
- Rancang penanganan barang retur layak/rusak/karantina sebelum perubahan stok tersedia.
- Pertahankan header/detail posted lama dan jangan menafsirkan atau backfill status/relasi asal lama tanpa sumber yang dapat diverifikasi. Rekaman historis yang tidak dapat diklasifikasikan harus diberi status migrasi eksplisit atau dibiarkan tanpa klaim palsu.

### Tahap 6 â€” Cutover trigger ke Laravel Service

Cutover hanya setelah migrasi model data dan Service telah direview serta lolos test pada restore/staging:

1. Jadwalkan maintenance dan hentikan sementara seluruh penulisan stok, termasuk aplikasi lama, Laravel, queue/job, import, script, dan admin SQL.
2. Ambil backup konsisten yang sudah diuji restore; simpan definisi trigger aktual dan baseline saldo/ledger tepat sebelum cutover.
3. Verifikasi ulang schema target, semua trigger/timing/event/definisi dan semua penulis. Nama dari dump bukan pengganti inspeksi target.
4. Lakukan perubahan skema terdokumentasi yang menggunakan `DROP TRIGGER` untuk trigger aktual yang disetujui. Tidak ada toggle disable yang diasumsikan; jangan hanya mengandalkan perintah V004 yang namanya tidak cocok dengan V003.
5. Pastikan trigger terkait sudah tidak terdaftar; pastikan Laravel Service menjadi satu-satunya jalur saldo. Jalankan validasi pasca-perubahan read-only dan uji posting terbatas yang disetujui.
6. Rekonsiliasi saldo setiap barang: baseline + seluruh gerakan posted yang telah dipetakan, bandingkan saldo cache; selidiki semua selisih sebelum membuka tulis.
7. Buka jalur tulis bertahap dengan monitoring idempotensi, saldo negatif, kegagalan, serta log.

Jika syarat backup, stop-write, trigger identity, atau rekonsiliasi tidak terpenuhi, **batalkan cutover** dan jangan buka dua mekanisme tulis bersamaan.

## 4. Validasi penerimaan

Pada salinan staging, sebelum menyentuh target:

- skema aktual sebelum/sesudah cocok dengan rencana, FK/unique/enum/default/nullability/index/check terverifikasi;
- row count dan PK lama tetap; kode barang, username, nomor transaksi unik tidak berubah;
- nilai kuantitas lama tetap sama tepat saat tipe diubah dan saldo ledger cocok;
- POSTED lama tetap utuh dan tidak mendapat status/source yang ditebak;
- validasi satuan, nilai pecahan, skala, nilai nol adjustment dan batas maksimum sesuai keputusan;
- MASUK/KELUAR/adjustment/retur/kompensasi konsisten, rollback atomik, request idempoten, concurrent post tidak double-count;
- delete header posted ditolak dan detail tidak terhapus;
- backup dapat dipulihkan serta rekonsiliasi setelah restore cocok.

Pengujian tersebut adalah rencana dan tidak dijalankan pada tahap dokumentasi ini.

## 5. Rollback dan pemulihan

- Untuk migration aditif sebelum data aplikasi baru ditulis, rollback hanya boleh dilakukan jika reversible dan data baru belum digunakan; lebih aman membuat forward-fix setelah ada data terkait.
- Setelah posting transaksi baru, jangan rollback dengan menghapus kolom/tabel/event atau menghapus transaksi. Pertahankan ledger dan buat koreksi terkontrol; perubahan skema bersifat forward-only kecuali restore diputuskan.
- Jika cutover gagal sebelum Service menulis, pertahankan stop-write, pulihkan skema/trigger dari definisi backup hanya lewat perubahan DDL yang ditinjau, verifikasi trigger dan saldo, lalu buka satu penulis yang telah dipilih.
- Jika Service sudah menulis setelah trigger dihapus, jangan membuat ulang trigger langsung. Hentikan semua penulis, backup keadaan sekarang, rekonsiliasi transaksi yang sudah masuk, tentukan sumber saldo kebenaran dan rencana pemulihan. Restore penuh dapat kehilangan transaksi pasca-backup sehingga memerlukan keputusan operasional eksplisit.
- Jangan menjalankan ulang trigger dan Service bersamaan sebagai langkah rollback.

## 6. Risiko dan keputusan pending

- Akurasi status, engine, CHECK, FK, trigger, dan migration ledger live belum dipastikan dalam tahap ini.
- Skala teknis `DECIMAL(12,3)` direkomendasikan; batas maksimum, pembulatan, unit yang menerima pecahan, dan persetujuan perubahan tetap pending bersama cara migrasi data, semantik saldo/adjustment, auth provider/reset, jenis retur/kompensasi, status dan audit.
- DDL dapat mengunci tabel atau melakukan implicit commit; ukuran dataset dan durasi downtime perlu diukur pada restore/staging.
- Backup yang tidak dapat direstore, writer tersembunyi, atau saldo yang tidak dapat direkonsiliasi adalah kondisi stop.
- Mengubah enum, FK cascade, CHECK, atau tipe kolom dapat memengaruhi aplikasi/trigger/query lama; setiap perubahan harus diuji terpisah.

## 7. Batas rencana

Dokumen ini adalah runbook konseptual. Tidak ada database, dump, migration, trigger, model, data atau kode yang diubah. Tidak ada SQL, migration atau seeder dijalankan. Setiap langkah operasional memerlukan change review dan persetujuan sesuai workflow proyek.

## Addendum Fase 2 — Artefak migrasi manual dan baseline Laravel

Rencana ini kini memiliki draft SQL berurutan di `web/database/manual_migrations/`. File bernomor `001`–`008` membagi preflight read-only, perubahan schema expand, backfill legacy eksplisit, finalisasi constraint, validasi read-only, gerbang cutover read-only, penghapusan trigger yang disetujui, serta diagnostik/pemulihan. File-file tersebut **belum dijalankan** dan tetap perlu diuji pada clone staging yang dipulihkan dari backup.

Baseline teknis draft merekomendasikan `DECIMAL(12,3)` untuk semua kuantitas saldo, jumlah detail, dan stock opname; validasi satuan diskret dilakukan pada aplikasi. Ini menggantikan ketidakpastian teknis sebelumnya sebagai rekomendasi, tetapi persetujuan bisnis untuk presisi, batas domain, pembulatan, autentikasi, status, jenis transaksi, retur, dan audit tetap diperlukan.

Backfill sengaja terbatas pada fakta live yang telah diverifikasi: transaksi ID 1 adalah `MASUK` (10 detail) dan ID 2 adalah `KELUAR` (17 detail). Arah detail ditetapkan berdasarkan jenis dan saldo tidak diperbarui. Waktu posting historis, poster, hash payload, snapshot satuan, serta referensi asal yang tidak tercatat dibiarkan NULL. Jika data aktual menyimpang, hentikan dan buat pemetaan baru yang ditinjau; jangan meneruskan DDL finalisasi.

Database aktif pada verifikasi Tahap 4.4.8 belum memiliki tabel `migrations` Laravel. Sebelum migrasi aplikasi, lakukan pemeriksaan tabrakan terhadap semua migration scaffold (termasuk `users`, cache, queue, sessions); jangan menjalankan `migrate:fresh`, `db:wipe`, atau migration bawaan secara langsung. Strategi yang direkomendasikan adalah schema assertion/baseline migration yang ditinjau untuk tabel existing, lalu pendaftaran ledger Laravel secara terkontrol setelah objek target dan backup diverifikasi. Tidak ada implementasi PHP migration pada tahap ini.

Untuk penerapan target, hentikan seluruh jalur tulis sebelum perubahan schema/backfill; pertahankan stop-write selama expand, pemetaan, validasi, dan cutover. Cutover tetap langkah manual terpisah. Hanya setelah backup teruji, preflight lolos, schema/data tervalidasi, persetujuan eksplisit, dan identitas trigger aktual diperiksa, operator dapat meninjau DDL `DROP TRIGGER`. Tidak ada mekanisme disable/re-enable yang diasumsikan dan dua penulis saldo tidak boleh hidup bersamaan. Artefak rollback default hanya diagnostik; setelah ada data format baru gunakan forward-fix atau restore/replay yang direncanakan, bukan penghapusan otomatis.
