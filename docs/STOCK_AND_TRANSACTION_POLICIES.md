# Kebijakan Stok dan Transaksi

**Tahap:** 4.4.5 — Finalisasi kebijakan stok dan transaksi  
**Status:** Rekomendasi untuk ditinjau; keputusan yang disebut pending belum disetujui sebagai aturan bisnis final.

Dokumen ini merangkum kebijakan konseptual berdasarkan `docs/STOCK_MANAGEMENT_DESIGN.md`, `docs/TECHNICAL_DECISIONS.md`, `docs/QUANTITY_RULES.md`, `docs/PACKAGING_AND_UNIT_CONVERSION.md`, dan `docs/PACKAGING_POLICY_DECISIONS.md`. Tidak ada perubahan database atau aplikasi pada tahap ini.

## 1. Kebijakan stok tersedia

### Istilah yang dibedakan

- **Stok fisik:** kuantitas yang benar-benar ada saat dilakukan hitung atau ukur. Untuk kemasan, wadah yang sudah dibuka tetap ada sebagai wadah; isi aktual yang tersisa perlu diukur tersendiri jika ingin diketahui.
- **Stok tercatat:** saldo terakhir yang disimpan sistem setelah transaksi stok diposting. Saldo ini harus dapat direkonsiliasi terhadap saldo awal dan seluruh pergerakan yang sah.
- **Stok kemasan:** jumlah wadah/kemasan yang dimiliki, dihitung sebagai bilangan bulat. Satu galon yang sudah dibuka tetap satu wadah sampai kemasan itu habis atau dikeluarkan seluruhnya.
- **Sisa isi aktual:** jumlah isi yang masih dapat digunakan dalam kemasan terbuka. Nilai ini tidak sama dengan kapasitas nominal. Jika sistem tidak mencatat penggunaan parsial, sisa isi aktual tidak dapat dihitung secara tepat dari jumlah kemasan.
- **Stok tersedia:** rekomendasi definisi operasional adalah saldo tercatat dalam satuan stok barang yang saat ini dapat dikeluarkan, setelah pergerakan yang sudah diposting dan blokir/reservasi yang secara resmi didefinisikan diperhitungkan. Skema yang diaudit tidak menyediakan kebijakan blokir atau reservasi yang disepakati; sampai ada, jangan mengurangi saldo untuk transaksi yang baru berupa draf atau gagal.

### Cara menghitung yang direkomendasikan

Untuk barang bersatuan langsung, stok tersedia dihitung dalam satuan barang yang dipakai sebagai saldo: misalnya kg, liter, atau pcs. Secara konseptual:

```text
saldo tercatat = saldo awal + pergerakan masuk - pergerakan keluar ± penyesuaian yang sah
stok tersedia = saldo tercatat - reservasi/blokir yang telah disetujui (jika kelak diterapkan)
```

Semantik saldo awal, agregat `stok_ditambahkan`, dan penyesuaian masih memerlukan keputusan. Rumus tersebut adalah model rekonsiliasi yang direkomendasikan; implementasi harus menyesuaikannya setelah makna setiap kolom dan jenis pergerakan disetujui.

Untuk barang berbasis kemasan, saldo stok adalah jumlah kemasan utuh yang masih dimiliki. Kapasitas nominal per kemasan boleh digunakan untuk menampilkan potensi isi turunan jika spesifikasi terverifikasi, tetapi tidak boleh dianggap sebagai isi aktual tersedia saat kondisi kemasan terbuka tidak dilacak. Untuk galon 19 liter yang telah digunakan 2 liter, saldo kemasan tetap 1 galon; sistem tanpa fitur isi parsial tidak boleh mengklaim sisa aktual 17 liter maupun 19 liter.

Dengan demikian, stok tersedia mempunyai satuan stok yang jelas per barang. Jangan menjumlahkan atau membandingkan saldo langsung antar barang yang berbeda satuan. Jika bisnis ingin melaporkan isi aktual lintas kemasan, diperlukan pencatatan isi parsial dan aturan konversi terpisah.

## 2. Transaksi barang masuk dan keluar

### Aturan jumlah dan satuan

- Jumlah pada setiap baris transaksi harus positif. Nilai nol atau negatif tidak boleh dipakai sebagai cara tersembunyi untuk membalik transaksi.
- Satuan transaksi harus sama dengan satuan stok yang dikonfigurasi untuk barang. Barang bersatuan langsung mengikuti aturan satuannya: pecahan untuk kg/liter sesuai skala yang kelak disetujui, bilangan bulat untuk pcs dan satuan diskret lainnya.
- Untuk barang berbasis kemasan, jumlah transaksi menyatakan jumlah kemasan utuh dan harus bilangan bulat. Kapasitas isi adalah data spesifikasi terpisah, bukan satuan alternatif yang boleh dicampurkan ke saldo tanpa konversi yang disetujui.
- Rekomendasi `DECIMAL(12,3)` masih sementara. Validasi aplikasi dan penyimpanan wajib menggunakan presisi final yang disetujui; hindari floating point biner.

### Dampak transaksi ke saldo

- **MASUK:** setelah barang dan jumlah lolos validasi, transaksi yang diposting menambah saldo tercatat dalam satuan stok barang. Perlakuan agregat `stok_ditambahkan` belum ditetapkan dan tidak boleh diasumsikan otomatis sebagai sumber saldo kedua.
- **KELUAR:** transaksi yang diposting mengurangi saldo tercatat dalam satuan stok barang hanya jika jumlah tersedia mencukupi.
- Transaksi draf, invalid, konflik idempotensi, atau gagal harus tidak meninggalkan perubahan saldo maupun header/detail parsial.
- Laravel Service menjadi satu-satunya pengelola perubahan saldo setelah cutover trigger dilakukan secara terencana. Sebelum itu, service tidak boleh menulis saldo bersamaan dengan trigger aktif karena dapat menggandakan perubahan.

### Mencegah saldo negatif

Di dalam satu database transaction, service mengunci baris barang yang terdampak, membaca saldo terkini, menjumlahkan kebutuhan keluar per barang, lalu membandingkannya dengan saldo. Jika jumlah yang diminta melebihi saldo, seluruh posting ditolak dan semua perubahan di-rollback. Saldo baru tidak boleh negatif kecuali kebijakan bisnis yang eksplisit kelak menetapkan pengecualian.

### Barang sama pada beberapa baris

Jika satu transaksi memuat barang yang sama lebih dari satu baris, validasi dan pengurangan stok harus memakai jumlah gabungannya, bukan memeriksa setiap baris terhadap saldo awal yang sama. Rekomendasi adalah menormalisasi atau menggabungkan baris berulang untuk barang yang sama sebelum perhitungan stok. Jika baris terpisah perlu dipertahankan untuk alasan bisnis, service tetap harus mengagregasi totalnya untuk penguncian dan validasi, lalu menyimpan detail dengan aturan audit yang disetujui.

Untuk transaksi multi-barang, kunci baris dalam urutan `id_barang` konsisten agar mengurangi risiko deadlock. Kegagalan pada satu barang membatalkan keseluruhan transaksi.

## 3. Penyesuaian stok

### A. Penyesuaian berdasarkan saldo fisik akhir

Petugas menghitung stok fisik lalu memasukkan saldo target, misalnya saldo tercatat 10 kg dan hasil hitung fisik 8,5 kg. Sistem menghitung selisih internal sebesar -1,5 kg dan menetapkan saldo baru ke 8,5 kg.

Kelebihan pendekatan ini: dekat dengan hasil stock opname, mudah dibandingkan dengan hitungan fisik, dan mengurangi risiko petugas salah menghitung delta. Risikonya: jika saldo target dibaca atau diposting ulang tanpa idempotensi, saldo dapat tertimpa; transaksi perlu membedakan target dari kuantitas pergerakan.

### B. Penyesuaian berdasarkan selisih (delta)

Petugas memasukkan selisih terhadap saldo tercatat, misalnya `-1,5 kg` atau `+2 kg`. Saldo baru adalah saldo lama ditambah delta.

Kelebihan pendekatan ini: merepresentasikan dampak stok langsung dan sesuai sebagai bentuk pergerakan. Risikonya: tanda delta mudah terbalik, nilai harus dihitung akurat terhadap saldo saat posting, dan pengulangan request dapat menerapkan delta dua kali jika idempotensi gagal.

### Rekomendasi untuk ditinjau

Untuk stock opname, pendekatan **saldo fisik akhir sebagai input** direkomendasikan. Service dapat menghitung delta terhadap saldo terkunci pada saat posting dan mencatat keduanya: saldo sebelum, saldo target hasil hitung, delta, serta saldo sesudah. Ini mempertahankan bukti hitung fisik sekaligus riwayat dampak saldo.

Rekomendasi tersebut bukan penetapan semantik final `PENYESUAIAN`. Sebelum implementasi, pengguna perlu menyetujui apakah `PENYESUAIAN` mewakili saldo target, delta, atau dua alur berbeda. Nilai alasan wajib mencatat alasan yang dapat ditinjau. Setiap penyesuaian juga harus mencatat pengguna/petugas, waktu, barang, satuan, kuantitas sebelum dan sesudah, serta referensi bukti atau catatan stock opname bila tersedia. Perubahan harus append-only melalui transaksi penyesuaian, bukan edit langsung saldo tanpa jejak.

## 4. Koreksi dan pembatalan transaksi

- Transaksi yang sudah diposting dan memengaruhi saldo tidak boleh diedit atau dihapus langsung.
- Kesalahan diperbaiki dengan transaksi kompensasi yang merujuk transaksi asal, mencatat alasan, pengguna, waktu, dan pergerakan pembalik. Koreksi baru yang benar kemudian dapat diposting sebagai transaksi tersendiri bila diperlukan.
- Pembatalan harus tercatat sebagai peristiwa/ transaksi kompensasi yang dapat diaudit, bukan penghapusan header/detail. Stok dikembalikan melalui pergerakan pembalik yang atomik. Transaksi asal tetap dapat dibaca dan ditandai sebagai telah dikoreksi/dibatalkan melalui mekanisme yang desainnya masih perlu ditentukan.
- Koreksi penuh dan koreksi sebagian perlu dibedakan. Aturan tentang referensi kompensasi, status asal, alasan wajib, dan siapa yang berwenang masih menunggu persetujuan. Cascade delete pada skema saat ini membuat penghapusan langsung berisiko menghilangkan detail historis.

### Pencegahan transaksi ganda dan idempotensi

Nomor transaksi harus unik, tetapi keunikan saja tidak cukup. Untuk request ulang dengan nomor yang sama:

1. Normalisasi payload bisnis, termasuk jenis transaksi, pengguna, keterangan/alasan relevan, barang, satuan, dan kuantitas.
2. Jika payload sama dengan transaksi yang sudah tercatat, kembalikan hasil transaksi tersebut tanpa mem-posting perubahan stok lagi.
3. Jika payload berbeda, tolak sebagai konflik; jangan menimpa transaksi yang sudah diposting.
4. Jika dua request bersamaan mencoba nomor yang sama, tangani unique conflict, baca transaksi pemenang, dan bandingkan payload sebelum memberi respons.

Detail berulang untuk barang yang sama harus dinormalisasi secara konsisten sebelum perbandingan payload agar pengurutan berbeda tidak menciptakan request palsu yang berbeda. Aturan kanonis jumlah desimal mengikuti presisi yang disepakati.

## 5. Konsistensi dan keamanan stok

### Database transaction dan konsistensi detail-saldo

Penyimpanan header transaksi, detail, dan perubahan saldo harus berada dalam database transaction yang sama. Commit dilakukan hanya jika semua validasi dan update berhasil. Kesalahan pada satu detail, saldo tidak cukup, konflik nomor transaksi, atau kegagalan database harus me-rollback semuanya.

Dengan demikian tidak boleh ada keadaan transaksi yang terlihat berhasil tetapi saldonya belum berubah, maupun saldo berubah tanpa detail transaksi yang menjadi bukti. Rekonsiliasi saldo harus dapat menjelaskan saldo awal dan urutan semua pergerakan yang diposting, dengan penyesuaian serta koreksi mengikuti semantik yang disetujui.

### Row locking dan transaksi bersamaan

`lockForUpdate` pada baris barang di dalam database transaction direkomendasikan sebelum saldo diperiksa. Jika dua petugas mem-posting pengeluaran untuk barang sama secara bersamaan, lock membuat pemeriksaan/pembaruan berjalan berurutan: transaksi kedua membaca saldo setelah transaksi pertama commit. Jika saldo baru tidak cukup, transaksi kedua ditolak. Untuk banyak barang, kunci dalam urutan ID yang konsisten; retry deadlock harus mengulang seluruh transaksi secara terbatas, bukan sebagian update.

Semua jalur tulis—HTTP, job, impor, command, dan proses administratif—harus memakai Laravel Service. Tidak boleh ada pengubahan saldo langsung oleh controller atau jalur lain.

### Cutover dari trigger

Trigger `trg_revisi_stok_before_insert` terdeteksi aktif dan saat ini mengubah saldo pada detail transaksi `MASUK`/`KELUAR`. Service belum boleh mengambil alih penulisan bersamaan dengannya. Sebelum service menjadi satu-satunya penulis, trigger aktual harus dihapus menggunakan `DROP TRIGGER` dalam perubahan skema terdokumentasi setelah backup, penghentian semua jalur tulis, verifikasi definisi target, dan rekonsiliasi. Ini bukan toggle disable/enable; trigger tidak boleh diasumsikan dapat diaktifkan kembali dengan perintah sederhana.

## 6. Rekomendasi yang layak disetujui

- Definisikan stok tersedia sebagai saldo tercatat dalam satuan stok barang yang boleh dikeluarkan, dengan reservasi/blokir hanya jika fitur dan aturannya kelak disepakati.
- Pisahkan jumlah kemasan dari kapasitas nominal dan sisa isi aktual. Jumlah kemasan bilangan bulat; sisa isi hanya diketahui jika fitur isi parsial mencatatnya.
- Hanya jumlah positif dan sesuai satuan barang boleh diposting. Untuk barang yang sama pada beberapa detail, jumlah total digunakan untuk validasi dan update saldo.
- MASUK menambah saldo, KELUAR mengurangi saldo setelah pemeriksaan kecukupan; semua penulisan detail dan saldo atomik.
- Gunakan transaksi database, row locking, lock order konsisten, dan rollback seluruh posting bila ada kegagalan.
- Jadikan Laravel Service satu-satunya penulis saldo setelah cutover trigger yang terencana; jangan menjalankan kedua mekanisme bersamaan.
- Jangan edit atau hapus transaksi yang sudah diposting. Koreksi/pembatalan dicatat melalui transaksi kompensasi dan jejak audit.
- Terapkan idempotensi dengan nomor transaksi unik serta pemeriksaan kesamaan payload yang dinormalisasi.
- Perlakukan rekomendasi saldo fisik akhir untuk stock opname sebagai usulan yang memerlukan persetujuan sebelum implementasi.

## 7. Keputusan yang masih memerlukan konfirmasi pengguna

1. Apakah definisi stok tersedia perlu mengurangi reservasi, barang karantina, rusak, atau kedaluwarsa; saat ini belum ada kebijakan/representasi yang disepakati.
2. Apa semantik resmi `stok_awal` dan `stok_ditambahkan`, termasuk retur dan transaksi kompensasi?
3. Apakah stock opname menggunakan saldo fisik akhir, delta, atau keduanya? Jika keduanya, aturan input dan pencatatan mana yang menjadi standar?
4. Apakah kuantitas penyesuaian boleh negatif, dan bagaimana target/delta disimpan pada skema transaksi?
5. Apakah baris detail ganda untuk barang sama digabung sebelum disimpan atau boleh tetap terpisah dengan total agregat untuk validasi?
6. Bagaimana transaksi draf, status posting, void/pembatalan penuh atau sebagian, referensi kompensasi, dan hak otorisasi direpresentasikan?
7. Detail wajib jejak audit penyesuaian/koreksi apa saja, termasuk format alasan dan bukti stock opname?
8. Presisi final, aturan pembulatan, batas saldo, dan validasi satuan masih pending sesuai dokumen kuantitas.
9. Kapan cutover trigger dapat dijadwalkan, siapa penanggung jawab, bagaimana verifikasi backup/rekonsiliasi, dan bagaimana rencana pemulihan disetujui?

## 8. Risiko jika kebijakan belum ditentukan

- Istilah stok tersedia dapat memiliki arti berbeda bagi petugas dan laporan, terutama untuk barang rusak, dipesan, atau kemasan terbuka.
- Satuan yang tidak tervalidasi atau kapasitas nominal dianggap sebagai sisa isi dapat menghasilkan saldo yang salah.
- Detail barang duplikat yang diperiksa satu per satu terhadap saldo awal dapat meloloskan pengeluaran berlebih.
- Tanpa transaksi atomik dan row locking, dua petugas dapat sama-sama memakai saldo yang sama atau header/detail tidak cocok dengan saldo.
- Penyesuaian target dan delta yang tercampur dapat membalik atau menggandakan perubahan stok.
- Mengedit/menghapus transaksi posted menghilangkan jejak dan merusak rekonsiliasi; kompensasi tanpa referensi/audit juga sulit ditelusuri.
- Nomor unik tanpa pemeriksaan payload dapat mengembalikan hasil yang salah atau menimpa arti transaksi; tanpa idempotensi, request ulang dapat menerapkan stok dua kali.
- Service dan trigger yang menulis bersamaan dapat menghitung stok ganda; membuka jalur tulis sebelum cutover diverifikasi dapat membuat saldo tidak konsisten.
- Perubahan definisi saldo atau satuan tanpa persetujuan dan rekonsiliasi dapat mengubah makna data historis.

## 9. Batas tahap ini

Dokumen ini berisi analisis dan rekomendasi. Ia tidak mengubah skema, data, trigger, model, ataupun kode aplikasi. Rekomendasi belum menjadi persetujuan atas keputusan bisnis yang ditandai pending. Database aktif tetap memakai struktur dan trigger aktual sampai tahap perubahan skema yang terpisah disetujui serta dijalankan secara terencana.
