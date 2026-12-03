# Aturan Kuantitas dan Rekomendasi Presisi

**Tahap:** 4.4.2 — Finalisasi aturan kuantitas dan presisi desimal  
**Status:** Rekomendasi untuk ditinjau; belum menjadi persetujuan perubahan skema.

Dokumen ini menggunakan temuan `docs/QUANTITY_AND_UNIT_AUDIT.md` dan keputusan arsitektur dalam `docs/STOCK_MANAGEMENT_DESIGN.md` serta `docs/TECHNICAL_DECISIONS.md`. Tidak ada perubahan database atau aplikasi yang dilakukan.

## 1. Dasar rekomendasi

Audit baca-saja mencakup 79 barang, 27 detail transaksi, dan 10 satuan. Saat audit, lima kolom kuantitas yang diperiksa masih `INT(11)`, sehingga data historis tidak dapat membuktikan kebutuhan pecahan. Pengguna telah mengonfirmasi bahwa pecahan diperlukan, terutama untuk `kg` dan `liter`, dengan contoh 0,25 kg, 0,50 kg, 1,50 liter, dan 0,75 liter.

Rekomendasi membedakan satuan berdasarkan cara pengukuran. Mengubah kolom ke `DECIMAL` tidak berarti semua barang boleh menerima pecahan: validasi aplikasi tetap harus mengikuti satuan dan aturan barang.

## 2. Aturan kuantitas yang direkomendasikan

| Satuan | Barang saat audit | Aturan input yang direkomendasikan | Skala input | Catatan |
|---|---:|---|---:|---|
| `kg` | 24 | Pecahan diperbolehkan | Maksimum 3 angka desimal | Mendukung contoh seperempat kilogram; skala 3 juga dapat menyatakan 1 gram jika operasional membutuhkannya. |
| `liter` | 18 | Pecahan diperbolehkan | Maksimum 3 angka desimal | Mendukung contoh pecahan liter; skala 3 dapat menyatakan 1 mililiter. |
| `pack` | 12 | Bilangan bulat | 0 | Satu kemasan dihitung utuh. |
| `pcs` | 10 | Bilangan bulat | 0 | Benda satuan dihitung utuh. |
| `roll` | 5 | Bilangan bulat | 0 | Catat roll utuh; jika stok bahan dalam roll parsial diperlukan, unit bisnis harus ditinjau tersendiri. |
| `unit` | 5 | Bilangan bulat | 0 | Peralatan/furnitur dihitung per unit. |
| `tabung` | 2 | Bilangan bulat | 0 | Tabung dicatat sebagai unit kemasan; sisa isi tidak direpresentasikan sebagai pecahan tabung. |
| `botol` | 1 | Bilangan bulat | 0 | Botol dihitung utuh. Untuk isi cairan parsial, gunakan satuan isi yang jelas (misalnya liter) setelah data barang dan proses disepakati. |
| `box` | 1 | Bilangan bulat | 0 | Box dihitung utuh; pecahan isi box memerlukan satuan barang berbeda. |
| `kaleng` | 1 | Bilangan bulat | 0 | Kaleng dihitung utuh. |

Satuan diskret di atas direkomendasikan memakai nilai bulat berdasarkan makna pencatatan saat ini. Konfirmasi proses operasional tetap diperlukan, terutama apakah stok seperti roll atau kemasan kadang dicatat dalam bagian kemasan. Jangan memasukkan pecahan untuk satuan diskret hanya karena kolom SQL memiliki skala desimal.

## 3. Rekomendasi tipe data dan konsistensi skema

**Rekomendasi awal untuk ditinjau:** `DECIMAL(12,3)` pada seluruh kolom kuantitas berikut agar saldo dan pergerakan menggunakan skala yang sama:

- `barang.stok_awal`
- `barang.stok_ditambahkan`
- `barang.stok_tersedia`
- `barang.stok_minimum`
- `detail_transaksi.jumlah`

`DECIMAL(12,3)` menyediakan 9 angka sebelum tanda desimal dan 3 sesudahnya. Skala 3 dipilih sebagai baseline karena dapat menyatakan contoh pecahan pengguna dan resolusi 0,001 kg/liter (1 gram/mililiter). Tipe `DECIMAL` menyimpan nilai desimal secara eksak, sehingga lebih sesuai daripada `FLOAT`/`DOUBLE` untuk saldo kuantitas yang dijumlahkan dan direkonsiliasi.

> **Belum disetujui:** `DECIMAL(12,3)` adalah rekomendasi, bukan keputusan final. Batas kuantitas maksimum, kebutuhan ketelitian lebih kecil/besar, dan kebijakan pembulatan harus dikonfirmasi sebelum migration dirancang. Tidak ada perubahan tipe data pada tahap ini.

Keempat kolom saldo barang dan `detail_transaksi.jumlah` harus dikonversi secara konsisten dalam satu perubahan skema yang direncanakan. Mengubah hanya jumlah detail atau hanya saldo dapat menimbulkan pembulatan, perbedaan skala, atau rekonsiliasi yang tidak konsisten. `harga` tetap `DECIMAL(12,2)` dan bukan bagian dari perubahan kuantitas.

Untuk satuan diskret, aplikasi harus menolak nilai yang memiliki bagian pecahan walaupun kolom SQL mendukung skala 3. Validasi sebaiknya mengacu pada satuan barang yang tersimpan dan menolak satuan yang belum dikenali, bukan diam-diam menganggapnya sebagai `kg` atau `liter`.

## 4. Dampak pada alur dan perhitungan stok

### Barang masuk (`MASUK`)

- Validasi jumlah harus positif dan jumlah digit pecahan sesuai aturan satuan.
- Di dalam database transaction, Laravel Service menambah `stok_tersedia` sebesar jumlah yang diterima.
- Perlakuan terhadap `stok_ditambahkan` belum ditetapkan. Makna agregat ini, termasuk perlakuan transaksi masuk, retur, dan transaksi kompensasi, harus diputuskan sebelum implementasi Laravel Service. Setelah cutover, seluruh pembaruan saldo hanya dilakukan oleh Laravel Service, bukan oleh trigger database.
- Jumlah detail dan perubahan saldo harus memakai nilai desimal yang sama; jangan mengonversi ke floating point biner di aplikasi.

### Barang keluar (`KELUAR`)

- Jumlah keluar harus positif dan lolos aturan skala satuan.
- Service mengunci baris barang, membandingkan total kebutuhan untuk barang tersebut dengan saldo, lalu menolak seluruh transaksi jika saldo tidak mencukupi.
- Jika cukup, saldo dikurangi secara atomik. Penggabungan detail barang yang berulang perlu dilakukan atau divalidasi agar total kebutuhan tidak melewati saldo.
- Bandingkan nilai desimal secara eksak pada skala yang disepakati, bukan menggunakan toleransi floating point.

### Penyesuaian (`PENYESUAIAN`)

- Semantik penyesuaian belum disepakati. Rancangan stok mengusulkan jumlah sebagai saldo fisik target, sementara migration lama pernah mendefinisikannya sebagai penggantian saldo dan trigger aktif tidak menanganinya.
- Sebelum implementasi, tetapkan apakah nilai adalah saldo target atau delta bertanda, aturan alasan/pelaku, dan bagaimana koreksi tercatat. Jangan menyimpulkan bahwa penyesuaian negatif diizinkan dari tipe `DECIMAL`.
- Jika disetujui sebagai saldo target, target kuantitas tidak boleh negatif dan saldo baru menjadi target. Jika disetujui sebagai delta, validasi tanda dan saldo hasil harus didefinisikan secara eksplisit.

### Saldo minimum dan validasi umum

- `stok_minimum` dapat mengikuti skala satuan barang: pecahan untuk kg/liter jika ambang restock operasional memang pecahan, bulat untuk satuan diskret.
- Kuantitas transaksi harus lebih besar dari nol. Saldo awal, agregat masuk, saldo tersedia, dan minimum secara umum tidak boleh negatif; pengecualian tidak boleh diperkenalkan tanpa kebijakan eksplisit.
- Validasi aplikasi, constraint database yang direncanakan, format input lokal, dan pembulatan harus sepakat pada jumlah digit pecahan. Tampilan koma desimal boleh dilokalkan, tetapi nilai yang disimpan dan dibandingkan harus dinormalisasi dengan konsisten.
- `stok_tersedia` tetap dijaga oleh Laravel Service sebagai satu-satunya penulis saldo setelah cutover trigger dilakukan secara terencana dan terdokumentasi.

## 5. Keputusan yang masih memerlukan konfirmasi

1. Setujukah skala maksimum 3 angka desimal untuk kg dan liter (resolusi 0,001 kg/liter), atau proses operasional memerlukan skala berbeda?
2. Apakah kapasitas 9 angka integer pada usulan `DECIMAL(12,3)` sesuai dengan proyeksi saldo maksimum tiap barang?
3. Apakah seluruh satuan diskret (`pack`, `pcs`, `roll`, `unit`, `tabung`, `botol`, `box`, `kaleng`) wajib bilangan bulat, termasuk `roll`/kemasan yang mungkin dibuka?
4. Apakah jumlah minimum untuk barang kg/liter perlu mendukung pecahan, dan bagaimana ambang minimum ditentukan?
5. Bagaimana nilai pecahan ditampilkan, dibulatkan, dan dinormalisasi pada input, impor, laporan, serta payload idempotensi?
6. Apa semantik resmi `PENYESUAIAN` (saldo target atau delta), termasuk aturan nilai negatif dan jejak audit?
7. Apa makna resmi `stok_ditambahkan`, termasuk perlakuan retur dan transaksi kompensasi?
8. Apakah kategori 14 yang berlabel basis `Pcs` tetap boleh memiliki Garam Dapur dengan satuan `kg`, atau data kategori/satuan perlu dibenahi dalam tahap terpisah?

## 6. Batas tahap ini

Dokumen ini hanya menetapkan rekomendasi untuk ditinjau. Database aktif, migration, trigger, model, dan kode aplikasi tidak diubah. Perubahan skema hanya boleh direncanakan setelah keputusan pending dikonfirmasi, audit dampak data dilakukan, dan cutover trigger ke Laravel Service disetujui secara terpisah.
