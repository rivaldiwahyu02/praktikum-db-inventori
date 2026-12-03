# Rancangan Satuan Kemasan dan Konversi Kapasitas

**Tahap:** 4.4.3 — Perancangan aturan satuan kemasan dan konversi kapasitas  
**Status:** Rancangan konseptual untuk ditinjau; bukan persetujuan perubahan skema.

Dokumen ini melengkapi `docs/QUANTITY_RULES.md` dengan membedakan jumlah kemasan yang disimpan sebagai stok dari kapasitas isi di dalam setiap kemasan. Kapasitas pada contoh di sini bukan spesifikasi final produk. Nilai aktual harus mengikuti label atau spesifikasi barang yang benar-benar dibeli dan digunakan.

## 1. Satuan stok dan satuan kapasitas isi

- **Satuan stok** menjawab “berapa banyak unit persediaan yang dimiliki dan dipindahkan?” Contohnya galon, tabung, botol, kg, liter, atau pcs.
- **Kapasitas isi** menjawab “berapa banyak isi yang terdapat dalam satu kemasan?” Contohnya 19 liter per galon, 3 kg isi gas per tabung, atau 1 liter per botol.
- Jumlah stok dan kapasitas isi adalah besaran berbeda. Satu transaksi stok berbasis kemasan menambah/mengurangi jumlah kemasan. Total kapasitas isi adalah nilai turunan, bukan jumlah kemasan itu sendiri.
- Satuan isi harus menyatakan dimensi yang sesuai. Kapasitas dalam kg tidak boleh langsung dijumlahkan atau dikonversi menjadi liter tanpa aturan konversi fisik yang sah, misalnya densitas produk yang terverifikasi.

## 2. Barang bersatuan langsung dan barang berbasis kemasan

### Satuan langsung

Stok langsung dicatat dalam satuan ukur barang tanpa menghitung kemasan luarnya. Contoh konseptual:

- Tepung: stok dalam kg.
- Susu curah: stok dalam liter.
- Telur: stok dalam pcs.

Untuk barang seperti ini, kapasitas per kemasan tidak diperlukan untuk menghitung saldo. Jika barang diterima dalam karung atau jeriken, penerimaan harus dicatat dalam satuan stok setelah jumlah isi terverifikasi atau memakai mekanisme konversi yang kelak disetujui.

### Berbasis kemasan

Stok dicatat sebagai jumlah kemasan utuh, sementara kapasitas menjelaskan isi nominal per kemasan. Contoh konseptual (angka hanya ilustrasi):

| Barang | Satuan stok | Contoh kapasitas per kemasan | Satuan kapasitas | Catatan |
|---|---|---:|---|---|
| Air galon | galon | 19 | liter | Gunakan kapasitas tertera untuk jenis galon yang benar; jangan menganggap semua galon berisi 19 liter. |
| LPG | tabung | 3 | kg | 3 kg adalah berat bersih isi gas, bukan berat total tabung. Verifikasi varian dan label produk. |
| Minyak goreng botol | botol | 1 | liter | Kapasitas mengikuti ukuran botol yang dibeli; ukuran berbeda mungkin perlu dibedakan. |

Angka pada tabel bukan klaim bahwa data barang yang ada sudah memiliki kemasan atau kapasitas tersebut. Audit mencatat beberapa barang dengan unit `liter`, `kg`, atau `tabung`; perubahan dari pencatatan langsung menjadi stok berbasis kemasan akan mengubah semantik jumlah dan memerlukan keputusan serta konversi data terpisah.

## 3. Jumlah kemasan dan total kapasitas isi

Untuk produk berbasis kemasan:

```text
total kapasitas isi = jumlah kemasan × kapasitas per kemasan
```

Contoh ilustratif: 4 galon × 19 liter per galon = 76 liter total kapasitas isi. Saldo stok tetap **4 galon**; angka 76 liter adalah kuantitas isi turunan. Sistem tidak boleh mencatat keduanya sebagai dua saldo independen yang bisa berubah tanpa sinkronisasi.

Untuk barang bersatuan langsung, jumlah stok sudah dinyatakan dalam satuan isi/benda (misalnya 2,5 kg tepung, 5 liter susu curah, atau 30 pcs telur). Rumus kemasan tidak diterapkan kecuali barang dan transaksi memang didefinisikan berbasis kemasan.

Pada rancangan ini, pergerakan transaksi untuk barang berbasis kemasan menggunakan jumlah kemasan utuh. Sistem boleh menampilkan total kapasitas isi sebagai informasi turunan setelah kapasitas produk diketahui dan tervalidasi. Konversi otomatis pada transaksi belum diputuskan.

## 4. Aturan validasi yang direkomendasikan

- Jumlah kemasan untuk barang berbasis kemasan harus berupa bilangan bulat positif pada transaksi masuk/keluar. Saldo kemasan dan batas minimum kemasan juga harus bilangan bulat nonnegatif.
- Jumlah stok untuk barang bersatuan langsung mengikuti aturan satuan dalam `docs/QUANTITY_RULES.md`: saat ini direkomendasikan pecahan sampai skala yang disetujui untuk kg/liter dan bilangan bulat bagi unit diskret.
- Jika kapasitas dicatat, nilainya harus positif, bukan nol atau negatif, dan memiliki satuan kapasitas yang jelas serta cocok dengan jenis isi produk.
- Kapasitas hanya boleh diisi dari spesifikasi produk terverifikasi, misalnya label, katalog pemasok, atau dokumen produk. Jangan menyimpulkan kapasitas dari nama barang, kategori, atau ukuran nama kemasan saja.
- Validasi harus menolak satuan kapasitas yang tidak dikenal, ketidakcocokan dimensi, dan kapasitas kosong bila kebijakan barang tersebut mewajibkannya. Apakah kapasitas wajib untuk semua barang kemasan masih pending.
- Kapasitas isi boleh menggunakan `DECIMAL` untuk mendukung nilai pecahan, tetapi presisi dan skalanya mengikuti keputusan kuantitas yang belum final. Rekomendasi sementara di `QUANTITY_RULES.md` adalah `DECIMAL(12,3)` untuk kolom kuantitas, bukan persetujuan bahwa tipe atau presisi kapasitas sudah final.
- Hindari floating point biner untuk mengalikan jumlah kemasan dan kapasitas. Nilai desimal harus dihitung dan ditampilkan dengan skala serta aturan pembulatan yang disepakati.

## 5. Kemasan dibuka dan pencatatan isi parsial

Menggunakan sebagian isi kemasan **tidak otomatis mengurangi jumlah kemasan**. Dalam model kemasan utuh, satu galon tetap tercatat sebagai satu galon sampai aturan transaksi menyatakan kemasan itu habis atau dikeluarkan seluruhnya. Kapasitas total pada tampilan adalah kapasitas nominal berdasarkan jumlah kemasan, bukan pengukuran sisa isi setelah dibuka.

Jika operasional perlu mencatat sisa isi kemasan terbuka, hal itu memerlukan fitur dan model saldo parsial yang dirancang terpisah. Alternatif konseptual yang perlu dievaluasi antara lain mencatat stok isi dalam satuan dasar, atau mencatat status kemasan terbuka beserta sisa kapasitas. Kedua pendekatan berdampak pada transaksi, rekonsiliasi, dan jejak audit; dokumen ini tidak memilih atau mengimplementasikannya.

## 6. Usulan atribut data konseptual

Atribut berikut adalah usulan untuk desain lanjutan, **bukan instruksi untuk menambah kolom sekarang**:

| Atribut konseptual | Kegunaan |
|---|---|
| `jenis_pengelolaan_stok` | Membedakan stok bersatuan langsung dan stok berbasis kemasan. Nama/nilai enum belum ditetapkan. |
| `satuan_stok` | Satuan saldo/pergerakan yang dihitung, misalnya kg, liter, pcs, galon, tabung, atau botol. Perannya terhadap kolom `barang.satuan` yang ada perlu diputuskan. |
| `kapasitas_per_kemasan` | Nilai isi nominal dari satu kemasan untuk barang berbasis kemasan. Dapat kosong untuk barang bersatuan langsung jika kebijakan menyatakan kapasitas tidak berlaku. |
| `satuan_kapasitas` | Satuan ukuran isi kemasan, misalnya kg atau liter. Harus cocok dengan dimensi kapasitas barang. |

Desain berikutnya juga perlu menentukan apakah satuan kapasitas menggunakan daftar referensi terkontrol, bagaimana riwayat perubahan spesifikasi disimpan, dan apakah kapasitas harus disalin ke detail transaksi agar transaksi lama tetap merepresentasikan spesifikasi saat diposting.

## 7. Keputusan yang masih menunggu konfirmasi

1. Apakah kapasitas kemasan wajib diisi untuk semua barang berbasis kemasan, atau hanya bila spesifikasi diketahui dan digunakan untuk perhitungan?
2. Apakah barang dengan kemasan berbeda tetapi isi sama perlu menjadi varian barang tersendiri (misalnya minyak goreng botol 1 liter dan 2 liter)?
3. Bagaimana penanganan kemasan yang sudah dibuka: tetap dihitung sebagai satu kemasan, langsung dikonversi ke satuan isi, atau dicatat melalui saldo parsial khusus?
4. Apakah konversi otomatis dari jumlah kemasan ke satuan isi diperlukan pada tahap selanjutnya, dan apakah hasil konversi hanya untuk tampilan atau ikut menjadi dasar transaksi/saldo?
5. Apa sumber kebenaran spesifikasi kapasitas serta bagaimana perubahan kapasitas atau pemasok dicatat agar histori transaksi tidak berubah?
6. Bagaimana aturan pembulatan dan skala `DECIMAL` kapasitas; apakah sama dengan kuantitas kg/liter atau ditentukan per satuan?
7. Bagaimana memigrasikan barang yang sekarang dicatat langsung dalam kg/liter tetapi secara fisik diterima dalam kemasan, tanpa mengubah saldo historis secara keliru?
8. Bagaimana satuan kategori dan barang yang tidak selaras (misalnya Garam Dapur bersatuan kg dalam kategori berlabel basis Pcs) ditangani dalam desain katalog?

## 8. Batas tahap ini

Rancangan ini bersifat dokumentasi. Tidak ada perubahan pada database aktif, data barang, migration, trigger, model, atau kode aplikasi. Tidak ada kapasitas yang diasumsikan berlaku untuk seluruh barang. Setiap angka kapasitas contoh harus diverifikasi terhadap spesifikasi barang sebenarnya sebelum dipakai dalam data atau perhitungan.
