# Kebijakan Retur dan Transaksi Kompensasi

**Tahap:** 4.4.6.3 — Analisis kebijakan retur dan transaksi kompensasi
**Status:** Rekomendasi untuk ditinjau; keputusan bisnis dan perubahan skema belum disetujui.

Dokumen ini melengkapi `STOCK_MANAGEMENT_DESIGN.md`, `STOCK_BALANCE_SEMANTICS.md`, `STOCK_AND_TRANSACTION_POLICIES.md`, dan `STOCK_ADJUSTMENT_SEMANTICS.md`. Ini adalah analisis dokumentasi saja. Tidak ada database, trigger, migration, model, kode aplikasi, atau data yang diubah.

## 1. Prinsip dasar

- Transaksi yang telah diposting tidak diedit atau dihapus langsung. Transaksi asal dipertahankan sebagai bagian jejak audit.
- Retur barang dan kompensasi koreksi adalah kejadian bisnis berbeda. Retur mencatat barang secara fisik kembali dari pemakai atau dikirim kembali kepada pemasok; kompensasi membalik seluruh atau sebagian dampak transaksi yang keliru.
- Hanya kuantitas yang tervalidasi dan memenuhi kondisi stok yang boleh menambah saldo tersedia. Barang rusak atau dikarantina tidak otomatis menjadi stok yang dapat dikeluarkan.
- Setiap posting harus atomik dan melalui Laravel Service sebagai satu-satunya pengelola saldo setelah cutover trigger disetujui dan dilakukan secara terencana. Service dan trigger tidak boleh menulis saldo bersamaan.
- `stok_ditambahkan` tidak boleh dipakai untuk menambah saldo tersedia untuk kedua kalinya. Makna agregat tersebut dan perlakuan retur/kompensasi masih menunggu keputusan.

## 2. Retur dari transaksi KELUAR

Retur pemakai mencatat barang yang sebelumnya dikeluarkan dan secara fisik dikembalikan ke inventori. Rekomendasi adalah menghubungkan retur ke transaksi `KELUAR` asal, barang, dan kuantitas asal, sehingga jumlah yang dikembalikan dapat ditelusuri dan dibatasi.

Penerimaan fisik tidak sama dengan kelayakan untuk stok tersedia. Pada saat retur, barang perlu diperiksa dan diklasifikasikan setidaknya sebagai:

| Kondisi saat diterima kembali | Dampak konseptual |
|---|---|
| Masih layak pakai dan diterima kembali | Tambahkan ke stok tersedia setelah pemeriksaan dan posting retur. |
| Rusak, terkontaminasi, kedaluwarsa, atau tidak layak | Catat sebagai retur, tetapi jangan tambahkan ke stok tersedia yang dapat dikeluarkan. Perlakuan buang/perbaikan memerlukan proses tersendiri. |
| Belum diperiksa atau perlu karantina | Catat sebagai diterima/ditahan; jangan anggap tersedia sampai status pemeriksaan diputuskan. |

Skema yang terdokumentasi belum menunjukkan klasifikasi kondisi, status karantina, atau lokasi stok terpisah. Karena itu, menyimpan hanya kuantitas retur pada `detail_transaksi` dan langsung menaikkan `stok_tersedia` dapat membuat stok layak pakai tampak lebih besar dari kenyataan. Apakah barang karantina dihitung sebagai saldo fisik tetapi dikecualikan dari saldo tersedia, dan bagaimana perbedaan itu direpresentasikan, perlu diputuskan sebelum implementasi.

Validasi yang direkomendasikan: transaksi asal harus merupakan `KELUAR` yang telah diposting; barang dan satuan harus cocok; jumlah retur harus positif dan tidak melampaui jumlah yang masih dapat diretur dari detail asal setelah retur terdahulu dan pembalikan terdahulu diperhitungkan. Batas kumulatif adalah batas administratif, bukan bukti bahwa barang masih layak. Pemeriksaan kondisi dan saldo yang dapat dipulihkan tetap diperlukan.

## 3. Retur kepada pemasok

Retur pemasok mencatat barang yang sebelumnya diterima melalui transaksi `MASUK` dan kemudian dikirim kembali. Rekomendasi adalah merujuk transaksi `MASUK` asal, detail barang terkait, kuantitas, alasan, dan bukti yang tersedia. Referensi menghubungkan pengiriman retur dengan penerimaan yang melandasinya.

Secara konseptual, barang yang benar-benar dikirim kembali mengurangi stok yang tersedia. Posting harus menolak jumlah yang melebihi kuantitas penerimaan asal yang masih dapat diretur setelah retur pemasok sebelumnya dan kompensasi yang relevan dihitung. Barang juga harus masih berada dalam penguasaan inventori dan memenuhi syarat pengembalian pemasok; saldo tersedia harus diperiksa agar transaksi tidak membuat saldo negatif.

Jangan mengurangi atau menulis ulang jumlah historis `MASUK` asal. Retur adalah kejadian baru dengan nomor dan alasan sendiri. Apakah `stok_ditambahkan` merupakan metrik penerimaan bruto yang tetap atau metrik neto setelah retur masih pending; rekomendasi teknisnya adalah tidak mengubah saldo tersedia melalui agregat tersebut dan menjadikan transaksi yang diposting sebagai jejak arus.

## 4. Kompensasi transaksi yang telah diposting

Kompensasi adalah transaksi baru yang merujuk transaksi asal dan membalik dampak saldo seluruhnya atau sebagian. Transaksi asal tetap utuh. Kompensasi harus memiliki nomor transaksi unik, alasan, pengguna, waktu, referensi asal, barang, kuantitas, serta hubungan yang cukup untuk mengetahui apakah pembalikan penuh atau sebagian.

Untuk kompensasi parsial, total kuantitas yang sudah dikompensasikan tidak boleh melampaui kuantitas asal yang masih terbuka untuk koreksi. Validasi memperhitungkan kompensasi terdahulu, termasuk permintaan yang diposting bersamaan. Kompensasi tidak boleh dianggap sebagai retur fisik: keduanya dapat memiliki arah stok yang sama, tetapi sebab dan bukti audit berbeda.

Contoh arah pembalikan konseptual:

- `MASUK` asal menambah saldo. Kompensasi kesalahan `MASUK` mengurangi saldo sebesar kuantitas yang dibalik, setelah pemeriksaan kecukupan saldo.
- `KELUAR` asal mengurangi saldo. Kompensasi kesalahan `KELUAR` menambah saldo sebesar kuantitas yang dibalik, dengan validasi bahwa pembalikan tidak diterapkan ulang.

Untuk koreksi parsial, pembalikan hanya atas selisih dapat menghindari gerakan ekstra, asalkan detail koreksi dan maksud bisnis tercatat dengan jelas. Alternatif yang lebih eksplisit adalah kompensasi penuh terhadap transaksi asal, kemudian mem-posting transaksi pengganti dengan nilai benar. Pilihan pola penuh atau selisih harus disetujui; jangan mencampur keduanya untuk koreksi yang sama.

### Contoh transaksi

Contoh saldo di bawah mengasumsikan barang bersatuan langsung kg, semua kuantitas valid, tidak ada reservasi/karantina yang mengubah stok tersedia, dan transaksi diposting satu kali.

| Kejadian | Entri koreksi/retur yang direkomendasikan | Dampak konseptual pada stok tersedia | Catatan audit |
|---|---|---|---|
| `KELUAR` 10 kg; 2 kg kembali dan masih layak | Retur pemakai 2 kg yang merujuk `KELUAR` asal, setelah pemeriksaan. | Tambah 2 kg; hanya barang yang dinyatakan layak masuk stok tersedia. | Catat asal, kondisi, pemeriksa, alasan, dan kuantitas. |
| `KELUAR` 10 kg; 2 kg kembali tetapi rusak | Retur pemakai 2 kg dengan disposisi rusak/ditahan. | Tidak menambah stok tersedia. Saldo fisik/karantina perlu representasi yang belum ditetapkan. | Catat kondisi dan keputusan tindak lanjut; jangan menyamarkan sebagai retur layak. |
| `MASUK` 20 kg; 3 kg dikembalikan ke pemasok | Retur pemasok 3 kg yang merujuk penerimaan asal dan alasan. | Kurangi 3 kg, jika barang tersedia dan benar-benar dikirim. | Batasi terhadap kuantitas penerimaan yang masih dapat diretur serta saldo terkunci. |
| `KELUAR` 10 kg dikoreksi menjadi 8 kg | Kompensasi parsial 2 kg atas kelebihan `KELUAR`, atau pembalikan penuh 10 kg lalu `KELUAR` pengganti 8 kg. | Pola selisih: tambah 2 kg. Pola penuh-pengganti: +10 kg lalu -8 kg dalam rangkaian atomik yang terlacak; hasil neto +2 kg. | Pilih satu pola, rujuk transaksi asal, catat alasan dan transaksi pengganti jika ada. |
| `MASUK` 20 kg dikoreksi menjadi 18 kg | Kompensasi parsial 2 kg atas kelebihan `MASUK`, atau pembalikan penuh 20 kg lalu `MASUK` pengganti 18 kg. | Pola selisih: kurangi 2 kg. Pola penuh-pengganti: -20 kg lalu +18 kg dalam rangkaian atomik yang terlacak; hasil neto -2 kg. | Tolak jika pengurangan membuat saldo tidak sah; pilih satu pola dan rujuk semua transaksi terkait. |

Kompensasi penuh dan transaksi pengganti sebaiknya menjadi satu operasi bisnis atomik atau proses yang memiliki status/rekonsiliasi yang tidak memungkinkan keadaan antara disalahartikan sebagai hasil akhir. Cara penyimpanan status tersebut belum tersedia/ditetapkan.

## 5. Audit, validasi, dan konkurensi

### Data yang telah tersedia menurut dokumentasi skema

Header `transaksi` terdokumentasi memiliki `nomor_transaksi` (unik), `tanggal`, `jenis`, `id_user`, serta `keterangan` yang dapat `NULL`. Detail memiliki `id_transaksi`, `id_barang`, dan `jumlah`. Jenis yang terdokumentasi adalah `MASUK`, `KELUAR`, dan `PENYESUAIAN`. Detail skema dan hasil audit perlu dirujuk lagi bila implementasi dimulai; kondisi CHECK aktual juga memerlukan verifikasi.

Kolom tersebut menyediakan identitas transaksi, pelaku header, tanggal, keterangan bebas, barang, dan jumlah. Dokumentasi skema tidak menunjukkan referensi transaksi asal/kompensasi, klasifikasi kondisi retur, alasan terstruktur/wajib, status posting/void eksplisit, status kelayakan/karantina, jumlah kumulatif yang telah diretur/dikompensasikan, atau waktu penerimaan/pemeriksaan yang terpisah. Ini adalah kesenjangan kebutuhan, bukan instruksi untuk menambah kolom sekarang. Pastikan kembali terhadap skema aktual sebelum menyusun perubahan skema.

### Validasi dan posting yang direkomendasikan

1. Pastikan transaksi asal ada, telah diposting, jenisnya sesuai arah kejadian, dan detail barang/satuannya cocok. Definisi status posted aktual belum terlihat eksplisit pada skema terdokumentasi, sehingga kebijakan status memerlukan desain.
2. Jumlah per baris harus positif dan sesuai satuan serta presisi yang kelak disetujui. Jumlah nol/negatif bukan cara menyatakan arah; arah ditentukan oleh jenis transaksi/operasi. `DECIMAL(12,3)` masih rekomendasi sementara, bukan keputusan final.
3. Validasi retur dan kompensasi terhadap kuantitas asal yang masih tersisa setelah seluruh kejadian terkait dihitung. Untuk retur pemasok dan kompensasi pengurang stok, validasi pula saldo barang yang terkunci agar tidak menjadi negatif.
4. Terapkan idempotensi per nomor transaksi. Request ulang dengan nomor dan payload ternormalisasi yang sama mengembalikan transaksi yang sudah tersimpan tanpa memengaruhi saldo lagi; nomor sama dengan payload berbeda harus ditolak sebagai konflik. Payload mencakup jenis, sumber asal, barang, kuantitas, alasan/kondisi relevan, dan pengguna sesuai kebijakan.
5. Dalam satu database transaction, kunci transaksi/detail asal dan baris barang yang terdampak dengan `lockForUpdate`; untuk banyak barang, gunakan urutan ID yang konsisten. Hitung sisa yang dapat diretur/dikompensasikan dan saldo dari data terkunci, tulis transaksi baru, lalu perbarui saldo sesuai aturan yang disetujui.
6. Simpan header, detail, referensi audit, dan saldo secara atomik. Kegagalan apa pun membatalkan seluruh perubahan. Bila dua proses berlomba atas sisa kuantitas asal yang sama, hanya posting yang masih memenuhi batas setelah memperoleh lock boleh berhasil.
7. Jangan mengizinkan edit/hapus transaksi posted untuk mengoreksi hasil. Koreksi lanjutan dilakukan dengan kejadian kompensasi baru yang juga immutable setelah diposting.

Unique `nomor_transaksi` mencegah nomor berulang, tetapi tidak sendiri menjamin idempotensi dan tidak membatasi total retur/kompensasi per sumber. Referensi asal, akumulasi kuantitas terkait, perbandingan payload, lock, dan transaksi database bekerja bersama untuk mencegah posting ganda maupun melebihi batas.

## 6. Rekomendasi teknis untuk ditinjau

- Bedakan retur pemakai, retur pemasok, dan kompensasi sebagai jenis kejadian/audit yang berbeda, meskipun dampak saldo beberapa kasus searah.
- Pertahankan transaksi asal; setiap retur/kompensasi menjadi catatan baru dengan nomor unik, referensi asal, alasan, pelaku, waktu, dan kuantitas.
- Tambahkan ke stok tersedia hanya barang retur pemakai yang telah diperiksa dan dinyatakan layak; barang rusak/karantina tidak boleh otomatis menambah saldo yang dapat dikeluarkan.
- Kaitkan retur pemakai ke `KELUAR` asal dan retur pemasok ke `MASUK` asal. Batasi jumlah kumulatif berdasarkan jumlah asal yang masih memenuhi syarat.
- Untuk koreksi, tentukan satu pola konsisten: kompensasi selisih atau pembalikan penuh lalu transaksi pengganti. Pastikan rangkaian tidak menimbulkan dampak ganda.
- Gunakan idempotensi nomor plus kesamaan payload, lock atas asal dan barang, dan database transaction atomik melalui Laravel Service setelah cutover trigger.
- Jangan menjadikan `stok_ditambahkan` komponen saldo atau mengubahnya sebagai bagian rekomendasi ini; makna agregatnya masih menunggu keputusan.

## 7. Keputusan yang masih memerlukan konfirmasi

1. Apakah retur pemakai yang layak langsung kembali ke stok tersedia, atau harus melalui pemeriksaan/persetujuan tertentu?
2. Bagaimana stok fisik rusak dan karantina dibedakan dari stok tersedia; apakah diperlukan saldo/lokasi/status terpisah?
3. Apakah retur pemasok hanya boleh dilakukan dari penerimaan asal dan bagaimana menetapkan kuantitas yang masih dapat diretur, termasuk barang yang sudah dipakai atau dipindahkan?
4. Apakah koreksi menggunakan kompensasi sebesar selisih atau pembalikan penuh lalu transaksi pengganti? Apakah pola boleh berbeda menurut kasus?
5. Jenis transaksi apa yang akan mewakili retur dan kompensasi? Enum saat ini hanya mencantumkan `MASUK`, `KELUAR`, `PENYESUAIAN`; pemakaian ulang jenis yang ada atau perluasan enum memerlukan persetujuan dan analisis skema terpisah.
6. Data referensi asal, alasan wajib, status posting, pemeriksaan kondisi, kuantitas kumulatif, dan hubungan transaksi pengganti apa yang perlu disimpan, serta bagaimana tanpa kehilangan audit?
7. Bagaimana menangani penerimaan asal yang dikoreksi/kompensasi setelah sudah ada retur pemasok, atau pengeluaran asal setelah sudah ada retur pemakai?
8. Presisi kuantitas dan validasi pecahan tetap mengikuti keputusan satuan yang belum final.
9. Kapan cutover trigger dilakukan? Sampai cutover yang disetujui selesai, Service tidak boleh menjadi penulis saldo paralel dengan trigger.

## 8. Risiko bila kebijakan belum ditetapkan

- Barang rusak/karantina dapat salah dihitung sebagai tersedia dan kemudian dikeluarkan kembali.
- Retur atau kompensasi tanpa referensi sumber dapat melampaui kuantitas asal atau tidak dapat ditelusuri.
- Koreksi parsial dan pembalikan penuh yang tercampur dapat mengembalikan atau mengurangi saldo dua kali.
- Retur pemasok yang berlomba dapat sama-sama memakai kuantitas penerimaan tersisa yang sama jika tidak ada locking dan transaksi atomik.
- Nomor unik tanpa pemeriksaan payload memungkinkan request yang diulang atau berbeda ditangani keliru; tanpa idempotensi, saldo dapat berubah berulang.
- Pengubahan/penghapusan transaksi asal merusak histori dan membuat perhitungan kompensasi tidak dapat dipercaya.
- Skema saat ini yang tidak menunjukkan referensi asal/status/kondisi eksplisit mungkin tidak cukup untuk menegakkan aturan tanpa desain tambahan.
- Trigger dan Laravel Service yang aktif bersamaan dapat menggandakan perubahan saldo. Perlu cutover terdokumentasi dengan backup, penghentian jalur tulis, dan verifikasi sebelum Service mengambil alih.

## 9. Batas tahap ini

Semua isi adalah analisis dan rekomendasi untuk ditinjau, bukan keputusan final atau instruksi perubahan skema. Tidak ada kode Laravel, database, data, migration, trigger, atau dokumen kebijakan sebelumnya yang diubah. Tahap implementasi memerlukan persetujuan atas perlakuan stok, audit, validasi, dan rancangan skema.
