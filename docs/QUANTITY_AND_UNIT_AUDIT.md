# Audit Kuantitas dan Satuan Barang

**Ruang lingkup:** audit baca-saja terhadap data aktual `db_inventori_kolaborasi` melalui koneksi Laravel ke MariaDB. Data barang, stok, detail transaksi, satuan, harga, dan agregat diperoleh dengan query `SELECT`. Tidak ada data, skema, migration, seeder, atau trigger yang diubah.

## Ringkasan hasil

- Data yang dibaca mencakup **79 barang**, **27 detail transaksi**, dan dua header transaksi: satu `MASUK` dan satu `KELUAR`.
- Ada **10 nilai satuan** pada `barang.satuan`: `botol` (1), `box` (1), `kaleng` (1), `kg` (24), `liter` (18), `pack` (12), `pcs` (10), `roll` (5), `tabung` (2), dan `unit` (5). Satuan `gram` tidak ditemukan.
- Kolom `stok_awal`, `stok_ditambahkan`, `stok_tersedia`, `stok_minimum`, dan `detail_transaksi.jumlah` aktual bertipe `INT(11)`. Karena itu data yang tersimpan sekarang tidak dapat menunjukkan pecahan.
- Tidak ada nilai negatif pada kolom stok, jumlah detail, atau harga yang diperiksa. Tidak ada nilai nol pada `stok_awal`, `stok_tersedia`, `stok_minimum`, `detail_transaksi.jumlah`, atau harga. `stok_ditambahkan` bernilai nol untuk 69 barang; nol di sini berarti belum ada jumlah masuk tercatat pada agregat tersebut.
- Pemeriksaan saldo terhadap transaksi yang ada tidak menemukan selisih: untuk seluruh barang, `stok_ditambahkan` sama dengan total detail `MASUK`, dan `stok_tersedia` sama dengan `stok_awal + MASUK - KELUAR`. Perhitungan ini sesuai data saat ini yang hanya memiliki jenis transaksi masuk/keluar dan tidak memiliki transaksi penyesuaian.
- Sebanyak 24 barang memakai kg dan 18 memakai liter; bahan seperti biji kopi, buah, bubuk, bahan masak, susu, air, saus, serta cairan operasional **berpotensi** memerlukan pecahan secara operasional. Namun semua nilai yang tercatat saat ini bilangan bulat, sehingga kebutuhan pecahan harus dikonfirmasi dengan proses penimbangan/pengukuran nyata. Barang `pack`, `pcs`, `unit`, `roll`, `box`, `kaleng`, `botol`, dan `tabung` tampak berupa satuan diskret, tetapi aturan satuan bisnisnya tetap perlu dikonfirmasi.
- Satu potensi ketidakselarasan kategori ditemukan: kategori 14 berlabel basis `Pcs`, tetapi memuat Garam Dapur dengan satuan barang `kg` selain barang `pcs`. Perlu konfirmasi apakah label kategori hanya nama kelompok atau basis satuan yang harus konsisten.
- Tiga barang berada pada atau di bawah ambang minimum: Bubuk Matcha (2/2 kg), Es Batu (14/15 kg), dan Tutup Cup 16oz (3/5 pack). Ini kondisi restock, bukan kesalahan tipe data.

> **Catatan:** Rentang global lintas satuan hanya deskripsi numerik. Membandingkan 10 liter dengan 10 pack, misalnya, tidak bermakna sebagai besaran fisik yang sama. Gunakan rentang per satuan dan aturan operasional saat menentukan presisi; audit ini tidak menetapkan presisi `DECIMAL` final.

## Rentang kuantitas per satuan

Rentang stok menunjukkan minimum–maksimum antar barang dalam setiap satuan. Rentang detail menunjukkan nilai `jumlah` transaksi yang benar-benar ada untuk barang dengan satuan tersebut.

| Satuan | Barang | `stok_awal` | `stok_ditambahkan` | `stok_tersedia` | `stok_minimum` | Detail (jumlah baris; min–maks) |
|---|---:|---:|---:|---:|---:|---:|
| botol | 1 | 3–3 | 0–0 | 3–3 | 1–1 | — |
| box | 1 | 3–3 | 0–0 | 3–3 | 1–1 | — |
| kaleng | 1 | 5–5 | 0–0 | 5–5 | 2–2 | — |
| kg | 24 | 2–40 | 0–5 | 2–17 | 1–15 | 11; 2–26 |
| liter | 18 | 2–190 | 0–57 | 2–171 | 1–57 | 8; 1–76 |
| pack | 12 | 5–12 | 0–10 | 3–16 | 2–5 | 6; 3–10 |
| pcs | 10 | 2–40 | 0–0 | 2–40 | 1–15 | — |
| roll | 5 | 3–10 | 0–0 | 3–10 | 1–3 | — |
| tabung | 2 | 4–5 | 0–2 | 4–5 | 1–2 | 2; 2–2 |
| unit | 5 | 2–28 | 0–0 | 2–28 | 1–10 | — |

Rentang numerik agregat seluruh tabel: `stok_awal` 2–190; `stok_ditambahkan` 0–57; `stok_tersedia` 2–171; `stok_minimum` 1–57; detail `jumlah` 1–76; harga 1.200,00–8.500.000,00. Rentang harga adalah nilai kolom `DECIMAL(12,2)`, terpisah dari kuantitas stok.

## Daftar kategori

ID kategori pada daftar barang di bawah merujuk ke:

| ID | Kategori |
|---:|---|
| 1 | Biji Kopi (Kg) |
| 2 | Susu Cair (Liter) |
| 3 | Air Mineral (Liter) |
| 4 | Buah Segar Jus (Kg) |
| 5 | Makanan Ringan Beku (Kg) |
| 6 | Bubuk Minuman Non-Kopi (Kg) |
| 7 | Sirup, Gula dan Saus (Liter) |
| 8 | Topping dan Bahan Pelengkap (Kg) |
| 9 | Es Batu (Kg) |
| 10 | Kemasan Takeaway (Pack) |
| 11 | Bahan Bakar Dapur (Tabung) |
| 12 | Peralatan dan Furnitur Kafe (Unit) |
| 13 | Bahan Pendukung Masakan (Kg) |
| 14 | Bumbu dan Pelengkap Makanan (Pcs) |
| 15 | Bahan Pelengkap Minuman (Beragam Satuan) |
| 16 | Bahan Bakar Operasional (Tabung) |
| 17 | Perlengkapan Kebersihan (Beragam Satuan) |
| 18 | Bahan Pemanis (Kg) |

## Daftar seluruh barang dan saldo

`harga` ditampilkan sesuai angka database; kolom saldo mengikuti tipe dan nilai aktual saat audit. `Kat.` merujuk ke daftar kategori di atas.

| Kode | Nama barang | Satuan | Kat. | Harga | Awal | Ditambahkan | Tersedia | Minimum |
|---|---|---|---:|---:|---:|---:|---:|---:|
| KOPI-01 | Biji Kopi Arabica Gayo | kg | 1 | 185000.00 | 15 | 0 | 15 | 4 |
| KOPI-02 | Biji Kopi Robusta Lampung | kg | 1 | 115000.00 | 12 | 0 | 12 | 3 |
| KOPI-03 | Biji Kopi House Blend Espresso | kg | 1 | 150000.00 | 20 | 0 | 17 | 5 |
| SUSU-01 | Susu UHT Full Cream | liter | 2 | 19500.00 | 36 | 12 | 38 | 10 |
| SUSU-02 | Susu Oat Milk Barista | liter | 2 | 42000.00 | 12 | 0 | 12 | 4 |
| SUSU-03 | Susu Evaporasi | liter | 2 | 24000.00 | 15 | 0 | 15 | 5 |
| SUSU-04 | Krimer Cair | liter | 2 | 26000.00 | 12 | 0 | 12 | 4 |
| AIR-01 | Air Mineral Galon | liter | 3 | 1200.00 | 190 | 57 | 171 | 57 |
| BUAH-01 | Buah Alpukat Mentega | kg | 4 | 32000.00 | 10 | 5 | 11 | 3 |
| BUAH-02 | Buah Mangga Harum Manis | kg | 4 | 28000.00 | 12 | 0 | 12 | 3 |
| BUAH-03 | Buah Stroberi Segar | kg | 4 | 45000.00 | 6 | 0 | 6 | 2 |
| BUAH-04 | Buah Jeruk Peras Manis | kg | 4 | 25000.00 | 15 | 0 | 15 | 4 |
| SNACK-01 | Kentang Goreng Beku | kg | 5 | 38000.00 | 15 | 5 | 14 | 5 |
| SNACK-02 | Sosis Sapi Beku | kg | 5 | 65000.00 | 10 | 4 | 10 | 3 |
| SNACK-03 | Nugget Ayam Beku | kg | 5 | 52000.00 | 10 | 0 | 10 | 3 |
| BUBUK-01 | Bubuk Matcha Jepang Pure | kg | 6 | 165000.00 | 5 | 0 | 2 | 2 |
| BUBUK-02 | Bubuk Cokelat Dark Belgian | kg | 6 | 98000.00 | 8 | 0 | 8 | 2 |
| BUBUK-03 | Bubuk Red Velvet Premium | kg | 6 | 90000.00 | 6 | 0 | 6 | 2 |
| BUBUK-04 | Bubuk Taro Latte | kg | 6 | 88000.00 | 5 | 0 | 5 | 2 |
| GULA-01 | Gula Aren Cair Organik | liter | 7 | 35000.00 | 15 | 6 | 21 | 4 |
| GULA-02 | Simple Syrup | liter | 7 | 22000.00 | 18 | 0 | 18 | 5 |
| SIRUP-01 | Sirup Vanilla | liter | 7 | 85000.00 | 6 | 0 | 6 | 2 |
| SIRUP-02 | Sirup Caramel | liter | 7 | 85000.00 | 6 | 0 | 6 | 2 |
| MASAK-01 | Minyak Goreng | liter | 7 | 18000.00 | 20 | 0 | 15 | 6 |
| SAUS-01 | Saus Sambal | liter | 7 | 28000.00 | 8 | 0 | 8 | 2 |
| SAUS-02 | Saus Tomat | liter | 7 | 25000.00 | 8 | 0 | 6 | 2 |
| SAUS-03 | Mayones | liter | 7 | 32000.00 | 6 | 0 | 6 | 2 |
| SAUS-04 | Kecap Manis | liter | 7 | 30000.00 | 6 | 0 | 5 | 2 |
| TOPPING-01 | Keju Cheddar | kg | 8 | 110000.00 | 5 | 2 | 5 | 2 |
| ES-01 | Es Batu Kristal Tube | kg | 9 | 12000.00 | 40 | 0 | 14 | 15 |
| KEMAS-01 | Cup Plastik 16oz | pack | 10 | 20000.00 | 8 | 10 | 13 | 5 |
| KEMAS-02 | Tutup Cup 16oz | pack | 10 | 10000.00 | 8 | 0 | 3 | 5 |
| KEMAS-03 | Sedotan Steril | pack | 10 | 12000.00 | 10 | 0 | 10 | 4 |
| KEMAS-04 | Roll Plastik Cup Sealer | roll | 10 | 65000.00 | 4 | 0 | 4 | 2 |
| KEMAS-05 | Kantong Plastik Takeaway | pack | 10 | 15000.00 | 12 | 8 | 16 | 4 |
| KEMAS-06 | Box Kertas Snack | pack | 10 | 25000.00 | 10 | 0 | 7 | 4 |
| GAS-01 | Tabung Gas LPG 12kg | tabung | 11 | 210000.00 | 5 | 2 | 5 | 2 |
| ALAT-01 | Gelas Kopi Kaca | pcs | 12 | 22000.00 | 30 | 0 | 30 | 10 |
| ALAT-02 | Sendok Stainless | pcs | 12 | 8000.00 | 40 | 0 | 40 | 15 |
| ALAT-03 | Garpu Stainless | pcs | 12 | 8000.00 | 40 | 0 | 40 | 15 |
| ALAT-04 | Piring Saji | pcs | 12 | 25000.00 | 30 | 0 | 30 | 10 |
| ALAT-05 | Mangkuk Saji | pcs | 12 | 24000.00 | 25 | 0 | 25 | 8 |
| ALAT-06 | Mesin Kopi Espresso | unit | 12 | 8500000.00 | 2 | 0 | 2 | 1 |
| ALAT-07 | Kompor Gas | unit | 12 | 850000.00 | 2 | 0 | 2 | 1 |
| ALAT-08 | Kulkas Freezer | unit | 12 | 4500000.00 | 2 | 0 | 2 | 1 |
| FURN-01 | Meja Kafe | unit | 12 | 750000.00 | 12 | 0 | 12 | 5 |
| FURN-02 | Kursi Kafe | unit | 12 | 350000.00 | 28 | 0 | 28 | 10 |
| BAHAN-01 | Tepung Terigu | kg | 13 | 14000.00 | 5 | 0 | 5 | 2 |
| BAHAN-02 | Tepung Maizena | kg | 13 | 18000.00 | 2 | 0 | 2 | 1 |
| BAHAN-03 | Tepung Panir | kg | 13 | 28000.00 | 3 | 0 | 3 | 1 |
| BAHAN-04 | Margarin | kg | 13 | 32000.00 | 2 | 0 | 2 | 1 |
| BUMBU-01 | Garam Dapur | kg | 14 | 12000.00 | 2 | 0 | 2 | 1 |
| BUMBU-02 | Lada Bubuk | pcs | 14 | 12000.00 | 2 | 0 | 2 | 1 |
| BUMBU-03 | Kaldu Bubuk | pcs | 14 | 10000.00 | 3 | 0 | 3 | 1 |
| PEMANIS-01 | Gula Pasir | kg | 18 | 18000.00 | 5 | 0 | 5 | 2 |
| PELENGKAP-01 | Susu Kental Manis | kaleng | 15 | 15000.00 | 5 | 0 | 5 | 2 |
| PELENGKAP-02 | Krimer Bubuk | kg | 15 | 85000.00 | 2 | 0 | 2 | 1 |
| PELENGKAP-03 | Whipped Cream | pcs | 15 | 45000.00 | 3 | 0 | 3 | 1 |
| PELENGKAP-04 | Cokelat Batang | kg | 15 | 95000.00 | 2 | 0 | 2 | 1 |
| OPS-01 | Gas LPG 3 Kg | tabung | 16 | 22000.00 | 4 | 0 | 4 | 1 |
| OPS-02 | Sabun Cuci Piring | liter | 17 | 18000.00 | 3 | 0 | 3 | 1 |
| OPS-03 | Cairan Pembersih Lantai | liter | 17 | 15000.00 | 2 | 0 | 2 | 1 |
| OPS-04 | Cairan Disinfektan | liter | 17 | 25000.00 | 2 | 0 | 2 | 1 |
| OPS-05 | Hand Soap | liter | 17 | 20000.00 | 2 | 0 | 2 | 1 |
| OPS-06 | Hand Sanitizer | botol | 17 | 18000.00 | 3 | 0 | 3 | 1 |
| OPS-07 | Sarung Tangan Plastik | box | 17 | 25000.00 | 3 | 0 | 3 | 1 |
| OPS-08 | Spons Cuci Piring | pcs | 17 | 3000.00 | 10 | 0 | 10 | 3 |
| OPS-09 | Plastik Sampah | roll | 17 | 12000.00 | 5 | 0 | 5 | 2 |
| OPS-10 | Tisu Dapur | roll | 17 | 12000.00 | 10 | 0 | 10 | 3 |
| OPS-11 | Lap Dapur | pcs | 17 | 8000.00 | 5 | 0 | 5 | 2 |
| OPS-12 | Aluminium Foil | roll | 17 | 25000.00 | 3 | 0 | 3 | 1 |
| OPS-13 | Plastic Wrap | roll | 17 | 20000.00 | 3 | 0 | 3 | 1 |
| KEMAS-07 | Cup Plastik 12oz | pack | 10 | 18000.00 | 8 | 0 | 8 | 3 |
| KEMAS-08 | Gelas Kertas | pack | 10 | 25000.00 | 5 | 0 | 5 | 2 |
| KEMAS-09 | Kertas Food Wrapper | pack | 10 | 20000.00 | 5 | 0 | 5 | 2 |
| KEMAS-10 | Tisu Makan | pack | 10 | 12000.00 | 10 | 0 | 10 | 3 |
| KEMAS-11 | Sendok Plastik | pack | 10 | 12000.00 | 10 | 0 | 10 | 3 |
| KEMAS-12 | Garpu Plastik | pack | 10 | 12000.00 | 10 | 0 | 10 | 3 |
| KEMAS-13 | Kotak Makanan | pack | 10 | 25000.00 | 5 | 0 | 5 | 2 |

## Detail transaksi yang tercatat

Tabel berikut berisi nilai aktual seluruh `detail_transaksi`; nama barang, satuan, dan kategori dapat dicocokkan melalui kode pada daftar barang.

| ID detail | Nomor transaksi | Jenis | Kode barang | Jumlah | Satuan |
|---:|---|---|---|---:|---|
| 1 | TRX-KAFE-001 | MASUK | SUSU-01 | 12 | liter |
| 2 | TRX-KAFE-001 | MASUK | AIR-01 | 57 | liter |
| 3 | TRX-KAFE-001 | MASUK | BUAH-01 | 5 | kg |
| 4 | TRX-KAFE-001 | MASUK | SNACK-01 | 5 | kg |
| 5 | TRX-KAFE-001 | MASUK | SNACK-02 | 4 | kg |
| 6 | TRX-KAFE-001 | MASUK | GULA-01 | 6 | liter |
| 7 | TRX-KAFE-001 | MASUK | TOPPING-01 | 2 | kg |
| 8 | TRX-KAFE-001 | MASUK | KEMAS-01 | 10 | pack |
| 9 | TRX-KAFE-001 | MASUK | KEMAS-05 | 8 | pack |
| 10 | TRX-KAFE-001 | MASUK | GAS-01 | 2 | tabung |
| 11 | TRX-KAFE-002 | KELUAR | KOPI-03 | 3 | kg |
| 12 | TRX-KAFE-002 | KELUAR | SUSU-01 | 10 | liter |
| 13 | TRX-KAFE-002 | KELUAR | AIR-01 | 76 | liter |
| 14 | TRX-KAFE-002 | KELUAR | BUAH-01 | 4 | kg |
| 15 | TRX-KAFE-002 | KELUAR | SNACK-01 | 6 | kg |
| 16 | TRX-KAFE-002 | KELUAR | SNACK-02 | 4 | kg |
| 17 | TRX-KAFE-002 | KELUAR | BUBUK-01 | 3 | kg |
| 18 | TRX-KAFE-002 | KELUAR | MASAK-01 | 5 | liter |
| 19 | TRX-KAFE-002 | KELUAR | SAUS-02 | 2 | liter |
| 20 | TRX-KAFE-002 | KELUAR | SAUS-04 | 1 | liter |
| 21 | TRX-KAFE-002 | KELUAR | TOPPING-01 | 2 | kg |
| 22 | TRX-KAFE-002 | KELUAR | ES-01 | 26 | kg |
| 23 | TRX-KAFE-002 | KELUAR | KEMAS-01 | 5 | pack |
| 24 | TRX-KAFE-002 | KELUAR | KEMAS-02 | 5 | pack |
| 25 | TRX-KAFE-002 | KELUAR | KEMAS-05 | 4 | pack |
| 26 | TRX-KAFE-002 | KELUAR | KEMAS-06 | 3 | pack |
| 27 | TRX-KAFE-002 | KELUAR | GAS-01 | 2 | tabung |

## Pemeriksaan nilai dan konsistensi

| Kolom | Rentang aktual | Nol | Negatif |
|---|---:|---:|---:|
| `barang.stok_awal` | 2–190 | 0 | 0 |
| `barang.stok_ditambahkan` | 0–57 | 69 | 0 |
| `barang.stok_tersedia` | 2–171 | 0 | 0 |
| `barang.stok_minimum` | 1–57 | 0 | 0 |
| `detail_transaksi.jumlah` | 1–76 | 0 | 0 |
| `barang.harga` | 1200.00–8500000.00 | 0 | 0 |

Perbandingan untuk setiap barang tidak menemukan ketidaksesuaian pada data transaksi yang ada: `stok_ditambahkan = total detail MASUK`, dan `stok_tersedia = stok_awal + total MASUK - total KELUAR`. Persamaan tersebut hanya diuji untuk keadaan aktual saat audit; bila semantik penyesuaian, retur, atau saldo baseline berubah, rumus rekonsiliasinya perlu disesuaikan.

Tiga barang dengan `stok_tersedia <= stok_minimum` adalah `BUBUK-01` (2 kg dari minimum 2), `ES-01` (14 kg dari minimum 15), dan `KEMAS-02` (3 pack dari minimum 5). Tidak ada nilai negatif atau jumlah transaksi nol pada data yang diperiksa.

## Implikasi untuk keputusan DECIMAL dan satuan

- Data historis tidak memperlihatkan nilai pecahan karena seluruh kolom kuantitas masih `INT`. Data ini tidak cukup untuk memilih skala desimal.
- Sebanyak 42 barang menggunakan kg atau liter; bahan baku dan cairan tersebut patut ditinjau apakah operasionalnya menimbang/mengukur dalam pecahan. Rincian proses pemakaian belum tersedia, jadi kebutuhan pecahan adalah hipotesis untuk dikonfirmasi.
- Satuan lain berjumlah 37 barang dan beragam sifatnya. `pack`, `pcs`, `unit`, `roll`, `box`, `kaleng`, `botol`, serta `tabung` umumnya dihitung utuh, tetapi aturan bisnis perlu mengonfirmasi apakah ada barang yang dapat dibagi atau dicatat dalam ukuran dasar lain.
- `gram` tidak ada di data barang maupun detail. Jika operasional menyimpan gram untuk barang yang saat ini ber-satuan kg, perlu diputuskan apakah memakai satuan kanonis tunggal atau konversi satuan; jangan mencampur angka antar satuan.
- Nama kategori/basis tidak selalu menjadi dasar satuan item: kategori 14 berlabel `Pcs`, tetapi `BUMBU-01` Garam Dapur memakai `kg`; kategori dengan basis beragam memang memuat beberapa satuan.
- Presisi dan skala `DECIMAL` tetap **belum ditetapkan**. Tentukan setelah pemilik proses mengonfirmasi ketelitian per satuan, pemakaian terkecil, batas stok maksimum, pembulatan, dan aturan konversi. Audit ini tidak mengubah tipe kolom.
