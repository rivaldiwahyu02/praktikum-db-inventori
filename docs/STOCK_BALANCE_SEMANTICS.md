# Makna Kolom Saldo Barang

**Tahap:** 4.4.6.1 — Finalisasi konsep dan makna kolom saldo barang  
**Status:** Rekomendasi teknis untuk ditinjau; bukan persetujuan perubahan skema atau keputusan bisnis final.

Dokumen ini menganalisis `barang.stok_awal`, `barang.stok_ditambahkan`, `barang.stok_tersedia`, dan `barang.stok_minimum` berdasarkan `docs/DATABASE_DOCUMENTATION.md`, `docs/STOCK_MANAGEMENT_DESIGN.md`, `docs/TECHNICAL_DECISIONS.md`, `docs/STOCK_AND_TRANSACTION_POLICIES.md`, dan `docs/QUANTITY_RULES.md`. Dokumentasi skema menjelaskan dump/migration; hasil audit database aktual yang dicatat dalam dokumen desain mengonfirmasi bahwa kolom kuantitas yang diperiksa masih `INT(11)` dan trigger stok pernah terdeteksi aktif. Tidak ada perubahan database atau aplikasi pada tahap ini.

## 1. Definisi kolom dalam skema yang didokumentasikan

| Kolom | Definisi yang tercatat | Catatan asal/perilaku |
|---|---|---|
| `barang.stok_awal` | `INT(11) NOT NULL DEFAULT 0` | Ditambahkan oleh V004 sebagai saldo awal/baseline. Makna tanggal efektif dan apakah nilainya tetap belum ditentukan. |
| `barang.stok_ditambahkan` | `INT(11) NOT NULL DEFAULT 0` | Ditambahkan oleh V004. Trigger revisi aktif menambahnya saat detail `MASUK` dimasukkan. Perlakuan retur dan kompensasi belum ditentukan. |
| `barang.stok_tersedia` | `INT(11) NOT NULL DEFAULT 0` | V001 menggunakan nama `stok`; V004 menggantinya menjadi `stok_tersedia`. Trigger revisi menambah saldo untuk `MASUK` dan menguranginya untuk `KELUAR`. |
| `barang.stok_minimum` | `INT(11) NOT NULL DEFAULT 5` | Ambang stok minimum/restock menurut nama dan penggunaan yang direncanakan; tidak ikut berubah karena transaksi biasa. |

Audit skema aktual yang terdokumentasi menyatakan keempat kolom masih `INT(11) NOT NULL`. Usulan `DECIMAL(12,3)` dalam `QUANTITY_RULES.md` masih sementara dan tidak mengubah fakta tipe aktual. Nilai default dan keterbatasan tipe tidak dengan sendirinya menetapkan makna bisnis.

## 2. Makna bisnis yang mungkin

### `stok_awal`

Makna paling wajar adalah saldo baseline barang pada saat inventaris dimulai atau pada tanggal cutover yang disepakati. Nilai ini menjadi titik awal rekonsiliasi, bukan jumlah masuk berulang. Untuk menghindari perubahan makna historis, rekomendasinya adalah menetapkan tanggal efektif dan tidak mengubah baseline saat transaksi MASUK/KELUAR biasa. Koreksi baseline memerlukan prosedur rebaseline terpisah dengan alasan dan jejak audit.

**Belum diputuskan:** apakah kolom menyatakan stok awal historis (sejak sistem mulai), saldo sebelum service aktif, atau nilai baseline lain; tanggal yang berlaku juga belum ditetapkan.

### `stok_ditambahkan`

Nama ini bisa berarti total barang masuk dalam periode tertentu, akumulasi penerimaan sepanjang waktu, saldo awal ditambah penerimaan, atau sekadar cache yang saat ini diisi trigger. Makna-makna tersebut berbeda dan berisiko membuat saldo salah jika dicampur.

Opsi yang dievaluasi:

1. **Akumulasi seluruh barang masuk:** berguna sebagai metrik arus masuk, tetapi bukan saldo. Nilainya tidak berkurang ketika KELUAR, harus memiliki cakupan waktu, dan perlu aturan retur/kompensasi. Riwayat detail transaksi sudah menjadi sumber untuk menghitungnya.
2. **Saldo awal ditambah barang masuk:** merupakan subtotal penerimaan kumulatif, bukan saldo tersedia karena belum mengurangi KELUAR atau menerapkan penyesuaian. Nama kolom juga tidak menjelaskan subtotal tersebut; menambahkannya lagi ke `stok_awal` dapat menghitung saldo awal dua kali.
3. **Tidak menjadi komponen saldo; dihitung dari riwayat transaksi:** paling mudah direkonsiliasi dan menghindari salinan agregat yang dapat menyimpang. Kekurangannya, laporan harus mengagregasi ledger atau menggunakan cache/view yang konsisten.
4. **Fungsi lain sebagai metrik penerimaan:** dapat dipertahankan untuk pelaporan jika definisi, periode, jenis pergerakan yang dihitung, dan perlakuan retur/kompensasi ditetapkan. Metrik ini tetap tidak boleh ditambahkan ke stok tersedia.

**Rekomendasi teknis:** jadikan riwayat pergerakan yang sah sebagai sumber penghitungan akumulasi masuk; jangan memakai `stok_ditambahkan` sebagai saldo atau menambahkannya lagi ke `stok_tersedia`. Secara rancangan jangka panjang, pertimbangkan menghapus kebutuhan terhadap agregat tersimpan dan menghitungnya dari riwayat transaksi. Ini **bukan** keputusan untuk menghapus kolom dari database: kolom yang ada dapat dipertahankan sementara sebagai legacy/cache sampai pengguna menyetujui makna, strategi transisi, dan perubahan skema terpisah.

### `stok_tersedia`

Makna yang direkomendasikan adalah saldo operasional saat ini dalam satuan stok barang yang ditetapkan: kg/liter/pcs untuk barang langsung atau jumlah wadah utuh untuk barang berbasis kemasan. Ini adalah nilai yang diperiksa sebelum barang dikeluarkan. Kapasitas nominal kemasan bukan sisa isi aktual; fitur isi parsial perlu catatan terpisah.

Secara konseptual, saldo harus dapat direkonsiliasi dari baseline dan semua pergerakan yang diposting:

```text
saldo hasil ledger = stok_awal + Σ(pergerakan masuk) - Σ(pergerakan keluar) + Σ(delta penyesuaian)
stok_tersedia = saldo hasil ledger - reservasi/blokir yang disetujui (jika fitur itu diterapkan)
```

Rumus ini hanya dapat dipakai setelah makna `stok_awal`, penyesuaian, retur, dan kompensasi disetujui. Jika sistem menyimpan `stok_tersedia` sebagai saldo berjalan demi akses cepat, nilainya merupakan **cache/materialized balance** yang harus diperbarui atomik dari transaksi yang sama dan direkonsiliasi dengan ledger; ia tidak boleh dijumlahkan lagi dengan komponen yang sudah tercakup di dalamnya.

### `stok_minimum`

Makna yang direkomendasikan adalah ambang pemicu restock untuk barang tersebut, menggunakan satuan stok yang sama dengan `stok_tersedia`. Nilai ini adalah parameter kebijakan, bukan saldo, bukan penerimaan, dan bukan bagian dari rumus saldo. Untuk barang langsung kg/liter, ambangnya mungkin pecahan; untuk jumlah kemasan utuh atau pcs, ambangnya bilangan bulat. Presisi final tetap mengikuti persetujuan aturan kuantitas.

Nilai default `5` dalam dokumentasi skema adalah default teknis, bukan bukti bahwa lima unit cocok untuk semua barang atau satuan. Perubahan ambang sebaiknya dibedakan dari transaksi pergerakan stok.

## 3. Rekomendasi cara menghitung tanpa penghitungan ganda

1. Tetapkan satu baseline `stok_awal` dengan waktu efektif yang disepakati, atau catat baseline sebagai pergerakan pembukaan yang jelas. Jangan memakai kedua cara sekaligus untuk kuantitas yang sama.
2. Jadikan transaksi yang berhasil diposting sebagai ledger perubahan saldo. MASUK menambah; KELUAR mengurangi; penyesuaian dan transaksi kompensasi mengikuti aturan yang telah disetujui.
3. Hitung saldo dari baseline dan pergerakan bertanda. `stok_ditambahkan` tidak menjadi komponen tambahan dalam rumus jika transaksi MASUK sudah dijumlahkan dari ledger.
4. Bila `stok_tersedia` disimpan sebagai cache di tabel barang, Service memperbaruinya tepat satu kali, di dalam database transaction yang sama dengan header/detail. Rekonsiliasi berkala membandingkan cache dengan saldo hasil ledger.
5. Setelah cutover trigger, Laravel Service menjadi satu-satunya penulis saldo. Selama trigger masih aktif, Laravel Service tidak boleh memperbarui saldo bersamaan dengannya.
6. Jangan menyamakan nilai nominal kapasitas kemasan dengan sisa isi aktual. Untuk kemasan terbuka, nilai isi tersedia hanya diketahui jika sistem mencatat pemakaian/sisa isi parsial.

## 4. Dampak jenis transaksi pada empat kolom

Tabel berikut adalah rekomendasi konseptual. Perlakuan retur dan kompensasi memerlukan persetujuan kebijakan yang disebut pada bagian pending.

| Kejadian | `stok_awal` | `stok_ditambahkan` | `stok_tersedia` | `stok_minimum` |
|---|---|---|---|---|
| `MASUK` diposting | Tidak berubah | Jangan dipakai sebagai komponen saldo. Jika dipertahankan sebagai metrik penerimaan, perlakuannya perlu didefinisikan. | Bertambah sesuai jumlah yang tervalidasi. | Tidak berubah. |
| `KELUAR` diposting | Tidak berubah | Tidak berubah sebagai metrik bruto masuk. | Berkurang setelah saldo cukup diperiksa. | Tidak berubah. |
| `PENYESUAIAN` | Tidak berubah sebagai baseline | Tidak otomatis dianggap sebagai barang masuk. | Berubah berdasarkan semantik saldo target atau delta yang disetujui. | Tidak berubah kecuali ambang restock memang diedit terpisah. |
| Retur dari pelanggan | Tidak berubah | Pending apakah dihitung sebagai penerimaan; barang harus diperiksa kelayakan masuk stok. | Bertambah hanya untuk kuantitas yang diterima kembali sebagai stok pakai. | Tidak berubah. |
| Retur ke pemasok | Tidak berubah | Tidak seharusnya menaikkan metrik masuk. | Berkurang sebagai pengeluaran/retur pemasok yang tercatat. | Tidak berubah. |
| Kompensasi transaksi `MASUK` | Tidak berubah | Perlakuan metrik masuk bersih/bruto pending; jangan hapus jejak masuk asal. | Pergerakan pembalik mengurangi saldo sesuai jumlah asal yang dikoreksi. | Tidak berubah. |
| Kompensasi transaksi `KELUAR` | Tidak berubah | Tidak otomatis dihitung sebagai penerimaan rutin. | Pergerakan pembalik menambah saldo sesuai jumlah asal yang dikoreksi dan kondisi barang. | Tidak berubah. |

Retur pelanggan yang rusak, terpakai, atau tidak layak jual tidak otomatis menambah stok tersedia. Penetapan kondisi, alasan, dan jenis pergerakan retur merupakan kebijakan bisnis yang perlu disepakati; jangan memaksakan semua retur menjadi `MASUK` biasa.

## 5. Contoh hitung tepung

Asumsi ilustrasi: tepung dikelola langsung dalam kg; baseline yang disepakati `stok_awal = 10 kg`; belum ada reservasi atau blokir.

| Langkah | Pergerakan | `stok_awal` | `stok_ditambahkan` jika dimaknai akumulasi MASUK | `stok_tersedia` menurut rekomendasi | `stok_minimum` |
|---|---:|---:|---:|---:|---|
| Baseline | — | 10 kg | 0 kg | 10 kg | tetap pada ambang yang disetel |
| Barang masuk | +5 kg | 10 kg | 5 kg (metrik masuk saja) | 15 kg | tidak berubah |
| Barang keluar | -3 kg | 10 kg | tetap 5 kg | 12 kg | tidak berubah |
| Stock opname: fisik akhir 11,5 kg | delta terhitung -0,5 kg | 10 kg | tetap 5 kg bila hanya menghitung MASUK bruto | 11,5 kg | tidak berubah |

Rekonsiliasi setelah penyesuaian: `10 + 5 - 3 - 0,5 = 11,5 kg`. Pada contoh ini, `stok_ditambahkan = 5 kg` **tidak** ditambahkan lagi ke `stok_tersedia = 11,5 kg`; nilai 5 kg hanya metrik penerimaan. Jika penyesuaian disimpan sebagai saldo target, ledger/audit perlu menyimpan target 11,5 kg dan delta -0,5 kg, atau representasi lain yang disetujui.

Contoh ini bukan keputusan semantik `PENYESUAIAN`, `stok_awal`, ataupun agregat `stok_ditambahkan`. Presisi `DECIMAL(12,3)` juga masih rekomendasi sementara.

## 6. Perbandingan struktur saldo

| Aspek | Struktur saldo saat ini | Struktur yang direkomendasikan secara konseptual |
|---|---|---|
| Baseline | `stok_awal` tersimpan, tetapi tanggal efektif/makna bisnis belum ditetapkan. | Baseline immutable dengan waktu efektif yang disepakati atau satu pergerakan pembukaan yang setara; jangan menghitung keduanya. |
| Agregat masuk | `stok_ditambahkan` tersimpan; trigger menambahnya saat `MASUK`, tetapi cakupan (bruto/neto, periode, retur) belum jelas. | Tidak menjadi komponen saldo. Hitung dari ledger untuk laporan, atau pertahankan sementara sebagai metrik terdefinisi/cache yang dapat direkonsiliasi. |
| Saldo operasional | `stok_tersedia` tersimpan dan trigger memperbaruinya untuk MASUK/KELUAR; ada risiko penghitungan ganda jika aplikasi juga menulis. | Saldo berjalan/cache dari ledger, diperbarui atomik oleh Laravel Service saja setelah cutover dan direkonsiliasi berkala. |
| Ambang restock | `stok_minimum` default `5`; satuan dan kecocokan per barang tidak otomatis divalidasi oleh tipe. | Ambang kebijakan dalam satuan stok barang, terpisah dari pergerakan dan rumus saldo. |
| Tipe kuantitas | `INT(11)` pada dokumentasi/audit; pecahan tidak dapat disimpan. | Pertimbangkan `DECIMAL` konsisten setelah presisi disetujui; rekomendasi sementara `DECIMAL(12,3)` belum final. Validasi tetap membatasi satuan diskret ke integer. |
| Riwayat perubahan | Detail transaksi ada, tetapi `PENYESUAIAN` tidak diterapkan trigger revisi; semantik retur/kompensasi belum selesai. | Ledger transaksi menjadi sumber perhitungan, termasuk penyesuaian dan kompensasi yang immutable serta dapat diaudit. Kebutuhan field/status tambahan memerlukan desain skema terpisah. |

**Kelebihan struktur saat ini:** kolom saldo dapat dibaca cepat dan kompatibel dengan skema serta trigger yang ada. **Kekurangan:** empat kolom berdekatan dapat ditafsirkan sebagai saldo yang saling dijumlahkan; agregat masuk dapat menyimpang dari detail; trigger dan service berisiko menghitung dua kali; `INT` belum mendukung pecahan.

**Kelebihan rancangan yang direkomendasikan:** sumber saldo lebih mudah ditelusuri, arus masuk tidak tercampur dengan saldo akhir, dan cache saldo dapat dicek terhadap transaksi. **Kekurangan:** memerlukan definisi baseline, transaksi dan audit yang lengkap, aturan rekonsiliasi, presisi yang disepakati, dan proses operasional cutover; agregasi riwayat dapat memerlukan optimasi. Rekomendasi ini tidak menetapkan penghapusan kolom atau migrasi.

## 7. Rekomendasi teknis

- Maknai `stok_awal` sebagai baseline bertanggal yang tidak berubah karena transaksi rutin, setelah tanggal dan cara pencatatannya disepakati.
- Maknai `stok_tersedia` sebagai saldo operasional dalam satuan stok barang. Jika disimpan sebagai cache, ia mencerminkan baseline ditambah semua pergerakan yang sah tepat satu kali.
- Jangan memasukkan `stok_ditambahkan` sebagai suku kedua dalam rumus stok tersedia. Jadikan riwayat transaksi sumber agregasi barang masuk; kolom lama jangan dihapus sebelum keputusan dan rencana skema disetujui.
- Maknai `stok_minimum` sebagai ambang restock dalam satuan stok yang sama; jangan memperbaruinya otomatis karena MASUK/KELUAR.
- Simpan transaksi detail dan update cache saldo di transaksi database atomik; gunakan row lock sebelum validasi keluar dan update.
- Gunakan kompensasi untuk koreksi/retur yang membalik pergerakan, bukan edit/hapus transaksi posted.
- Lakukan cutover trigger hanya setelah backup, penghentian jalur tulis, pemeriksaan trigger aktual, `DROP TRIGGER` terdokumentasi, dan rekonsiliasi. Laravel Service tidak boleh menulis paralel dengan trigger.

## 8. Keputusan bisnis yang memerlukan persetujuan pengguna

1. Apa definisi dan tanggal efektif `stok_awal`? Apakah baseline dicatat dalam kolom ini atau sebagai transaksi pembukaan?
2. Apakah `stok_ditambahkan` dipertahankan sebagai metrik masuk bruto/neto, dijadikan nilai turunan dari ledger, atau kelak didepresiasi/dihapus melalui perubahan skema yang disetujui?
3. Apakah penerimaan retur pelanggan dan kompensasi `MASUK` dihitung dalam metrik barang masuk? Bagaimana barang yang rusak atau tidak layak diperlakukan?
4. Apa rumus rekonsiliasi resmi untuk `stok_tersedia`, termasuk semantik `PENYESUAIAN` dan transaksi kompensasi?
5. Apakah reservasi, karantina, barang rusak, atau kedaluwarsa dikurangi dari stok tersedia? Jika ya, bagaimana direpresentasikan?
6. Bagaimana nilai `stok_minimum` ditentukan per barang dan satuan, termasuk pecahan untuk kg/liter?
7. Apakah saldo berjalan tetap disimpan di `barang.stok_tersedia` sebagai cache, atau dihitung dari ledger saat dibaca? Keputusan ini memengaruhi performa dan kebutuhan rekonsiliasi.
8. Presisi/skalanya `DECIMAL` dan prosedur migrasi data/trigger masih pending; tidak ada perubahan tipe yang disetujui dalam tahap ini.

## 9. Risiko jika makna kolom tidak ditetapkan

- Jika `stok_ditambahkan` ditafsirkan sekaligus sebagai penerimaan dan saldo, barang masuk dapat terhitung dua kali.
- Jika `stok_awal` diubah tanpa tanggal dan jejak, transaksi historis tidak lagi dapat direkonsiliasi.
- Jika `stok_tersedia` dihitung ulang dari ledger sambil trigger/service juga memperbarui cache, saldo dapat berbeda atau berubah dua kali.
- Jika `stok_minimum` dianggap bagian saldo atau memakai satuan yang salah, peringatan restock tidak dapat dipercaya.
- Return, kompensasi, dan penyesuaian tanpa jenis serta aturan tanda yang jelas dapat membuat arus masuk dan saldo akhir tidak cocok.
- Menghapus `stok_ditambahkan` tanpa analisis dependensi dapat merusak laporan atau proses yang masih membacanya; mempertahankannya tanpa definisi juga membuat angka menyesatkan.
- Perubahan tipe ke `DECIMAL` tanpa presisi, validasi satuan, dan rekonsiliasi yang disetujui dapat membulatkan nilai atau menghasilkan saldo yang tidak konsisten.

## 10. Batas tahap ini

Dokumen ini adalah analisis dan rekomendasi, bukan keputusan final. Tidak ada kolom yang dihapus atau diubah. Database aktif, migration, trigger, model, data barang/transaksi, dan kode aplikasi tidak disentuh. Setiap perubahan skema memerlukan persetujuan dan rencana tersendiri.
