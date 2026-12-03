# Analisis Kebijakan Pengelolaan Barang Kemasan

**Tahap:** 4.4.4 — Analisis kebijakan pengelolaan barang kemasan  
**Status:** Rekomendasi untuk ditinjau; butir pada bagian keputusan pending belum disetujui.

Dokumen ini merinci kebijakan konseptual dari `docs/PACKAGING_AND_UNIT_CONVERSION.md`. Contoh ukuran hanya ilustrasi. Kapasitas aktual harus dibuktikan dari spesifikasi produk yang digunakan. Tidak ada perubahan skema, data, atau aplikasi pada tahap ini.

## 1. Ringkasan rekomendasi

1. Produk dengan ukuran kemasan berbeda sebaiknya menjadi varian barang dengan kode barang berbeda agar saldo, harga, penerimaan, dan pengeluaran tidak tercampur.
2. Untuk kemasan yang sudah dibuka, jumlah wadah yang masih dimiliki tetap satu. Kapasitas nominal tidak boleh ditampilkan sebagai isi aktual yang tersedia jika sisa isi tidak dicatat.
3. Konversi otomatis paling aman sebagai nilai turunan untuk informasi ketika spesifikasi kemasan terverifikasi dan tetap. Jangan memakai konversi untuk mem-posting stok sebelum aturan varian, isi parsial, perubahan kapasitas, dan pembulatan disepakati.
4. Perubahan ukuran/kapasitas produk harus membuat versi spesifikasi baru atau menyimpan snapshot kapasitas pada transaksi. Riwayat transaksi lama tidak boleh mengikuti kapasitas terbaru secara retroaktif.
5. Kapasitas wajib jika dipakai untuk perhitungan atau laporan isi. Kapasitas dapat kosong bila aplikasi hanya mencatat jumlah kemasan dan belum mempunyai spesifikasi terverifikasi; konversi harus dinonaktifkan untuk barang itu.
6. Barang lama dipertahankan dengan semantik saldo dan satuan yang ada. Jangan mengklasifikasikan ulang barang berdasarkan nama atau mengubah satuan saldo tanpa rekonsiliasi dan rencana terpisah.

## 2. A. Variasi ukuran kemasan

Jika produk yang sama tersedia dalam botol 600 ml dan 1.500 ml, rekomendasinya adalah mencatat keduanya sebagai varian barang yang berbeda dengan `kode_barang` berbeda. Contoh konseptual: `MINYAK-600ML` dan `MINYAK-1500ML`. Nama tampilan dapat berbagi nama produk utama, tetapi varian harus menyebut ukuran dan satuan.

Pemisahan ini menjaga jumlah stok dalam botol tetap bermakna. Satu botol 600 ml tidak setara dengan satu botol 1.500 ml; menyimpan keduanya di satu saldo botol akan menghilangkan informasi kapasitas. Harga beli, pemasok, kapasitas, dan ketersediaan juga dapat berbeda.

Jika kelak diperlukan laporan gabungan untuk produk induk, varian dapat dikelompokkan untuk analisis tanpa menggabungkan saldo fisiknya. Perbedaan merek, formulasi, atau spesifikasi yang memengaruhi pemakaian juga harus dipertimbangkan sebagai varian tersendiri.

## 3. B. Kemasan terbuka dan isi tersisa

Contoh: satu galon berkapasitas nominal 19 liter telah digunakan 2 liter.

- **Jumlah wadah:** masih 1 galon selama wadah masih ada, termasuk saat sudah dibuka. Pemakaian sebagian tidak otomatis mengurangi hitungan kemasan menjadi nol atau pecahan galon.
- **Kapasitas nominal:** 19 liter per galon; ini menjelaskan ukuran kemasan, bukan isi aktual yang tersisa.
- **Sisa isi aktual:** secara aritmetika contoh adalah 17 liter, tetapi nilainya hanya benar jika jumlah awal 19 liter dan pemakaian 2 liter terukur serta dicatat. Kebijakan tahap 4.4.3 belum memasukkan saldo parsial ke hitungan kemasan.

Jika aplikasi hanya menyimpan jumlah kemasan, saldo `1 galon` berarti satu wadah masih ada; aplikasi tidak dapat menyimpulkan bahwa tersedia 19 liter untuk digunakan. Menampilkan `1 × 19 = 19 liter` sebagai **stok tersedia aktual** akan menyesatkan setelah kemasan dibuka.

Rekomendasi bertahap:

- **Baseline sederhana:** catat jumlah wadah/kemasan yang dimiliki sebagai bilangan bulat. Tampilkan kapasitas sebagai kapasitas nominal atau potensi isi, dengan label yang jelas dan bukan saldo isi aktual. Jika bisnis memerlukan sisa isi tepat, baseline ini belum cukup.
- **Fitur isi parsial terpisah:** catat identitas/status kemasan terbuka dan kuantitas sisa isi dalam satuan dasar (misalnya liter), atau desain model saldo isi yang setara. Aturan harus menetapkan kapan saldo wadah berkurang, bagaimana pembukaan/penutupan direkam, dan bagaimana isi yang tumpah/rusak/kadaluarsa dikoreksi.

Untuk pengeluaran yang menghabiskan satu wadah, jumlah kemasan dapat berkurang satu sesuai transaksi. Untuk pengeluaran sebagian, hitungan wadah tetap satu; saldo isi hanya berubah jika fitur parsial sudah diterapkan. Jangan mengurangi jumlah kemasan dan juga mengurangi saldo isi penuh untuk satu pemakaian yang sama.

## 4. C. Kapan konversi otomatis aman

Contoh: 1 galon = 19 liter; 1 tabung LPG = 3 kg isi bersih.

Konversi otomatis paling aman untuk menghitung **nilai turunan** atau membantu input bila semua kondisi berikut terpenuhi:

- Produk dan variannya teridentifikasi secara unik.
- Kapasitas per kemasan berasal dari spesifikasi yang terverifikasi dan berlaku untuk varian/transaksi tersebut.
- Satuan stok dan satuan kapasitas mempunyai hubungan yang jelas; jumlah unit dikalikan kapasitas satu jenis saja.
- Untuk konversi antar satuan, kedua satuan berada pada dimensi yang kompatibel (misalnya galon ke liter, atau tabung LPG ke kg isi bersih). Konversi massa ke volume tidak dilakukan tanpa faktor fisik produk yang sah dan terverifikasi.
- Kondisi kemasan sesuai asumsi kapasitas penuh. Konversi kapasitas nominal ke isi tersisa tidak aman untuk kemasan terbuka tanpa pencatatan parsial.
- Skala desimal, validasi, pembulatan, dan perlakuan saat kapasitas berubah telah disepakati.

Pada awal implementasi, rekomendasinya adalah memakai konversi hanya untuk tampilan/perhitungan turunan yang tidak mengubah saldo. Posting transaksi sebaiknya tetap memakai satuan stok yang ditetapkan bagi barang tersebut. Konversi otomatis untuk membuat pergerakan stok lintas satuan memerlukan keputusan eksplisit, transaksi yang dapat diaudit, dan penanganan idempotensi.

Konversi harus dilarang jika kapasitas tidak diketahui/terverifikasi, barang menyatukan beberapa ukuran kemasan, produk tidak jelas, kemasan sudah dibuka tetapi isinya tidak dilacak, satuan berbeda dimensi, atau hasil bergantung pada berat tabung total alih-alih berat bersih isi. Contoh LPG `3 kg` berarti isi gas bersih; berat tabung tidak termasuk dalam kapasitas tersebut.

## 5. D. Perubahan kapasitas dan histori

Contoh: produk yang sebelumnya berisi 1 liter per botol kemudian diganti menjadi 900 ml per botol. Kapasitas baru tidak boleh menimpa kapasitas lama untuk semua transaksi, karena transaksi historis yang mencatat 1 botol akan berubah makna saat dibaca ulang.

Rekomendasi konseptual:

- Perlakukan ukuran kemasan yang berubah sebagai varian barang baru dengan kode baru jika kedua ukuran masih ada bersamaan atau saldo lama masih berjalan.
- Jika perubahan menggantikan produk lama sepenuhnya, pertahankan histori varian lama dan buat spesifikasi/versi baru dengan tanggal berlaku; jangan mengedit kapasitas secara retroaktif.
- Transaksi berbasis kemasan perlu menyimpan referensi versi spesifikasi atau snapshot `kapasitas_per_kemasan` dan `satuan_kapasitas` yang berlaku saat transaksi diposting. Riwayat katalog saja tidak cukup jika nilai lama dapat diedit atau versi yang dipakai tidak dapat diketahui.
- Penyesuaian saldo antar varian/ukuran harus menjadi pergerakan yang dapat diaudit, bukan perubahan kapasitas yang diam-diam mengubah total isi historis.

Pilihan antara selalu membuat kode barang baru, memakai versi spesifikasi, atau memakai keduanya masih menunggu persetujuan dan desain identitas produk.

## 6. E. Kapan kapasitas wajib atau boleh kosong

**Rekomendasi:** kapasitas wajib dan positif untuk varian berbasis kemasan apabila kapasitas digunakan pada konversi, laporan total isi, estimasi pemakaian, atau validasi pembelian. Satuan kapasitas juga wajib dan harus sesuai dimensi isi.

Kapasitas boleh kosong pada dua kondisi konseptual:

1. Barang dikelola langsung dalam satuan isi/benda (misalnya kg, liter, pcs) dan kapasitas kemasan luar tidak menjadi bagian dari perhitungan saldo.
2. Barang dicatat per kemasan, tetapi spesifikasi kapasitas belum tersedia/terverifikasi dan sistem hanya menggunakan hitungan kemasan. Dalam kondisi ini, tandai bahwa kapasitas belum diketahui dan blokir fitur konversi/total isi; jangan memperlakukan kosong sebagai nol atau memakai nilai tebakan.

Jika kapasitas sudah menjadi syarat operasional bagi suatu kelompok barang, sistem sebaiknya mencegah item kelompok tersebut dipakai untuk konversi sebelum kapasitas dan satuannya lengkap. Apakah semua barang kemasan harus mengisi kapasitas sejak awal masih merupakan keputusan pengguna.

## 7. F. Barang lama dan transisi semantik

Audit menunjukkan skema aktual memiliki `barang.satuan` dan saldo dalam satuan yang tercatat saat ini; contoh mencakup barang bersatuan `kg`, `liter`, dan `tabung`. Ada barang yang namanya menyebut kemasan tetapi saldo dicatat dalam isi, seperti Air Mineral Galon bersatuan `liter`; nama saja tidak cukup untuk menyatakan bahwa saldo itu jumlah galon. Data audit historis juga tidak menunjukkan isi pecahan karena kolom kuantitas masih `INT(11)`.

Rekomendasi transisi yang mempertahankan histori:

1. Pertahankan setiap saldo, transaksi, satuan lama, dan kode barang apa adanya sampai maknanya dipastikan bersama pemilik proses.
2. Klasifikasikan barang melalui inventarisasi terkontrol berdasarkan cara penerimaan, pencatatan, dan pengeluaran aktual—bukan menebak dari nama, kategori, atau satuan pemasok.
3. Untuk barang yang saldo saat ini langsung dalam kg/liter, pertahankan sebagai satuan langsung kecuali pemilik proses menyetujui konversi dan rekonsiliasi saldo secara eksplisit.
4. Jika barang lama perlu dicatat sebagai kemasan, jangan menafsirkan angka saldo lama (misalnya `19`) sebagai 19 galon atau satu galon tanpa bukti. Buat rencana konversi/varian terpisah dengan saldo awal terverifikasi dan jejak audit.
5. Simpan satuan dan makna kuantitas yang dipakai pada transaksi historis. Perubahan katalog ke depan tidak boleh mengubah interpretasi transaksi yang telah diposting.
6. Lakukan perubahan semantik hanya melalui tahap migrasi data yang terpisah, dengan backup, pemetaan sumber-target, rekonsiliasi sebelum/sesudah, dan persetujuan. Tahap ini tidak melakukan migrasi.

## 8. Rekomendasi yang dianggap layak

- Bedakan mode stok langsung dan stok berbasis kemasan secara eksplisit; jangan menyimpulkan mode dari nama barang.
- Gunakan kode barang berbeda untuk ukuran/kapasitas kemasan yang berbeda selama varian itu dapat memiliki saldo atau transaksi sendiri.
- Pertahankan jumlah kemasan sebagai bilangan bulat. Kapasitas nominal hanya metadata spesifikasi dan bukan saldo isi tersisa.
- Simpan versi atau snapshot kapasitas pada saat transaksi agar histori tidak berubah.
- Wajibkan kapasitas terverifikasi sebelum konversi atau laporan isi; biarkan kapasitas kosong hanya jika tidak dibutuhkan dan konversi diblokir.
- Mulai dengan konversi turunan yang hanya untuk informasi. Jangan mengubah saldo melalui konversi otomatis sebelum alur dan auditnya disetujui.
- Pertahankan data lama; klasifikasi dan konversi semantik harus dilakukan terpisah setelah pemetaan serta rekonsiliasi.

## 9. Keputusan yang masih membutuhkan persetujuan pengguna

1. Apakah setiap variasi ukuran kemasan selalu mendapat kode barang terpisah, termasuk saat ukuran lama sudah tidak dibeli?
2. Apakah kapasitas wajib untuk semua barang berbasis kemasan, atau boleh kosong untuk barang yang hanya dihitung per wadah?
3. Bagaimana kebijakan kemasan terbuka: hanya hitung wadah, catat saldo isi parsial, atau model lain? Apa definisi stok “tersedia” pada masing-masing model?
4. Apakah konversi otomatis kelak hanya untuk tampilan atau boleh digunakan untuk membentuk/mengubah kuantitas transaksi dan saldo?
5. Apakah histori memakai versi spesifikasi efektif tanggal, snapshot pada transaksi, atau keduanya?
6. Bagaimana mengelola barang kemasan lama yang saldonya sekarang tercatat langsung dalam kg/liter, termasuk contoh Air Mineral Galon?
7. Sumber spesifikasi apa yang dianggap sah, siapa yang dapat mengesahkannya, dan bagaimana perubahan pemasok/label ditangani?
8. Skala `DECIMAL`, kebijakan pembulatan, serta batas kapasitas belum final; apakah aturan yang sama berlaku bagi kapasitas per kemasan dan stok isi?

## 10. Risiko jika kebijakan tidak ditetapkan

- Varian ukuran dapat tercampur sehingga hitungan botol tidak mewakili volume atau nilai persediaan yang benar.
- Kapasitas nominal kemasan yang sudah dibuka dapat dilaporkan sebagai isi tersedia, menghasilkan saldo dan keputusan pembelian yang keliru.
- Konversi dari unit kemasan ke kg/liter yang salah atau lintas dimensi dapat menggandakan, mengurangi, atau mengubah makna stok.
- Mengedit kapasitas secara langsung dapat mengubah interpretasi histori transaksi dan laporan lama.
- Kapasitas kosong/tebakan tanpa aturan dapat memunculkan konversi yang tampak valid tetapi tidak dapat dipertanggungjawabkan.
- Mengubah data lama tanpa pemetaan bisa membuat saldo, detail transaksi, dan rekonsiliasi tidak lagi sejalan.
- Tanpa kebijakan isi parsial, angka jumlah kemasan tetap benar sebagai wadah, tetapi tidak cukup untuk menyatakan secara tepat berapa banyak isi yang masih dapat digunakan.

## 11. Batas tahap ini

Dokumen ini hanya berisi analisis dan rekomendasi konseptual. Tidak ada database aktif, tabel, migration, trigger, model, kode aplikasi, atau data barang yang diubah. Semua contoh kapasitas harus diverifikasi terhadap spesifikasi produk sebenarnya sebelum digunakan.
