# Desain Final Database Inventori

**Tahap:** 4.4.7 â€” Finalisasi desain database inventori
**Status:** Baseline teknis yang direkomendasikan untuk ditinjau. Bagian bertanda **NEEDS BUSINESS APPROVAL** belum menjadi keputusan bisnis final dan tidak memberi izin mengubah database.

## 1. Tujuan dan batas bukti

Dokumen ini menetapkan rancangan target konseptual untuk backend Laravel 13 pada `web/`, berdasarkan SQL dump, V001â€“V004, model Eloquent, blueprint, `DATABASE_GAP_ANALYSIS.md`, dan seluruh kebijakan terdahulu. Audit kali ini memeriksa berkas repository; struktur database aktif, trigger, CHECK, engine, serta aksi FK **belum diverifikasi ulang melalui koneksi live**.

Klasifikasi: **EXISTING** = tertulis di dump/aplikasi; **FINAL RECOMMENDATION** = pilihan teknis yang disarankan; **NEEDS BUSINESS APPROVAL** = keputusan aturan bisnis belum disetujui; **DEFERRED** = kebutuhan fitur yang bisa ditunda. Tipe `DECIMAL(12,3)` di bawah adalah rekomendasi sementara, bukan presisi final.

## 2. Ringkasan rekomendasi arsitektur

- Pertahankan lima tabel inti dan nama/PK-nya untuk integrasi data: `kategori`, `pengguna`, `barang`, `transaksi`, `detail_transaksi`.
- Jadikan header/detail transaksi yang berstatus POSTED sebagai ledger pergerakan. `detail_transaksi.jumlah` menyimpan magnitudo positif; arah saldo dinyatakan terpisah untuk mendukung adjustment/kompensasi. Jangan membuat tabel mutasi duplikat kecuali kebutuhan rekonsiliasi/performa kemudian membuktikan perlunya.
- `barang.stok_awal` adalah baseline bertanggal; POSTED detail menghasilkan pergerakan; `barang.stok_tersedia` adalah saldo berjalan/cache yang ditulis atomik oleh Laravel Service; `stok_minimum` adalah ambang; `stok_ditambahkan` dipertahankan selama transisi tetapi bukan komponen saldo dan tidak ditambah otomatis sebelum maknanya diputuskan.
- Transaksi posted immutable. Koreksi/retur adalah transaksi baru dengan relasi sumber dan audit; tidak menghapus atau mengedit asal.
- Laravel Service menjadi satu-satunya penulis saldo hanya setelah cutover trigger yang telah ditinjau, didokumentasikan, dan diverifikasi.
- Pertahankan Eloquent model yang sudah ada; perubahan konfigurasi auth, casts/validasi kuantitas, dan fillable saldo memerlukan desain implementasi terpisah.

## 3. ERD yang direkomendasikan

ERD ini menunjukkan tabel yang disarankan. `satuan`, `stock_opname_detail`, dan beberapa FK/atribut adalah usulan desain, bukan struktur yang ditemukan atau migration siap jalan. Relasi bertanda asal bersifat nullable untuk transaksi biasa.

```mermaid
erDiagram
    KATEGORI ||--o{ BARANG : mengelompokkan
    SATUAN ||--o{ BARANG : satuan_stok
    PENGGUNA ||--o{ TRANSAKSI : membuat
    PENGGUNA o|--o{ TRANSAKSI : menyetujui
    TRANSAKSI ||--|{ DETAIL_TRANSAKSI : memiliki
    BARANG ||--o{ DETAIL_TRANSAKSI : bergerak
    TRANSAKSI o|--o{ TRANSAKSI : dikoreksi_oleh
    DETAIL_TRANSAKSI o|--o{ DETAIL_TRANSAKSI : sumber_koreksi
    DETAIL_TRANSAKSI ||--o| STOCK_OPNAME_DETAIL : hasil_hitung
```

Satuan isi kemasan dan riwayat kapasitas belum ditambahkan ke ERD inti; keduanya **DEFERRED** sampai fitur kemasan/konversi disetujui.

## 4. Data dictionary

Definisi **EXISTING** mengikuti dump, bukan jaminan schema live. Atribut berstatus usulan ditandai `[usulan]`; default dan nullability-nya harus disesuaikan dengan rencana backfill. Semua FK harus kompatibel tipe signedness dan lebar dengan PK yang dirujuk.

### 4.1 `kategori` â€” EXISTING

| Kolom | Tipe/null/default target | Kunci/tujuan |
|---|---|---|
| `id_kategori` | `INT(11) NOT NULL` | PK, auto increment; ID kategori. |
| `nama_kategori` | `VARCHAR(80) NOT NULL` | UNIQUE; nama kategori. |
| `jenis_bahan` | `ENUM('PRIMER','SEKUNDER') NOT NULL DEFAULT 'PRIMER'` | Klasifikasi yang telah ada. |
| `satuan_basis` | `VARCHAR(30) NOT NULL DEFAULT 'Unit'` | Label basis kategori; bukan pengganti satuan barang. |

Relasi: hasMany `barang`. Dump menyatakan InnoDB. Tidak ada timestamps. CHECK tidak tampak di dump.

### 4.2 `pengguna` â€” EXISTING dengan tambahan autentikasi yang direkomendasikan

| Kolom | Tipe/null/default target | Kunci/tujuan |
|---|---|---|
| `id_user` | `INT(11) NOT NULL` | PK auto increment; dipertahankan. |
| `nama_lengkap` | `VARCHAR(100) NOT NULL` | Nama tampilan. |
| `username` | `VARCHAR(50) NOT NULL` | UNIQUE; identitas login yang sudah tersedia. |
| `role` | `ENUM('ADMIN','PETUGAS','MANAJER') NOT NULL DEFAULT 'PETUGAS'` | Role tersedia; otorisasi ditetapkan di aplikasi. |
| `password` | `VARCHAR(255) NOT NULL` setelah backfill | `[usulan]` hash password Laravel; jangan menyimpan teks biasa. Wajib sebelum akun dapat login. |
| `is_active` | `BOOLEAN NOT NULL DEFAULT TRUE` | `[usulan]` blokir login akun nonaktif tanpa menghapus histori. |
| `remember_token` | `VARCHAR(100) NULL` | `[usulan/deferred]` hanya bila fitur remember-me dipakai. |
| `created_at`, `updated_at` | `TIMESTAMP NULL` | `[deferred]` metadata CRUD, bukan audit transaksi. |

Relasi: hasMany transaksi sebagai pembuat; transaksi dapat merujuk pengguna pemeriksa/penyetuju secara nullable. `username` unique sudah ada pada dump. Email tidak diwajibkan untuk login username; reset password mandiri berbasis email hanya ditambahkan bila proses bisnis menghendakinya.

**FINAL RECOMMENDATION:** integrasikan Laravel Authentication ke model `Pengguna` yang dikembangkan menjadi `Authenticatable`, provider `users` diarahkan ke model tersebut, dan username menjadi login. Hindari tabel identitas kedua yang tidak memiliki relasi jelas. Model dan konfigurasi saat ini belum demikian.

**NEEDS BUSINESS APPROVAL:** role per tindakan, penonaktifan akun, reset kredensial, dan aturan maker-checker. Role enum tetap dipertahankan selama nilai bisnis yang ada masih berlaku.

### 4.3 `satuan` â€” usulan referensi terkontrol, NEEDS BUSINESS APPROVAL

| Kolom | Tipe/null/default target | Kunci/tujuan |
|---|---|---|
| `kode_satuan` | `VARCHAR(20) NOT NULL` | PK; kode kanonik seperti kg, liter, pcs. |
| `nama_satuan` | `VARCHAR(50) NOT NULL` | Label tampilan. |
| `dimensi` | `ENUM('MASSA','VOLUME','HITUNG') NOT NULL` | Mencegah konversi lintas dimensi tanpa aturan fisik sah. |
| `mode_kuantitas` | `ENUM('PECAHAN','BULAT') NOT NULL` | Aturan validasi aplikasi; skala final menunggu persetujuan. |
| `is_active` | `BOOLEAN NOT NULL DEFAULT TRUE` | Hentikan pemakaian baru tanpa menghapus referensi lama. |

Usulan ini membuat aturan satuan eksplisit dibanding `barang.satuan VARCHAR(20)` bebas. Relasi: satu satuan ke banyak barang. **NEEDS BUSINESS APPROVAL:** daftar kanonik, alias (contoh `kg`/`Kilogram (Kg)`), dimensi, dan unit mana boleh pecahan. Alternatif lebih kecil adalah mempertahankan string dan memvalidasi dengan daftar aplikasi; keputusan belum final. Tidak perlu faktor konversi umum untuk gramâ†”kg/literâ†”ml kecuali dikonfirmasi.

### 4.4 `barang` â€” EXISTING dengan migrasi kuantitas/metadata bertahap

| Kolom | Tipe/null/default target | Kunci/tujuan |
|---|---|---|
| `id_barang` | `INT(11) NOT NULL` | PK auto increment. |
| `kode_barang` | `VARCHAR(30) NOT NULL` | UNIQUE; SKU/varian persediaan. |
| `nama_barang` | `VARCHAR(120) NOT NULL` | Nama tampilan. |
| `satuan` | `VARCHAR(20) NOT NULL DEFAULT 'pcs'` pada schema lama | EXISTING; kandidat FK `kode_satuan` jika katalog satuan disetujui. Jangan hapus sebelum data dimigrasikan dan direkonsiliasi. |
| `id_kategori` | `INT(11) NOT NULL` | FK ke `kategori.id_kategori`. |
| `harga` | `DECIMAL(12,2) NOT NULL DEFAULT 0.00` | Harga kini; basis (per satuan/kemasan) perlu dikonfirmasi. |
| `stok_awal` | `DECIMAL(12,3) NOT NULL DEFAULT 0` sementara | Baseline kuantitas bertanggal; tipe target provisional dan makna/tanggal efektif pending. |
| `stok_ditambahkan` | `DECIMAL(12,3) NOT NULL DEFAULT 0` sementara | Legacy/agregat kompatibilitas; bukan tambahan kedua terhadap saldo. Perlakuan akhir pending. |
| `stok_tersedia` | `DECIMAL(12,3) NOT NULL DEFAULT 0` sementara | Saldo berjalan/cache. Hanya Service menulis setelah cutover. |
| `stok_minimum` | `DECIMAL(12,3) NOT NULL DEFAULT 5` sementara | Ambang pengadaan dalam satuan stok yang sama. |
| `created_at`, `updated_at` | `TIMESTAMP NULL` | `[deferred]` katalog CRUD jika diperlukan. |
| `jenis_pengelolaan_stok` | kandidat enum langsung/kemasan | `[deferred]` hanya bila fitur kemasan disetujui. |
| kapasitas/satuan kapasitas | tipe desimal dan FK satuan | `[deferred]` kapasitas produk yang terverifikasi; perlu versi/snapshot historis. |

PK: `id_barang`; UNIQUE: `kode_barang`; FK: kategori dan, jika disetujui, satuan stok. Relasi belongsTo kategori/satuan; hasMany detail. Dump tidak menunjukkan CHECK, engine tidak dinyatakan untuk tabel ini. Jangan menambahkan kapasitas untuk barang lama berdasarkan nama saja.

### 4.5 `transaksi` â€” EXISTING dengan status/audit/asal yang diusulkan

| Kolom | Tipe/null/default target | Kunci/tujuan |
|---|---|---|
| `id_transaksi` | `INT(11) NOT NULL` | PK auto increment. |
| `nomor_transaksi` | `VARCHAR(40) NOT NULL` | UNIQUE; kunci bisnis/idempotensi awal. |
| `tanggal` | `DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP` | EXISTING; tanggal operasional dokumen. |
| `jenis` | enum diperluas setelah persetujuan | Nilai lama MASUK/KELUAR/PENYESUAIAN; kandidat event retur/kompensasi. |
| `id_user` | `INT(11) NOT NULL` | FK `pengguna`; pertahankan sebagai pembuat/pelaku utama. |
| `keterangan` | `TEXT NULL` | EXISTING; teks tambahan, bukan satu-satunya field audit. |
| `status` | `ENUM('DRAFT','POSTED') NOT NULL DEFAULT 'DRAFT'` usulan | Posting adalah titik immutable; draf belum memengaruhi saldo. Status void/cancelled tidak menggantikan kompensasi posted. |
| `posted_at` | `DATETIME NULL` | Waktu posting aktual. |
| `posted_by` | `INT(11) NULL` FK pengguna | Pengguna yang melakukan posting bila berbeda dari pembuat. |
| `approved_by` | `INT(11) NULL` FK pengguna | `[deferred/approval]` hanya jika maker-checker diwajibkan. |
| `reason` | `VARCHAR(500) NULL` atau teks | Alasan terstruktur/wajib menurut jenis; aturan wajib pending. |
| `id_transaksi_asal` | `INT(11) NULL` self-FK | Hubungan retur/kompensasi ke transaksi sumber. Untuk koreksi parsial, detail juga harus menunjuk detail asal. |
| `created_at`, `updated_at` | `DATETIME NULL` | Siklus draf; `updated_at` tidak boleh dipakai untuk mengedit isi POSTED. |

Relasi: belongsTo pembuat/poster/approver; hasMany detail; nullable self-reference transaksi asal dan transaksi turunan. Status dan jenis transaksi menentukan apakah detail dapat mengubah ledger. Dump tidak punya status atau self-FK.

### 4.6 `detail_transaksi` â€” EXISTING dengan kuantitas dan arah eksplisit

| Kolom | Tipe/null/default target | Kunci/tujuan |
|---|---|---|
| `id_detail` | `INT(11) NOT NULL` | PK auto increment. |
| `id_transaksi` | `INT(11) NOT NULL` | FK ke header; dump memakai `ON DELETE CASCADE`, target harus melindungi posted. |
| `id_barang` | `INT(11) NOT NULL` | FK ke barang. |
| `jumlah` | `DECIMAL(12,3) NOT NULL` provisional, positif | Magnitudo pergerakan dalam satuan barang; presisi belum final. |
| `arah_stok` | `ENUM('TAMBAH','KURANG') NOT NULL` usulan | Tanda ledger eksplisit untuk adjustment/kompensasi; MASUK/KELUAR divalidasi konsisten oleh Service. |
| `id_detail_asal` | `INT(11) NULL` self-FK | Detail sumber untuk batas retur/kompensasi per baris. |
| `satuan_snapshot` | `VARCHAR(20) NULL` | `[deferred/strongly recommended]` satuan saat posting agar laporan lama tidak berubah bila master satuan berubah. |
| `kondisi_retur` | enum NULL | `[deferred]` hanya event retur: LAYAK/KARANTINA/RUSAK setelah istilah bisnis disetujui. |

FK detailâ†’transaksi, detailâ†’barang, dan self-FK asal. Detail berulang tetap boleh atau ditolak hanya setelah keputusan; unique `(id_transaksi,id_barang)` tidak ditambahkan pada rancangan ini karena kebutuhan pemisahan baris belum diputuskan. Service tetap mengagregasi total per barang untuk cek saldo. CHECK `jumlah > 0` harus diverifikasi pada target dan dirancang ulang konsisten dengan nilai positif serta arah terpisah.

### 4.7 `stock_opname_detail` â€” tabel baru, NEEDS BUSINESS APPROVAL atas alurnya

| Kolom | Tipe/null/default target | Kunci/tujuan |
|---|---|---|
| `id_opname_detail` | `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` | PK. |
| `id_transaksi` | `INT(11) NOT NULL` | FK ke transaksi PENYESUAIAN/stock opname. |
| `id_barang` | `INT(11) NOT NULL` | FK barang; satu baris per barang per sesi. |
| `id_detail_transaksi` | `INT(11) NULL` | UNIQUE nullable FK ke pergerakan penyesuaian; kosong untuk delta nol bila no-op dicatat. |
| `saldo_sistem` | `DECIMAL(12,3) NOT NULL` provisional | Saldo terkunci sebagai basis pada waktu opname. |
| `jumlah_fisik` | `DECIMAL(12,3) NOT NULL` provisional | Hasil hitung, `>= 0`; boleh nol. |
| `satuan_snapshot` | `VARCHAR(20) NOT NULL` | Satuan yang dipakai dalam hitung. |
| `counted_by` | `INT(11) NOT NULL` FK pengguna | Petugas penghitung. |
| `counted_at` | `DATETIME NOT NULL` | Waktu/cut-off hitung. |
| `reason` | `VARCHAR(500) NULL` | Alasan/catatan jika dipersyaratkan. |

UNIQUE `(id_transaksi,id_barang)` mencegah hitung ganda item yang sama pada satu sesi. Delta adalah `jumlah_fisik - saldo_sistem`; Service membuat detail pergerakan magnitudo `ABS(delta)` dan arah sesuai tanda, atau tidak membuat pergerakan untuk delta nol. Apakah event nol disimpan dan apakah hasil hitung fisik menjadi jenis transaksi/record tersendiri **NEEDS BUSINESS APPROVAL**. Presisi provisional mengikuti keputusan kuantitas, bukan final.

### 4.8 `satuan` kemasan, histori kapasitas, dan tabel tambahan â€” DEFERRED

Untuk fitur kemasan, evaluasi tabel spesifikasi versi (misalnya `spesifikasi_kemasan`: barang, versi, kapasitas, FK satuan kapasitas, tanggal berlaku, sumber/verifikator) dan snapshot versi pada detail transaksi. Untuk isi parsial, perlu model saldo isi/kemasan terbuka tersendiri. Jangan menambah tabel tersebut untuk V1 sebelum pengguna menyetujui kemasan, variasi, isi parsial, dan konversi. `DECIMAL(12,3)` tetap provisional.

## 5. Relasi dan aturan integritas

1. PK/FK mengikat master dan transaksi; delete barang/kategori/pengguna yang direferensikan dibatasi atau dilakukan lewat penonaktifan, bukan menghapus histori.
2. `transaksi.status=DRAFT` tidak mengubah saldo; transisi satu kali ke POSTED menyimpan header, detail, referensi audit dan saldo di satu DB transaction.
3. POSTED immutable. Koreksi/retur/kompensasi dibuat sebagai dokumen baru; tidak ada cascading delete dari header posted ke detail. Perubahan aksi FK dari dump/migration harus dianalisis dan disetujui sebelum migration.
4. `nomor_transaksi` UNIQUE. Idempotensi mengharuskan request dengan nomor sama membandingkan payload ternormalisasi; sama mengembalikan hasil terdahulu, berbeda ditolak sebagai konflik.
5. Jumlah detail positif; arah terpisah, kuantitas harus sesuai satuan. Cek saldo memakai agregat seluruh detail barang yang sama.
6. Untuk retur/kompensasi, referensi detail asal wajib sesuai jenis event; jumlah terkait kumulatif tidak melebihi kuantitas asal yang memenuhi syarat. Lock transaksi/detail asal dan barang sebelum validasi.
7. Pemeriksaan saldo/update dilakukan di DB transaction dengan row lock. Laravel Service adalah satu-satunya penulis saldo setelah cutover.
8. `stok_tersedia` diperbarui tepat satu kali per pergerakan. `stok_awal` baseline tidak berubah oleh transaksi biasa; `stok_minimum` adalah ambang; `stok_ditambahkan` tidak ditambahkan lagi ke saldo.
9. Saldo rekonsiliasi konseptual: baseline bertanggal + jumlah pergerakan posted bertanda. `stok_tersedia` yang disimpan adalah saldo berjalan/cache dan harus dapat direkonsiliasi dengan ledger. Makna akhir baseline/agregat dan penyesuaian masih perlu persetujuan.
10. Jangan mengandalkan CHECK dari migration sampai keberadaan dan perilaku CHECK pada database target dibuktikan.

## 6. Autentikasi dan otorisasi

**FINAL RECOMMENDATION:** gunakan tabel `pengguna` yang diperluas sebagai provider Eloquent Laravel; pertahankan `username` unique, simpan hash pada `password`, sediakan status aktif, dan otorisasi server-side berdasarkan role. Ini menghindari identitas kembar `users` vs `pengguna`.

Migration scaffold saat ini membuat `users`, reset tokens berbasis email, dan `sessions`; konfigurasi auth memakai `User`. Migrasi tersebut belum dijalankan menurut riwayat yang tersedia, tetapi kondisi migration ledger/database aktif tidak diperiksa dalam audit ini. Jangan menjalankan migration scaffold secara langsung terhadap database existing sebelum menilai tabrakan tabel dan menetapkan baseline. Reset berbasis username, email recovery, remember-me, aturan role, dan maker-checker memerlukan keputusan.

## 7. Rancangan transaksi, saldo, retur, dan kompensasi

- MASUK: detail positif dengan arah TAMBAH. KELUAR: detail positif dengan arah KURANG setelah kecukupan saldo dicek.
- Stock opname: simpan saldo sistem terkunci dan jumlah fisik nonnegatif; Service menghitung delta. Pergerakan hanya magnitudo delta + arah; jangan menyimpan/menambahkan target sekaligus delta ke saldo. Nilai fisik nol harus bisa dicatat. Delta nol boleh tanpa gerak ledger, dengan record hitung bila disetujui.
- Retur pemakai: refer ke detail KELUAR asal; hanya kuantitas diperiksa layak yang berdampak TAMBAH ke stok tersedia. Rusak/karantina tercatat tanpa menjadi available sampai disposisi ditentukan.
- Retur pemasok: refer ke detail MASUK asal; arah KURANG untuk kuantitas benar-benar dikirim, dibatasi nilai asal tersisa dan saldo terkunci.
- Kompensasi: transaksi baru mereferensikan transaksi dan detail asal. Pembalikan parsial/full memakai arah berlawanan dan batas kumulatif; satu pola koreksi (selisih atau reverse-full + pengganti) dipilih per kebijakan agar tidak double count.
- Enum jenis lama perlu perluasan atau pemetaan event lain. Pilihan jenis dan strategi tipe/constraint memerlukan persetujuan, bukan diasumsikan final.
- Header, detail, data stocktake, dan saldo harus atomic. Untuk satu nomor yang dikirim ulang, Service membandingkan jenis, user, reason, source refs, item, quantity, direction, kondisi dan cut-off yang dinormalisasi.

## 8. Trigger dan cutover

Dump memuat trigger `trg_revisi_stok_before_insert`, BEFORE INSERT di detail, yang menambah `stok_ditambahkan` dan `stok_tersedia` untuk MASUK serta mengurangi `stok_tersedia` untuk KELUAR setelah cek kecukupan. Tidak ada cabang PENYESUAIAN. Variabel lokal `v_jenis` hanya ENUM MASUK/KELUAR sementara kolom sumber juga mengizinkan PENYESUAIAN. V003 memiliki trigger berbeda yang mengubah saldo untuk PENYESUAIAN; V004 tidak menghapus nama trigger V003 secara eksplisit.

**Tidak dilakukan cutover pada tahap desain.** Sebelum Service menulis: verifikasi database/schema/engine/migration ledger dan semua trigger aktual; buat serta uji backup/restore; rekam saldo dan definisi trigger; hentikan seluruh jalur tulis; terapkan perubahan skema yang disetujui dengan `DROP TRIGGER` atas nama aktual yang diverifikasi; verifikasi trigger hilang; rekonsiliasi saldo; baru buka jalur Service. Ini bukan mekanisme disable/toggle.

Rollback trigger tidak otomatis aman: jika perlu pemulihan, hentikan Service dan semua jalur tulis, rekonsiliasi pergerakan setelah cutover, lalu tinjau restore atau pembuatan ulang definisi trigger melalui perubahan skema tersendiri. Jangan hidupkan dua penulis bersamaan.

## 9. Keputusan bisnis yang masih pending

1. Autentikasi `pengguna`, kebijakan password/reset, status akun, role per tindakan, dan approval.
2. Makna/tanggal efektif `stok_awal`, fungsi `stok_ditambahkan`, formula rekonsiliasi resmi dan definisi stok tersedia.
3. Presisi/rentang/pembulatan DECIMAL dan satuan yang boleh pecahan.
4. Semantik PENYESUAIAN, no-op, prosedur cutoff, alasan/bukti dan pemeriksa.
5. Jenis retur/kompensasi, batas dan eligibility retur, status kondisi/karantina, referensi header/detail, dan pola pembalikan.
6. Apakah tabel katalog satuan diperlukan atau validasi aplikasi cukup; alias dan dimensi.
7. Kebutuhan kemasan, isi parsial, kapasitas, varian, histori spesifikasi dan konversi otomatis.
8. Timestamp dan audit yang diwajibkan; kebutuhan harga historis.
9. Keadaan aktual CHECK, engine, FK, trigger, tabel Laravel pendukung, dan migration ledger.

## 10. Risiko dan hal yang harus ditinjau

- Menjalankan V001â€“V004 di atas dump final dapat mengulang/merusak evolusi skema; nama trigger yang tidak konsisten berisiko menyisakan atau menggandakan penulis stok.
- Menjalankan migration Laravel default tanpa pemeriksaan dapat membuat tabel autentikasi `users` yang tidak terhubung dengan `pengguna` atau berbenturan dengan objek yang sudah ada.
- Konversi INT ke DECIMAL tanpa pemeriksaan rentang, engine, CHECK, data, dan aplikasi dapat menyebabkan nilai hilang/terbatas atau saldo tidak cocok.
- Cascade delete pada transaksi dapat menghapus detail; controller CRUD generik berbahaya untuk posted.
- Salah menafsirkan jumlah penyesuaian sebagai target sekaligus pergerakan dapat menggandakan saldo.
- Tanpa source refs dan locking, retur/kompensasi paralel bisa melewati kuantitas yang dapat dibalik.
- Tanpa klasifikasi kondisi, retur rusak/karantina bisa dianggap tersedia.
- Perubahan satuan/kapasitas dapat mengubah arti histori jika tidak ada snapshot.

Dokumen ini adalah desain teknis untuk review, bukan migration atau keputusan bisnis final.
