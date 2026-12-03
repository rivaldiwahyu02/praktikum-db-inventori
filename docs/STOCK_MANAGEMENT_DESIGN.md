# Desain Pengelolaan Stok

**Status: draft untuk ditinjau.** Dokumen ini menjadi rancangan sebelum implementasi Laravel Service dan perubahan skema. Penyusunan dokumen tidak mengubah database, trigger, migration, model, atau kode aplikasi.

## 1. Tujuan dan keputusan dasar

- Laravel Service menjadi satu-satunya jalur aplikasi yang mengubah saldo stok.
- Database tetap menyimpan master barang, header transaksi, detail transaksi, dan saldo barang.
- Penulisan transaksi serta perubahan saldo harus atomik: seluruh transaksi berhasil atau seluruhnya dibatalkan.
- Kuantitas direncanakan mendukung pecahan dengan `DECIMAL`; presisi dan skala belum ditetapkan.
- Sebelum Laravel Service mulai menulis stok, trigger aktual harus dihapus dengan `DROP TRIGGER` dalam perubahan skema terdokumentasi, setelah backup, penghentian sementara jalur tulis, dan verifikasi trigger target.

## 2. Fakta skema dan kondisi yang diaudit

Metadata database MariaDB yang diperiksa menunjukkan:

- `barang.stok_awal`, `barang.stok_ditambahkan`, `barang.stok_tersedia`, dan `barang.stok_minimum` bertipe `INT(11) NOT NULL`.
- `detail_transaksi.jumlah` bertipe `INT(11) NOT NULL`.
- `transaksi.jenis` berisi `MASUK`, `KELUAR`, atau `PENYESUAIAN`.
- Relasi detail transaksi menunjuk ke transaksi dan barang.
- Eloquent model `Barang` sengaja tidak memasukkan tiga kolom saldo (`stok_awal`, `stok_ditambahkan`, `stok_tersedia`) ke `$fillable`.
- Satu trigger aktif terdeteksi: `trg_revisi_stok_before_insert`, `BEFORE INSERT` pada `detail_transaksi`. Trigger menambah `stok_ditambahkan` dan `stok_tersedia` untuk `MASUK`, mengurangi `stok_tersedia` untuk `KELUAR`, dan menolak pengeluaran yang melebihi saldo. Trigger ini tidak memiliki cabang untuk `PENYESUAIAN`.

Trigger tersebut masih merupakan penulis saldo saat detail dimasukkan. Jika Laravel Service juga mengubah saldo pada kondisi sekarang, stok dapat terhitung dua kali. Trigger perlu dihapus dengan `DROP TRIGGER` secara terencana sebelum service mengambil alih.

## 3. Peran data saldo dan transaksi

Rancangan awal untuk ditinjau:

- `stok_tersedia` adalah saldo operasional terkini yang dipakai untuk memeriksa kecukupan stok.
- `stok_awal` menyatakan saldo awal pada saat inventori dimulai atau saldo baseline yang ditetapkan. Makna historis dan tanggal efektifnya perlu dikonfirmasi.
- `stok_ditambahkan` adalah agregat penerimaan masuk sebagaimana perilaku trigger saat ini. Belum dipastikan apakah agregat ini harus memasukkan retur, koreksi, atau pembalikan transaksi.
- Baris `transaksi` dan `detail_transaksi` menjadi catatan pergerakan. Transaksi yang sudah diposting dan telah memengaruhi saldo **tidak boleh diedit atau dihapus langsung**. Koreksi harus dilakukan melalui transaksi kompensasi yang merujuk transaksi asal dan menyimpan alasan, pelaku, waktu, serta pergerakan pembalik sebagai jejak audit. Detail teknis penyimpanan referensi pembalik masih perlu disetujui karena kolom tersebut belum tersedia.

> **Perlu keputusan:** Skema saat ini menghapus detail secara cascade ketika header transaksi dihapus. Aplikasi harus mencegah penghapusan langsung atas transaksi yang sudah diposting. Mekanisme pembatalan/void dan kolom referensi transaksi pembalik belum tersedia dan perlu dirancang agar tidak menghapus jejak audit.

## 4. Tanggung jawab Laravel Service

Service yang diusulkan, misalnya `App\Services\StockManagementService`, menjadi satu-satunya pintu untuk mem-posting `MASUK`, `KELUAR`, dan `PENYESUAIAN`. Controller atau job tidak boleh memperbarui kolom saldo secara langsung.

Alur yang diusulkan untuk transaksi masuk/keluar:

1. Validasi jenis transaksi, pengguna, nomor transaksi, barang, dan kuantitas sebelum posting. Kuantitas per detail harus positif; jumlah pecahan mengikuti skala yang kelak disetujui.
2. Mulai transaksi database.
3. Ambil baris barang yang terdampak dengan kunci baris (`lockForUpdate`) dalam urutan `id_barang` yang konsisten. Gabungkan detail berulang untuk barang yang sama sebelum memvalidasi total kebutuhan.
4. Untuk `KELUAR`, pastikan saldo tersedia mencukupi untuk total kuantitas. Jika tidak, batalkan seluruh posting.
5. Simpan header dan detail transaksi serta perbarui saldo secara konsisten di dalam transaksi database yang sama.
6. Commit hanya setelah semua baris berhasil. Kegagalan pada satu detail harus me-rollback header, detail, dan semua perubahan saldo.

Untuk `MASUK`, rancangan awal adalah menambah `stok_tersedia` dan agregat `stok_ditambahkan`. Untuk `KELUAR`, rancangan awal adalah mengurangi `stok_tersedia`. Arti agregat `stok_ditambahkan` dan perlakuan retur tetap perlu disetujui.

### Semantik penyesuaian

Migration V003 pernah menetapkan `PENYESUAIAN` sebagai penggantian saldo dengan `jumlah` detail, sedangkan trigger revisi aktif tidak menangani jenis ini. Karena itu perilaku aktual sekarang berbeda dari sebagian migration lama.

**Usulan untuk ditinjau:** Perlakukan kuantitas penyesuaian sebagai hasil hitung fisik akhir (saldo target), bukan sebagai penambahan/pengurangan relatif. Simpan alasan dan petugas pada transaksi. Persetujuan atas makna ini diperlukan sebelum implementasi; skema saat ini tidak memiliki kolom arah atau delta penyesuaian.

## 5. Konsistensi, konkurensi, dan pengulangan permintaan

- Gunakan transaksi database InnoDB untuk mengikat header, detail, dan saldo.
- Kunci baris barang sebelum memeriksa saldo agar dua permintaan keluar bersamaan tidak sama-sama memakai saldo yang sama. Untuk transaksi multi-barang, kunci berdasarkan urutan ID untuk mengurangi risiko deadlock.
- Tangani deadlock dengan retry terbatas pada seluruh transaksi, bukan dengan mengulang sebagian perubahan.
- `nomor_transaksi` memiliki unique constraint, tetapi keunikan saja tidak cukup untuk idempotensi. Saat request dengan nomor yang sama dikirim ulang, bandingkan payload bisnis yang telah dinormalisasi—jenis transaksi, pengguna, keterangan/reason yang relevan, serta kumpulan detail barang dan kuantitas. Jika payload sama, kembalikan hasil transaksi yang sudah tersimpan tanpa mem-posting ulang stok. Jika payload berbeda, tolak sebagai konflik; jangan menimpa transaksi yang sudah diposting. Penanganan unique conflict saat request paralel juga harus membaca dan membandingkan transaksi pemenang sebelum memberi respons.
- Aturan normalisasi payload, termasuk urutan detail dan representasi kuantitas desimal, harus konsisten agar request yang sama tidak dianggap berbeda hanya karena urutan atau format angka.
- Hindari perhitungan kuantitas memakai floating point biner. Setelah presisi disepakati, validasi dan operasi harus menjaga presisi desimal database.
- Saat service menjadi pemilik stok, seluruh jalur tulis—HTTP, queue/job, import, command, dan proses administratif—harus menggunakan service yang sama.

## 6. Perubahan kuantitas ke DECIMAL

Kolom yang perlu dievaluasi untuk `DECIMAL` adalah:

- `barang.stok_awal`
- `barang.stok_ditambahkan`
- `barang.stok_tersedia`
- `barang.stok_minimum`
- `detail_transaksi.jumlah`

Semua kolom tersebut saat ini `INT`. `harga` sudah `DECIMAL(12,2)` dan merupakan nilai uang, sehingga bukan target perubahan kuantitas ini.

Presisi dan skala belum diputuskan. Tentukan berdasarkan satuan barang dan rentang operasional, termasuk apakah jumlah dapat memiliki pecahan berbeda menurut `satuan`. Jangan menetapkan tipe final sebelum pemilik proses menyetujui ketelitian, pembulatan, konversi satuan, dan batas kuantitas. Migrasi kelak perlu memeriksa data lama, nilai default, constraint, dan kompatibilitas trigger sebelum penerapan.

## 7. Cutover dari trigger ke Laravel Service

Cutover harus menjadi perubahan skema terencana yang ditinjau terpisah dari dokumen ini:

1. Jadwalkan jendela perubahan dan hentikan sementara semua jalur tulis stok, termasuk aplikasi, job, import, dan proses administratif.
2. Buat dan verifikasi backup database. Simpan definisi trigger aktual serta rekam saldo dan hasil rekonsiliasi sebelum perubahan.
3. Verifikasi kembali database target, nama trigger, tabel/event/timing, isi trigger, serta ketiadaan penulis stok lain. Nama trigger yang terverifikasi saat audit adalah `trg_revisi_stok_before_insert`; V004 tidak menyebut nama trigger V003 secara tepat, jadi jangan mengandalkan daftar DROP pada migration lama.
4. Terapkan perubahan skema yang telah ditinjau dengan perintah `DROP TRIGGER trg_revisi_stok_before_insert` terhadap trigger aktual yang sudah diverifikasi. Ini adalah penghapusan trigger melalui DDL, bukan toggle disable/enable. Jangan mengedit atau menjalankan V001–V004 secara ad hoc sebagai cutover.
5. Verifikasi trigger tersebut tidak lagi terdaftar sebelum membuka jalur tulis Laravel Service. Pastikan hanya service yang mengubah saldo dan cocokkan saldo hasil rekonsiliasi.
6. Buka kembali jalur tulis hanya setelah metadata, saldo sampel, dan hasil rekonsiliasi lulus pemeriksaan.
7. Jika pemulihan diperlukan, jangan menganggap trigger dapat diaktifkan kembali dengan toggle. Hentikan service dan seluruh jalur tulis, rekonsiliasi data, lalu tinjau secara eksplisit apakah definisi trigger perlu dibuat ulang dari backup melalui perubahan skema terpisah. Pembuatan ulang trigger tidak otomatis aman setelah service sempat mem-posting transaksi.

**Status saat dokumen ini dibuat:** Trigger belum diubah dan database belum dimigrasikan. Belum ada cutover.

## 8. Pemeriksaan penerimaan sebelum penggunaan

Sebelum service dipakai pada database inventori, pengujian terisolasi perlu membuktikan:

- Masuk menambah saldo dan agregat sesuai kebijakan.
- Keluar yang cukup mengurangi saldo; keluar yang tidak cukup menolak seluruh transaksi tanpa meninggalkan header/detail parsial.
- Penyesuaian mengikuti semantik yang telah disetujui.
- Kuantitas pecahan tersimpan dan dihitung tepat pada skala yang dipilih.
- Permintaan paralel tidak membuat saldo negatif.
- Pengiriman ulang permintaan yang sama tidak mengubah stok dua kali.
- Kegagalan di tengah transaksi me-rollback semua perubahan.
- Jalur tulis selain service tidak dapat memperbarui saldo secara diam-diam.
- Rekonsiliasi saldo hasil posting sesuai dengan baseline dan rangkaian pergerakan.

Pengujian tersebut merupakan rencana; tidak dijalankan saat audit/desain ini.

## 9. Keputusan yang masih memerlukan persetujuan

1. Presisi dan skala `DECIMAL` untuk tiap kolom kuantitas.
2. Makna resmi `stok_awal` dan apakah `stok_ditambahkan` harus mencakup retur/koreksi.
3. Semantik `PENYESUAIAN` dan format alasan/auditnya.
4. Mekanisme skema/aplikasi untuk void dan referensi transaksi kompensasi; larangan mengedit atau menghapus transaksi yang sudah diposting tetap berlaku.
5. Normalisasi payload dan implementasi pemeriksaan idempotensi, termasuk aturan detail barang berulang.
6. Rekonsiliasi saldo yang ada sebelum cutover dan langkah pemulihan.

Setelah reviewer menyetujui desain, `docs/DEVELOPMENT_LOG.md` dapat diperbarui untuk mencatat penyelesaian Tahap 4.3. Persetujuan dan pembaruan log itu belum dilakukan.
