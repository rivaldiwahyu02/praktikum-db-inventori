# Analisis Kesenjangan Database

**Tahap:** 4.4.6.4 â€” Database gap analysis
**Status:** Analisis dokumentasi; rekomendasi perubahan skema belum disetujui.

## 1. Tujuan dan ruang lingkup

Dokumen ini membandingkan kebutuhan website inventori kafe Laravel 13 dengan struktur yang tertulis di `db_inventori_kolaborasi.sql`, migration praktikum V001â€“V004, lima model Eloquent, scaffold Laravel di `web/`, blueprint, serta kebijakan stok, kuantitas, kemasan, retur, dan kompensasi.

> **Batas bukti:** audit ini memeriksa berkas repository dan dokumentasi, bukan melakukan introspeksi pada server MariaDB aktif. â€œDitemukan pada dumpâ€ berarti tertulis pada file dump, bukan jaminan bahwa database target saat ini identik. Klaim audit aktif sebelumnya dicatat sebagai laporan terdahulu dan perlu diverifikasi ulang sebelum perubahan.

Klasifikasi temuan:

- **SUDAH TERSEDIA:** elemen yang terlihat pada dump atau aplikasi saat ini.
- **WAJIB SEBELUM IMPLEMENTASI:** perlu dipastikan atau dirancang sebelum fitur terkait menulis data/stok secara aman.
- **DIPERLUKAN PADA TAHAP LANJUTAN:** dibutuhkan untuk fitur tertentu, tetapi tidak menghalangi pembacaan atau tahap awal tanpa penulisan.
- **OPSIONAL:** peningkatan yang dapat ditunda berdasarkan kebutuhan bisnis.

Klasifikasi ini tidak menyetujui perubahan skema. Nama atribut/tabel tambahan di bagian rekomendasi hanya menggambarkan kebutuhan konseptual.

## 2. Ringkasan kondisi database

Dump menyatakan lima tabel: `kategori`, `pengguna`, `barang`, `transaksi`, dan `detail_transaksi`, dengan FK antar master, header, dan detail. Unique key tersedia untuk nama kategori, username, kode barang, dan nomor transaksi. Fungsi dasar master dan header/detail transaksi mempunyai representasi.

Namun, struktur dump tidak mendukung autentikasi lewat `pengguna`, status transaksi, relasi sumber retur/kompensasi, pemisahan barang layak/karantina, atau data audit stock opname yang terpisah. Kolom stok dan jumlah detail masih `INT(11)`; `DECIMAL(12,3)` adalah rekomendasi sebelumnya yang belum disetujui.

### Batas fakta dan perbedaan sumber

- Dump tidak menampilkan `CHECK`, sementara V001â€“V002 mendefinisikan CHECK harga/stok/jumlah. Status pada target aktif harus diverifikasi.
- Dump memuat `trg_revisi_stok_before_insert`; V003 membuat `trg_validasi_dan_update_stok` dengan semantik berbeda. V004 mencoba menghapus dua nama lain dan tidak menyebut nama trigger V003.
- Audit terdahulu melaporkan trigger revisi terdeteksi aktif. Audit berkas ini tidak terhubung ke database aktif; definisi dan status trigger target perlu diperiksa ulang.
- Blueprint masih membuka kemungkinan edit/batal transaksi â€œsesuai status/aturanâ€ dan menyebut trigger â€œdinonaktifkan/dihapusâ€. Ini perlu diselaraskan dengan kebijakan transaksi posted immutable dan cutover terdokumentasi memakai `DROP TRIGGER` setelah backup, penghentian jalur tulis, serta verifikasi.
- Dump tidak menyatakan engine pada definisi `barang` dan `detail_transaksi`; jangan menganggap engine aktual tanpa pemeriksaan.

## 3. Audit lima tabel menurut SQL dump

Tipe di bawah adalah yang tertulis pada dump. `AUTO_INCREMENT` ditetapkan dalam bagian `ALTER TABLE`. Dump tidak menunjukkan `created_at`/`updated_at` pada tabel-tabel ini.

### `kategori`

| Kolom | Tipe | Null/default |
|---|---|---|
| `id_kategori` | `INT(11)` | `NOT NULL`, `AUTO_INCREMENT`, PK |
| `nama_kategori` | `VARCHAR(80)` | `NOT NULL`, unique |
| `jenis_bahan` | `ENUM('PRIMER','SEKUNDER')` | `NOT NULL DEFAULT 'PRIMER'` |
| `satuan_basis` | `VARCHAR(30)` | `NOT NULL DEFAULT 'Unit'` |

FK keluar: tidak ada. CHECK tidak tertulis. Engine: InnoDB.

### `pengguna`

| Kolom | Tipe | Null/default |
|---|---|---|
| `id_user` | `INT(11)` | `NOT NULL`, `AUTO_INCREMENT`, PK |
| `nama_lengkap` | `VARCHAR(100)` | `NOT NULL` |
| `username` | `VARCHAR(50)` | `NOT NULL`, unique |
| `role` | `ENUM('ADMIN','PETUGAS','MANAJER')` | `NOT NULL DEFAULT 'PETUGAS'` |

FK keluar: tidak ada. CHECK tidak tertulis. Engine: InnoDB. Tidak ada password/hash, email, status akun, atau timestamp. Enum role hanya menyimpan label, bukan menerapkan otorisasi.

### `barang`

| Kolom | Tipe | Null/default |
|---|---|---|
| `id_barang` | `INT(11)` | `NOT NULL`, `AUTO_INCREMENT`, PK |
| `kode_barang` | `VARCHAR(30)` | `NOT NULL`, unique |
| `nama_barang` | `VARCHAR(120)` | `NOT NULL` |
| `satuan` | `VARCHAR(20)` | `NOT NULL DEFAULT 'pcs'` |
| `id_kategori` | `INT(11)` | `NOT NULL`, FK |
| `harga` | `DECIMAL(12,2)` | `NOT NULL DEFAULT 0.00` |
| `stok_awal` | `INT(11)` | `NOT NULL DEFAULT 0` |
| `stok_ditambahkan` | `INT(11)` | `NOT NULL DEFAULT 0` |
| `stok_tersedia` | `INT(11)` | `NOT NULL DEFAULT 0` |
| `stok_minimum` | `INT(11)` | `NOT NULL DEFAULT 5` |

FK: `id_kategori` â†’ `kategori.id_kategori`, `ON UPDATE CASCADE`; aksi delete tidak dinyatakan di dump. CHECK tidak tertulis. Engine tidak dinyatakan. Satuan berupa teks tanpa kamus/validasi terkontrol; tidak ada mode stok langsung/kemasan, kapasitas, atau versi spesifikasi. Harga tidak menyatakan secara eksplisit basis satuannya dan tidak menyimpan biaya historis.

### `transaksi`

| Kolom | Tipe | Null/default |
|---|---|---|
| `id_transaksi` | `INT(11)` | `NOT NULL`, `AUTO_INCREMENT`, PK |
| `nomor_transaksi` | `VARCHAR(40)` | `NOT NULL`, unique |
| `tanggal` | `DATETIME` | `NOT NULL DEFAULT CURRENT_TIMESTAMP` |
| `jenis` | `ENUM('MASUK','KELUAR','PENYESUAIAN')` | `NOT NULL` |
| `id_user` | `INT(11)` | `NOT NULL`, FK |
| `keterangan` | `TEXT` | `NULL`, tanpa default eksplisit |

FK: `id_user` â†’ `pengguna.id_user`, `ON UPDATE CASCADE`; aksi delete tidak dinyatakan. CHECK tidak tertulis. Engine: InnoDB. Tidak terlihat status draft/posted/void, referensi asal, alasan terstruktur/wajib, pemeriksa/penyetuju, waktu posting terpisah, atau snapshot satuan/kapasitas. Nomor unik belum cukup untuk idempotensi payload.

### `detail_transaksi`

| Kolom | Tipe | Null/default |
|---|---|---|
| `id_detail` | `INT(11)` | `NOT NULL`, `AUTO_INCREMENT`, PK |
| `id_transaksi` | `INT(11)` | `NOT NULL`, FK |
| `id_barang` | `INT(11)` | `NOT NULL`, FK |
| `jumlah` | `INT(11)` | `NOT NULL` |

FK: `id_transaksi` â†’ `transaksi.id_transaksi` (`ON DELETE CASCADE`, `ON UPDATE CASCADE`); `id_barang` â†’ `barang.id_barang` (`ON UPDATE CASCADE`, aksi delete tidak dinyatakan). CHECK tidak tertulis. Engine tidak dinyatakan. Tidak ada unique pada `(id_transaksi,id_barang)`, sehingga baris barang berulang mungkin tersimpan; validasi stok harus memakai total agregat. Satuan/snapshot barang, kondisi retur, referensi detail asal, dan pasangan target/delta penyesuaian tidak tersedia.

### Relasi dan indeks

| Relasi | FK pada dump | Catatan |
|---|---|---|
| kategori 1â€”N barang | `barang.id_kategori` â†’ `kategori.id_kategori` | Indeks FK tersedia. |
| pengguna 1â€”N transaksi | `transaksi.id_user` â†’ `pengguna.id_user` | Hanya satu identitas pengguna per header. |
| transaksi 1â€”N detail | `detail_transaksi.id_transaksi` â†’ `transaksi.id_transaksi` | Delete header menghapus detail secara cascade pada dump. |
| barang 1â€”N detail | `detail_transaksi.id_barang` â†’ `barang.id_barang` | Menyimpan item dan kuantitas historis. |

Unique yang tertulis: `nama_kategori`, `username`, `kode_barang`, `nomor_transaksi`. PK dan indeks FK juga ditetapkan.

## 4. Perbedaan dump, migration, dan dokumentasi

| Pokok | Dump | Migration/dokumen | Dampak |
|---|---|---|---|
| Saldo barang | `stok_awal`, `stok_ditambahkan`, `stok_tersedia`, semua INT. | V001 membuat `stok`; V004 mengganti nama menjadi `stok_tersedia` serta menambah kolom saldo lain. | Migration lama adalah evolusi, bukan target yang aman dijalankan ulang pada dump final. |
| Kategori/satuan | Kolom `jenis_bahan`, `satuan_basis`, dan `barang.satuan` tersedia. | Ditambahkan oleh V004. | Belum ada kamus satuan atau validasi konsistensi kategoriâ€“barang. |
| CHECK | Tidak tampak pada dump. | V001 CHECK `harga >= 0`, `stok >= 0`; V002 CHECK `jumlah > 0`. | Verifikasi metadata target sebelum mengandalkan batas SQL. |
| Delete FK | Dump menyatakan cascade transaksiâ†’detail; aksi delete FK lain tidak eksplisit. | V001â€“V002 menyatakan RESTRICT untuk kategoriâ†’barang, penggunaâ†’transaksi, barangâ†’detail. | Verifikasi target; cascade dapat menghilangkan detail transaksi jika header posted terhapus. |
| Trigger | `trg_revisi_stok_before_insert`: MASUK menambah dua saldo, KELUAR mengurangi saldo/menolak kekurangan; tidak ada cabang PENYESUAIAN. Variabel lokal enum hanya mencantumkan MASUK/KELUAR. | V003 membuat `trg_validasi_dan_update_stok` pada kolom lama `stok` dan mengganti saldo untuk PENYESUAIAN. V004 mencoba menghapus `trg_validasi_stok` dan `before_insert_detail_transaksi`, bukan nama V003. | Hasil menjalankan migration berurutan tidak boleh diasumsikan sama dengan dump. Verifikasi semua trigger aktual sebelum cutover. |
| Engine | kategori, pengguna, transaksi menyebut InnoDB; barang/detail tidak mencantumkan engine. | V001â€“V002 menyebut InnoDB. | Perlu verifikasi engine aktual sebelum mengandalkan transaksi/lock. |
| Kondisi live | Dump adalah snapshot file. | Audit terdahulu melaporkan trigger aktif; `DATABASE_DOCUMENTATION.md` mencatat tidak ada koneksi live pada penyusunannya. | Audit ini tidak mengonfirmasi ulang database aktif. |

## 5. Autentikasi dan hak akses

**SUDAH TERSEDIA:** `pengguna` mempunyai nama lengkap, username unik, dan enum role ADMIN/PETUGAS/MANAJER. Ini adalah identitas operasional dasar, belum autentikasi.

**WAJIB SEBELUM LOGIN:** tidak ada password/hash, email/reset, atau status aktif/nonaktif. `Pengguna` adalah `Model`, bukan `Authenticatable`. `web/config/auth.php` memakai `App\Models\User` pada provider `users`; model scaffold `User` menggunakan tabel default `users`, dan migration Laravel membuat `users`, `password_reset_tokens`, serta `sessions`. Tabel `users` tidak ada dalam lima tabel dump. Jadi scaffold saat ini tidak mengautentikasi identitas `pengguna`.

Sebelum login, pilih desain: autentikasi terhadap `pengguna` dengan kredensial aman dan provider/model sesuai, atau tabel autentikasi terpisah dengan hubungan eksplisit ke pengguna inventori. Password harus di-hash, akun nonaktif ditolak, alur reset aman, dan role ditegakkan oleh middleware/policy. Enum role sendiri tidak membatasi akses. Matriks role di blueprint masih rancangan awal; tindakan per role dan aturan pemeriksa/pembuat masih pending.

## 6. Master data barang

**SUDAH TERSEDIA:** kode unik, nama, kategori/FK, satuan, harga saat ini, empat kolom saldo, serta relasi dasar. Lima model Eloquent ada, menyebut tabel/PK, mematikan timestamps, dan mendefinisikan fillable/relasi; `Transaksi` mencast `tanggal`. `Barang::$fillable` mengecualikan saldo awal, tambahan, dan tersedia sehingga mass assignment biasa tidak menulis saldo.

- **WAJIB SEBELUM KUANTITAS PECAHAN:** saldo dan detail masih INT pada dump. Setujui presisi, skala, maksimum, pembulatan dan aturan satuan sebelum migrasi. `DECIMAL(12,3)` belum final dan validasi aplikasi tetap harus menolak pecahan untuk unit diskret.
- **DIPERLUKAN PADA TAHAP LANJUTAN:** kamus satuan, mode langsung/kemasan, kapasitas terverifikasi, varian ukuran dan versi/snapshot kapasitas hanya jika fitur kemasan/konversi dipilih.
- **PERLU KEPUTUSAN:** makna/tanggal efektif saldo awal, agregat tambahan, saldo tersedia, ambang minimum, satuan dan basis harga. Jangan menafsirkan ulang data lama dari nama barang.
- Audit kuantitas mencatat potensi mismatch: kategori 14 berlabel basis Pcs sementara Garam Dapur mempunyai satuan kg. Pemilik data perlu memastikan sisi mana yang benar sebelum koreksi.

`harga` berada di master barang, bukan pada detail transaksi. Jika harga berubah, biaya historis tidak dapat direkonstruksi. Harga historis merupakan **DIPERLUKAN PADA TAHAP LANJUTAN** hanya bila valuasi/biaya masuk ruang lingkup; bukan prasyarat laporan jumlah stok.

## 7. Transaksi inventori

| Fitur | Dukungan saat ini | Kesenjangan/klasifikasi |
|---|---|---|
| MASUK/KELUAR | Enum, header/detail, saldo tersedia; trigger dalam dump menangani keduanya. | **WAJIB SEBELUM PENULISAN:** verifikasi trigger target dan cutover; tetapkan saldo, DECIMAL, validasi, idempotensi dan konkurensi. Belum ada service transaksi. |
| Stock opname/PENYESUAIAN | Enum menyediakan PENYESUAIAN. V003 mengganti saldo ke `jumlah`; trigger dump tidak menanganinya. | **WAJIB SEBELUM FITUR:** putuskan input fisik akhir vs delta dan audit sebelum/target/delta/sesudah. CHECK V002 `jumlah > 0` mungkin tidak mewakili target nol atau delta bertanda. |
| Detail barang berulang | Dapat disimpan karena tidak ada unique transaksiâ€“barang. | **SUDAH TERSEDIA** untuk penyimpanan; service wajib memvalidasi total agregat. Kebijakan gabung/tetap terpisah masih pending. |
| Edit/hapus posted | Dump cascade menghapus detail bila header transaksi dihapus. | **WAJIB SEBELUM EXPOSURE DELETE/UPDATE:** tegakkan immutable untuk transaksi posted dan verifikasi FK target. |
| Retur/kompensasi | `keterangan` dan nomor unik tersedia; referensi asal tidak ada. | **WAJIB SEBELUM FITUR:** rancang asal, kuantitas parsial/kumulatif, jenis, alasan, kondisi dan status audit. |

Laravel Service adalah satu-satunya penulis saldo **setelah** cutover disetujui dan dilakukan. Sampai trigger target dihapus terencana dan diverifikasi, service tidak boleh menulis saldo bersamanya.

## 8. Retur dan kompensasi

Skema yang terlihat belum mendukung penelusuran penuh atas:

- Retur pemakai ke `KELUAR` asal dan kondisi barang layak/rusak/karantina. Hanya barang yang disetujui layak boleh menambah stok yang dapat dikeluarkan.
- Retur pemasok ke `MASUK` asal, alasan, dan kuantitas yang masih dapat diretur setelah retur sebelumnya.
- Kompensasi penuh/sebagian ke transaksi asal tanpa mengubah transaksi posted asal.

Enum transaksi hanya MASUK/KELUAR/PENYESUAIAN. Perluasan enum atau penggunaan jenis lama untuk event baru belum diputuskan. Status posted, referensi asal, alasan terstruktur, pemeriksaan kondisi, status karantina, dan agregat jumlah yang sudah dikembalikan tidak ditunjukkan pada dump. `keterangan` nullable bukan substitusi terstruktur.

**WAJIB SEBELUM FITUR retur/koreksi:** putuskan jenis event, referensi header/detail asal, batas kumulatif, arah saldo, dan pemisahan barang layak/ditahan. Workflow approval, lampiran bukti, dan laporan retur per pihak **DIPERLUKAN PADA TAHAP LANJUTAN** bila disepakati.

## 9. Audit dan integritas data

### Tersedia dalam dump

Nomor transaksi unik, tanggal, jenis, satu pengguna header, keterangan nullable, FK, detail barang/jumlah, serta trigger BEFORE INSERT yang menangani MASUK/KELUAR dan menolak KELUAR melebihi saldo.

### Kesenjangan

- **WAJIB SEBELUM POSTING:** rekonsiliasi saldo dengan ledger; idempotensi nomor plus kesamaan payload; header/detail/saldo atomik; row locking. Pastikan engine aktual mendukung transaksi dan locking yang diharapkan.
- **WAJIB SEBELUM RETUR/KOREKSI:** immutable posted dan proteksi terhadap cascade; referensi asal dan perhitungan jumlah terkait.
- **DIPERLUKAN PADA TAHAP LANJUTAN:** timestamp dibuat/diposting, pemeriksa/penyetuju, status, alasan terstruktur, histori perubahan, kondisi barang, snapshot satuan/kapasitasâ€”hanya yang diperlukan untuk proses audit yang disetujui.
- Tidak ada `created_at`/`updated_at` pada tabel inventori. `transaksi.tanggal` bukan bukti waktu dibuat atau diposting secara terpisah.
- CHECK, engine, dan beberapa aksi delete FK berbeda antara dump dan migration; verifikasi target.

Jangan menambah field audit hanya karena lazim. Referensi asal diperlukan bila retur/kompensasi dipilih; status/kondisi diperlukan bila stok karantina dipisah. Tentukan kebutuhan bisnis dan audit trail dahulu.

## 10. Kebutuhan laporan

| Laporan | Dukungan | Kesenjangan |
|---|---|---|
| Persediaan saat ini | `barang.stok_tersedia`, satuan, kategori tersedia. | Semantik saldo/satuan dan rekonsiliasi harus jelas. |
| Barang masuk/keluar | Riwayat detail dapat dijoin dengan tanggal, jenis, pengguna; query contoh tersedia. | Tidak ada biaya per transaksi; pola query/skala dapat memerlukan indeks setelah diukur. |
| Stok minimum | Kolom minimum ada; query contoh membandingkan tersedia <= minimum. | Pastikan unit dan definisi available (karantina/reservasi) konsisten. |
| Penyesuaian | Dapat disaring dari enum. | Semantik dan audit target/delta/sebelum/sesudah belum memadai. |
| Retur/kompensasi | Tidak dapat diidentifikasi andal dari jenis dan referensi yang ada. | Perlu event/referensi dan aturan yang disetujui; jangan infer dari keterangan. |
| Aktivitas pengguna | `id_user` dan tanggal transaksi ada. | Tidak ada waktu create/post terpisah, pemeriksa, status, login atau histori edit; laporan lengkap perlu data tambahan. |

`queries/laporan_inventori.sql` berisi contoh laporan saldo dan riwayat detail. `queries/test_scenarios.sql` berisi INSERT untuk skenario stok keluar berlebih; tidak dijalankan dalam analisis ini.

## 11. Ringkasan gap dan prioritas

| Area | Kategori | Dampak/rekomendasi |
|---|---|---|
| Master, FK, unique dasar | SUDAH TERSEDIA | Dapat menjadi dasar baca/master CRUD terbatas dengan integritas FK. |
| Lima model Eloquent | SUDAH TERSEDIA | Cocok dengan tabel/PK relasi terdokumentasi; tetap gunakan jalur khusus untuk saldo. |
| Autentikasi inventori | WAJIB SEBELUM IMPLEMENTASI LOGIN | Pilih provider/tabel, hash password, status akun, reset dan kebijakan role; scaffold memakai `users`, bukan `pengguna`. |
| Trigger dan penulis tunggal | WAJIB SEBELUM PENULISAN STOK | Verifikasi target; cutover terdokumentasi setelah backup, stop-write dan rekonsiliasi. |
| Kuantitas pecahan | WAJIB SEBELUM TRANSAKSI PECAHAN | Putuskan presisi, skala, rentang, rounding; migrasikan kolom kuantitas secara konsisten. |
| Saldo dan penyesuaian | WAJIB SEBELUM PENYESUAIAN | Tetapkan semantik baseline/agregat, target/delta, nol dan jejak audit. |
| Retur/kompensasi | WAJIB SEBELUM FITUR TERSEBUT | Tentukan relasi asal, jenis/status, kuantitas kumulatif, alasan dan kondisi barang. |
| Immutability posted | WAJIB SEBELUM EXPOSURE DELETE/UPDATE | Lindungi header cascade/detail; jangan hapus transaksi posted. |
| Kemasan dan konversi | DIPERLUKAN PADA TAHAP LANJUTAN | Berlaku bila mode kemasan/isi parsial disetujui; perlu kapasitas terverifikasi dan histori. |
| Audit waktu/status/approval | DIPERLUKAN PADA TAHAP LANJUTAN | Tambah hanya sesuai proses yang disetujui. |
| Harga historis | DIPERLUKAN PADA TAHAP LANJUTAN | Perlu hanya untuk biaya/valuasi historis, tidak untuk laporan jumlah dasar. |
| Timestamps CRUD master | OPSIONAL | `created_at`/`updated_at` untuk kategori/barang tidak wajib bagi fungsi inti; pertimbangkan hanya bila tampilan umur data atau kebutuhan pemeliharaan katalog memerlukannya. Ini tidak menggantikan audit transaksi append-only. |
| Laporan saldo/riwayat dasar | SUDAH TERSEDIA | Query awal ada, setelah saldo dan unit direkonsiliasi. |

## 12. Rekomendasi prioritas perubahan/desain

Berikut tahapan desain/verifikasi, bukan izin menerapkan perubahan:

1. Verifikasi metadata database target: tabel/kolom, engine, CHECK, aksi FK, trigger dan migration ledger; rekonsiliasi dengan dump.
2. Finalisasi keputusan saldo, satuan, pecahan, adjustment, retur dan kompensasi tanpa mengubah histori sebelum pemetaan disetujui.
3. Finalisasi autentikasi dan matriks akses sebelum login.
4. Rancang hanya perubahan minimum untuk workflow yang disetujui: relasi retur/kompensasi, posted immutability, kondisi/karantina, serta audit yang diwajibkan.
5. Rancang migrasi kuantitas konsisten setelah presisi/rentang/pembulatan disetujui; audit konversi data dan rekonsiliasi sebelum/sesudah.
6. Rencanakan cutover trigger dengan backup, stop-write semua jalur, `DROP TRIGGER` aktual yang diverifikasi, pemeriksaan pasca-perubahan dan rekonsiliasi; baru kemudian Service menjadi satu-satunya penulis.
7. Implementasikan pembacaan/master data terbatas terlebih dahulu; aktifkan fitur tulis satu per satu setelah prasyaratnya lulus.

## 13. Keputusan pending

1. Autentikasi melalui `pengguna` atau tabel auth terpisah; password, akun aktif, reset dan relasi identitas.
2. Hak ADMIN/PETUGAS/MANAJER dan maker-checker.
3. Makna `stok_awal`, `stok_ditambahkan`, `stok_tersedia`, `stok_minimum`.
4. Presisi DECIMAL, batas nilai, rounding dan satuan yang menerima pecahan.
5. Semantik PENYESUAIAN dan representasi fisik akhir/delta/audit.
6. Retur pemakai/pemasok, karantina, batas retur, referensi asal dan pola kompensasi.
7. Jenis transaksi/status untuk draf, posted, void, retur dan kompensasi.
8. Perlindungan transaksi posted dari delete cascade dan perubahan langsung.
9. Kebutuhan kemasan/isi parsial/konversi dan harga historis untuk versi pertama.
10. Skema, trigger, engine, CHECK dan aksi FK yang benar-benar berlaku pada database aktif.

## 14. Kesimpulan dan kesiapan

Repository memiliki Laravel 13 di `web/`, lima model inti, dan struktur relasi dasar dalam dump. Pembacaan dan UI/master data terbatas dapat direncanakan setelah target data diverifikasi.

Repository **belum siap untuk menulis transaksi stok, autentikasi pengguna inventori, penyesuaian, retur, atau kompensasi** tanpa menutup prasyarat terkait. Hambatan utama: autentikasi masih ke `users`; trigger/cutover target belum diverifikasi ulang; kuantitas masih integer; semantik saldo/adjustment belum final; dan skema yang terlihat tidak menyimpan status/referensi/kondisi yang diperlukan untuk retur serta koreksi terlacak.

Langkah aman berikutnya adalah meninjau temuan dan keputusan pending, kemudian melakukan verifikasi metadata live secara baca-saja dan memfinalisasi desain konseptual. Dokumen ini tidak mengubah struktur atau menetapkan keputusan bisnis final.
