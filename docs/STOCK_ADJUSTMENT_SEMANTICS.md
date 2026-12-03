# Semantik Transaksi PENYESUAIAN Stok

**Tahap:** 4.4.6.2 — Finalisasi semantik `PENYESUAIAN` stok  
**Status:** Rekomendasi untuk ditinjau; semantik bisnis dan perubahan skema belum disetujui.

Dokumen ini melengkapi `docs/STOCK_BALANCE_SEMANTICS.md` dan `docs/STOCK_AND_TRANSACTION_POLICIES.md`. Isinya menganalisis penyesuaian berdasarkan hasil hitung fisik tanpa mengubah database, trigger, migration, model, atau kode aplikasi.

## 1. Rekomendasi mekanisme stock opname

### Model input: jumlah fisik aktual

Untuk stock opname, petugas memasukkan **jumlah fisik aktual** barang dalam satuan stok barang. Sistem mengambil saldo tercatat pada waktu posting, lalu menghitung:

```text
selisih (delta) = jumlah fisik aktual - saldo tercatat sebelum penyesuaian
```

Rekomendasi teknis adalah menjadikan jumlah fisik aktual sebagai input, sedangkan delta merupakan hasil hitung sistem. Pendekatan ini mengurangi risiko salah tanda delta dan membuat hasil hitung fisik mudah dibandingkan dengan saldo sistem.

### Tanda selisih

| Hasil perhitungan | Makna | Dampak saldo yang direkomendasikan |
|---|---|---|
| Delta positif | Fisik lebih banyak dari saldo tercatat. | Naikkan saldo ke jumlah fisik yang diverifikasi. Catat sebab selisih; jangan otomatis menganggapnya penerimaan `MASUK`. |
| Delta negatif | Fisik lebih sedikit dari saldo tercatat. | Turunkan saldo ke jumlah fisik yang diverifikasi. Catat sebab selisih; jangan simpan saldo negatif. |
| Delta nol | Hasil hitung sama dengan saldo tercatat. | Tidak ada perubahan saldo. Dapat dicatat sebagai hasil stock opname/no-op bila audit memerlukannya dan sistem dapat merepresentasikannya. |

Jumlah fisik adalah kuantitas aktual dan harus **nonnegatif**. Delta boleh bertanda positif, negatif, atau nol sebagai hasil perbandingan internal; delta tidak boleh disalahartikan sebagai jumlah fisik.

### Urutan proses yang disarankan

1. Tentukan barang, satuan, waktu/cut-off penghitungan, dan petugas yang melakukan hitung. Pastikan penghitungan dilakukan dalam satuan stok barang yang benar.
2. Masukkan jumlah fisik aktual; tolak nilai negatif, satuan yang tidak sesuai, dan skala pecahan yang melanggar aturan satuan yang telah disetujui.
3. Dalam database transaction, kunci baris barang (`lockForUpdate`) dan baca saldo terkini sebelum penyesuaian.
4. Pastikan saldo terkini dan hasil fisik mengacu ke cut-off yang sama. Jika pergerakan stok terjadi di antara waktu hitung dan posting, rekonsiliasi pergerakan tersebut atau lakukan hitung ulang; jangan menimpa saldo terbaru dengan hitungan yang sudah kedaluwarsa.
5. Hitung delta terhadap saldo yang telah dikunci. Simpan header/detail dan perbarui `stok_tersedia` secara atomik. Kegagalan pada satu tahap harus me-rollback seluruh posting.
6. Terapkan **satu** cara pembaruan saldo: set saldo menjadi jumlah fisik yang diverifikasi, atau tambahkan delta ke saldo sebelum. Keduanya ekuivalen jika saldo/cut-off sama, tetapi jangan melakukan keduanya dalam satu posting.
7. Simpan jejak audit yang cukup sebelum commit. Transaksi posted tidak boleh diedit atau dihapus langsung.

`lockForUpdate` mencegah posting bersamaan membaca dan menggunakan saldo yang sama, tetapi tidak otomatis membekukan stok selama kegiatan menghitung fisik. Jendela stock opname, penghentian sementara pergerakan barang, atau pencatatan pergerakan selama hitung harus ditentukan dalam prosedur operasional.

## 2. Dampak pada saldo dan kolom barang

- **`stok_tersedia`:** berubah menjadi jumlah fisik akhir yang telah diverifikasi (atau ekuivalen: saldo terkunci ditambah delta). Pembaruan dilakukan tepat satu kali oleh Laravel Service setelah cutover trigger yang direncanakan.
- **`stok_awal`:** tidak berubah akibat stock opname rutin. Kolom ini direkomendasikan sebagai baseline bertanggal; rebaseline adalah proses terpisah yang memerlukan persetujuan dan jejak audit.
- **`stok_ditambahkan`:** tidak otomatis bertambah karena selisih positif. Selisih fisik bukan bukti bahwa barang diterima sebagai transaksi `MASUK`. Makna agregat penerimaan ini masih pending; jangan gunakan untuk menambah `stok_tersedia` sekali lagi.
- **`stok_minimum`:** tidak berubah akibat stock opname. Ambang restock adalah parameter kebijakan terpisah.

Rumus konseptual ledger pada `STOCK_BALANCE_SEMANTICS.md` tetap menunggu definisi final baseline, retur, kompensasi, penyesuaian, dan reservasi. Dokumen ini tidak menetapkan formula final maupun perubahan kolom. Untuk menghindari penghitungan ganda, catat jumlah fisik dan delta sebagai data audit, tetapi jangan menjumlahkan target fisik dan delta bersama-sama ke saldo.

## 3. Informasi transaksi dan jejak audit

### Informasi yang sudah tersedia menurut dokumentasi skema

Dokumentasi skema menyebut header `transaksi` memiliki:

- `nomor_transaksi` (unik),
- `tanggal` (`DATETIME`),
- `jenis` (termasuk `PENYESUAIAN`),
- `id_user`,
- `keterangan` yang dapat `NULL`.

Detail memiliki `id_transaksi`, `id_barang`, dan `jumlah`. Dokumentasi dump dan migration berbeda pada beberapa constraint; status constraint aktual perlu diverifikasi. Skema terdokumentasi tidak menunjukkan kolom khusus terpisah untuk saldo sebelum, hasil fisik, delta, saldo sesudah, alasan wajib/terstruktur, cut-off stock opname, atau referensi koreksi.

### Data audit yang direkomendasikan

Untuk setiap hasil stock opname/penyesuaian, catat atau pastikan dapat ditelusuri:

- nomor transaksi, barang, satuan, waktu/cut-off hitung dan waktu posting;
- pengguna pencatat dan, jika berbeda, petugas penghitung/pemeriksa;
- saldo sistem sebelum penyesuaian;
- jumlah fisik aktual sebagai target;
- delta hasil hitung beserta tandanya;
- saldo sesudah penyesuaian;
- alasan selisih dan referensi bukti/catatan hitung bila tersedia;
- status hasil posting dan, bila dikoreksi, referensi transaksi kompensasi.

`transaksi.tanggal`, `id_user`, `nomor_transaksi`, `keterangan`, serta `detail_transaksi.jumlah` dapat menjadi sebagian sumber audit sesuai struktur yang terdokumentasi. Namun `keterangan` nullable dan teks bebas bukan pengganti otomatis bagi validasi alasan wajib; saldo sebelum, delta, saldo sesudah, waktu cut-off, dan hubungan kompensasi memerlukan desain pencatatan tambahan bila dipilih. Nama kolom/struktur baru di sini bukan instruksi membuat migration.

## 4. Batasan validasi dan kompatibilitas skema

- Jumlah fisik aktual harus `>= 0`; penyesuaian tidak boleh menghasilkan saldo negatif.
- Validasi satuan mengikuti barang. Kuantitas kg/liter dapat menggunakan pecahan sesuai skala yang nanti disetujui; satuan kemasan/pcs harus mengikuti aturan integer yang disetujui. `DECIMAL(12,3)` masih rekomendasi sementara, bukan keputusan final.
- Delta dihitung dari jumlah fisik dan saldo terkunci. Hindari input delta manual sebagai pengganti hasil hitung kecuali pengguna menyetujui mode delta tersendiri.
- Untuk delta nol, saldo tidak diubah. Keputusan apakah hasil hitung tanpa selisih harus tetap menghasilkan transaksi audit atau cukup catatan stock opname masih pending.
- Nomor transaksi harus unik. Request ulang dengan nomor sama dan payload stock opname yang sama harus mengembalikan hasil tersimpan tanpa menerapkan penyesuaian ulang; payload berbeda harus ditolak sebagai konflik. Payload ternormalisasi sebaiknya mencakup barang, satuan, jumlah fisik, jenis transaksi, pengguna/alasan relevan, dan waktu/cut-off sesuai kebijakan.
- Gunakan `lockForUpdate` dalam database transaction, kunci barang dengan urutan konsisten untuk transaksi multi-barang, serta rollback header, detail, dan perubahan saldo bersama-sama bila terjadi kesalahan.
- Cutover trigger masih harus direncanakan terpisah. Service tidak boleh menulis saldo bersama trigger aktif; setelah cutover, Laravel Service menjadi satu-satunya penulis saldo.

### Perhatian khusus pada `detail_transaksi.jumlah`

Menurut `DATABASE_DOCUMENTATION.md`, V002 mendefinisikan `CHECK (jumlah > 0)`, sedangkan dump tidak menampilkan constraint tersebut. Keadaan constraint pada database aktual harus diverifikasi sebelum desain implementasi. Bila `jumlah` dipakai sebagai jumlah fisik akhir, constraint positif tidak dapat mewakili hasil hitung fisik nol. Bila `jumlah` dipakai sebagai delta, constraint positif tidak dapat mewakili delta negatif atau nol. Trigger revisi yang diaudit juga tidak menangani `PENYESUAIAN`.

Karena itu, jangan mengasumsikan `detail_transaksi.jumlah` sekarang dapat menyimpan semua kebutuhan penyesuaian. Representasi target fisik/delta dan constraint yang sesuai harus dirancang serta disetujui pada tahap perubahan skema terpisah; tidak ada migration atau constraint yang diubah di sini.

## 5. Contoh stock opname

Contoh berikut memakai barang bersatuan langsung kg, tanpa reservasi/blokir, dan mengasumsikan cut-off hitung sesuai dengan saldo yang dikunci saat posting.

| Saldo sistem sebelum | Jumlah fisik aktual | Delta (`fisik - sistem`) | Stok tersedia sesudah | Perlakuan |
|---:|---:|---:|---:|---|
| 10 kg | 8,5 kg | -1,5 kg | 8,5 kg | Penyesuaian negatif; catat kekurangan dan alasan. `stok_ditambahkan` tidak berubah. |
| 10 kg | 12 kg | +2 kg | 12 kg | Penyesuaian positif; catat kelebihan dan alasan, bukan otomatis sebagai barang masuk. `stok_ditambahkan` tidak berubah. |
| 10 kg | 10 kg | 0 kg | 10 kg | Tidak ada perubahan saldo. Catatan hasil opname/no-op dapat disimpan jika disetujui. |

Pada ketiga contoh, `stok_awal` dan `stok_minimum` tidak berubah. Saldo target ditetapkan sekali; delta hanya menjelaskan selisih dan jejak audit, bukan perubahan kedua yang ditambahkan lagi.

## 6. Rekomendasi teknis

- Gunakan jumlah fisik akhir sebagai input stock opname; sistem menghitung delta dari saldo terkunci.
- Perbarui `stok_tersedia` satu kali ke target fisik yang diverifikasi (atau gunakan penambahan delta sebagai satu-satunya operasi); jangan menerapkan kedua representasi sekaligus.
- Jangan ubah `stok_awal`, `stok_minimum`, atau agregat `stok_ditambahkan` otomatis karena penyesuaian.
- Catat saldo sebelum, jumlah fisik, delta, saldo sesudah, alasan, pengguna, waktu/cut-off, nomor transaksi, dan bukti yang tersedia. Bedakan data header/detail yang ada dari field audit tambahan yang belum tersedia.
- Tolak jumlah fisik negatif; validasi presisi sesuai satuan dan keputusan `DECIMAL` final.
- Lindungi posting dengan idempotensi, database transaction, dan `lockForUpdate`; selesaikan perbedaan waktu penghitungan dan posting melalui prosedur stock opname.
- Perlakukan delta nol sebagai tidak mengubah saldo; kebutuhan menyimpan event no-op harus disetujui.
- Pertahankan transaksi penyesuaian yang sudah diposting; koreksi dilakukan melalui transaksi kompensasi, bukan edit/hapus.

## 7. Keputusan bisnis yang masih perlu dikonfirmasi

1. Setujukah pengguna bahwa input stock opname adalah saldo fisik akhir dan Service menghitung delta, bukan petugas memasukkan delta?
2. Apakah hasil opname dengan delta nol harus disimpan sebagai transaksi `PENYESUAIAN` atau cukup menjadi catatan stock opname tanpa pergerakan saldo?
3. Bagaimana prosedur cut-off: hentikan transaksi sementara, hitung lalu posting, atau catat dan rekonsiliasi pergerakan yang terjadi saat penghitungan?
4. Apakah alasan dan bukti penyesuaian wajib, format alasannya, serta siapa yang boleh menghitung, memeriksa, dan menyetujui?
5. Bagaimana kondisi retur, barang rusak/kedaluwarsa, atau barang karantina memengaruhi saldo fisik target dan stok tersedia?
6. Bagaimana target fisik, delta, saldo sebelum/sesudah, serta referensi audit direpresentasikan pada skema mendatang? Apakah `detail_transaksi.jumlah` berarti target atau pergerakan?
7. Bagaimana menangani stok fisik nol ketika migration V002 mendefinisikan `jumlah > 0`, sementara dump tidak menunjukkan constraint yang sama? Constraint aktual perlu diverifikasi.
8. Presisi `DECIMAL`, perlakuan satuan kemasan, dan validasi pecahan masih menunggu persetujuan pada aturan kuantitas.
9. Kapan cutover trigger dilakukan sehingga hanya satu mekanisme yang menulis saldo?

## 8. Risiko jika semantik belum disetujui

- Menyimpan target sebagai delta, atau menerapkan target sekaligus delta, dapat menggandakan atau membalik saldo.
- Penghitungan fisik dan posting pada cut-off berbeda dapat menimpa transaksi sah yang terjadi selama stock opname.
- Jumlah fisik negatif, presisi yang tidak sesuai satuan, atau saldo nol yang tidak dapat diwakili constraint dapat membuat transaksi ditolak atau salah dicatat.
- Tanpa alasan, pelaku, waktu, dan angka sebelum/target/delta/sesudah, selisih sulit ditelusuri dan disetujui.
- Request ulang tanpa idempotensi dapat menerapkan selisih dua kali; lock tanpa database transaction atomik tetap dapat meninggalkan header/detail dan saldo tidak konsisten.
- Penyesuaian positif dianggap sebagai penerimaan dapat mengaburkan `stok_ditambahkan` dan laporan barang masuk.
- Trigger dan Laravel Service menulis bersamaan dapat menggandakan perubahan; cutover tanpa verifikasi dapat menghasilkan saldo yang tidak dapat direkonsiliasi.
- Perbedaan CHECK pada migration dan dump dapat menyebabkan perilaku penyesuaian nol/negatif berbeda antara lingkungan.

## 9. Batas tahap ini

Dokumen ini berisi analisis dan rekomendasi, bukan keputusan final. Tidak ada kode Laravel, migration, database, trigger, model, atau data yang diubah. Perubahan skema dan implementasi penyesuaian harus menunggu persetujuan atas semantik, validasi, audit, serta prosedur cutover.
