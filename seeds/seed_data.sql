USE db_inventori_kolaborasi;

DELETE FROM detail_transaksi;
DELETE FROM transaksi;
DELETE FROM barang;
DELETE FROM pengguna;
DELETE FROM kategori;

ALTER TABLE detail_transaksi AUTO_INCREMENT = 1;
ALTER TABLE transaksi AUTO_INCREMENT = 1;
ALTER TABLE barang AUTO_INCREMENT = 1;
ALTER TABLE pengguna AUTO_INCREMENT = 1;
ALTER TABLE kategori AUTO_INCREMENT = 1;

INSERT INTO kategori (nama_kategori, jenis_bahan, satuan_basis) VALUES
('Biji Kopi (Kg)', 'PRIMER', 'Kilogram (Kg)'),
('Susu Cair (Liter)', 'PRIMER', 'Liter (L)'),
('Air Mineral (Liter)', 'PRIMER', 'Liter (L)'),
('Buah Segar Jus (Kg)', 'PRIMER', 'Kilogram (Kg)'),
('Makanan Ringan Beku (Kg)', 'PRIMER', 'Kilogram (Kg)'),
('Bubuk Minuman Non-Kopi (Kg)', 'SEKUNDER', 'Kilogram (Kg)'),
('Sirup, Gula dan Saus (Liter)', 'SEKUNDER', 'Liter (L)'),
('Topping dan Bahan Pelengkap (Kg)', 'SEKUNDER', 'Kilogram (Kg)'),
('Es Batu (Kg)', 'SEKUNDER', 'Kilogram (Kg)'),
('Kemasan Takeaway (Pack)', 'SEKUNDER', 'Pack / Roll'),
('Bahan Bakar Dapur (Tabung)', 'SEKUNDER', 'Tabung'),
('Peralatan dan Furnitur Kafe (Unit)', 'SEKUNDER', 'Unit / Pcs'),
('Bahan Pendukung Masakan (Kg)', 'PRIMER', 'Kilogram (Kg)'),
('Bumbu dan Pelengkap Makanan (Pcs)', 'PRIMER', 'Pcs'),
('Bahan Pelengkap Minuman (Beragam Satuan)', 'PRIMER', 'Kg / Liter / Pcs'),
('Bahan Bakar Operasional (Tabung)', 'SEKUNDER', 'Tabung'),
('Perlengkapan Kebersihan (Beragam Satuan)', 'SEKUNDER', 'Liter / Pcs / Roll'),
('Bahan Pemanis (Kg)', 'PRIMER', 'Kilogram (Kg)');

INSERT INTO pengguna (nama_lengkap, username, role) VALUES
('Rivaldi', 'rivaldi_admin', 'ADMIN'),
('Hermawan', 'hermawan_barista', 'PETUGAS'),
('Dzaki', 'dzaki_qa', 'PETUGAS'),
('Lulu', 'lulu_manajer', 'MANAJER');

INSERT INTO barang (kode_barang, nama_barang, satuan, id_kategori, harga, stok_awal, stok_ditambahkan, stok_tersedia, stok_minimum) VALUES
-- DATA INVENTORI AWAL (ID 1 - 47)
('KOPI-01', 'Biji Kopi Arabica Gayo', 'kg', 1, 185000.00, 15, 0, 15, 4),
('KOPI-02', 'Biji Kopi Robusta Lampung', 'kg', 1, 115000.00, 12, 0, 12, 3),
('KOPI-03', 'Biji Kopi House Blend Espresso', 'kg', 1, 150000.00, 20, 0, 20, 5),
('SUSU-01', 'Susu UHT Full Cream', 'liter', 2, 19500.00, 36, 0, 36, 10),
('SUSU-02', 'Susu Oat Milk Barista', 'liter', 2, 42000.00, 12, 0, 12, 4),
('SUSU-03', 'Susu Evaporasi', 'liter', 2, 24000.00, 15, 0, 15, 5),
('SUSU-04', 'Krimer Cair', 'liter', 2, 26000.00, 12, 0, 12, 4),
('AIR-01', 'Air Mineral Galon', 'liter', 3, 1200.00, 190, 0, 190, 57),
('BUAH-01', 'Buah Alpukat Mentega', 'kg', 4, 32000.00, 10, 0, 10, 3),
('BUAH-02', 'Buah Mangga Harum Manis', 'kg', 4, 28000.00, 12, 0, 12, 3),
('BUAH-03', 'Buah Stroberi Segar', 'kg', 4, 45000.00, 6, 0, 6, 2),
('BUAH-04', 'Buah Jeruk Peras Manis', 'kg', 4, 25000.00, 15, 0, 15, 4),
('SNACK-01', 'Kentang Goreng Beku', 'kg', 5, 38000.00, 15, 0, 15, 5),
('SNACK-02', 'Sosis Sapi Beku', 'kg', 5, 65000.00, 10, 0, 10, 3),
('SNACK-03', 'Nugget Ayam Beku', 'kg', 5, 52000.00, 10, 0, 10, 3),
('BUBUK-01', 'Bubuk Matcha Jepang Pure', 'kg', 6, 165000.00, 5, 0, 5, 2),
('BUBUK-02', 'Bubuk Cokelat Dark Belgian', 'kg', 6, 98000.00, 8, 0, 8, 2),
('BUBUK-03', 'Bubuk Red Velvet Premium', 'kg', 6, 90000.00, 6, 0, 6, 2),
('BUBUK-04', 'Bubuk Taro Latte', 'kg', 6, 88000.00, 5, 0, 5, 2),
('GULA-01', 'Gula Aren Cair Organik', 'liter', 7, 35000.00, 15, 0, 15, 4),
('GULA-02', 'Simple Syrup', 'liter', 7, 22000.00, 18, 0, 18, 5),
('SIRUP-01', 'Sirup Vanilla', 'liter', 7, 85000.00, 6, 0, 6, 2),
('SIRUP-02', 'Sirup Caramel', 'liter', 7, 85000.00, 6, 0, 6, 2),
('MASAK-01', 'Minyak Goreng', 'liter', 7, 18000.00, 20, 0, 20, 6),
('SAUS-01', 'Saus Sambal', 'liter', 7, 28000.00, 8, 0, 8, 2),
('SAUS-02', 'Saus Tomat', 'liter', 7, 25000.00, 8, 0, 8, 2),
('SAUS-03', 'Mayones', 'liter', 7, 32000.00, 6, 0, 6, 2),
('SAUS-04', 'Kecap Manis', 'liter', 7, 30000.00, 6, 0, 6, 2),
('TOPPING-01', 'Keju Cheddar', 'kg', 8, 110000.00, 5, 0, 5, 2),
('ES-01', 'Es Batu Kristal Tube', 'kg', 9, 12000.00, 40, 0, 40, 15),
('KEMAS-01', 'Cup Plastik 16oz', 'pack', 10, 20000.00, 8, 0, 8, 5),
('KEMAS-02', 'Tutup Cup 16oz', 'pack', 10, 10000.00, 8, 0, 8, 5),
('KEMAS-03', 'Sedotan Steril', 'pack', 10, 12000.00, 10, 0, 10, 4),
('KEMAS-04', 'Roll Plastik Cup Sealer', 'roll', 10, 65000.00, 4, 0, 4, 2),
('KEMAS-05', 'Kantong Plastik Takeaway', 'pack', 10, 15000.00, 12, 0, 12, 4),
('KEMAS-06', 'Box Kertas Snack', 'pack', 10, 25000.00, 10, 0, 10, 4),
('GAS-01', 'Tabung Gas LPG 12kg', 'tabung', 11, 210000.00, 5, 0, 5, 2),
('ALAT-01', 'Gelas Kopi Kaca', 'pcs', 12, 22000.00, 30, 0, 30, 10),
('ALAT-02', 'Sendok Stainless', 'pcs', 12, 8000.00, 40, 0, 40, 15),
('ALAT-03', 'Garpu Stainless', 'pcs', 12, 8000.00, 40, 0, 40, 15),
('ALAT-04', 'Piring Saji', 'pcs', 12, 25000.00, 30, 0, 30, 10),
('ALAT-05', 'Mangkuk Saji', 'pcs', 12, 24000.00, 25, 0, 25, 8),
('ALAT-06', 'Mesin Kopi Espresso', 'unit', 12, 8500000.00, 2, 0, 2, 1),
('ALAT-07', 'Kompor Gas', 'unit', 12, 850000.00, 2, 0, 2, 1),
('ALAT-08', 'Kulkas Freezer', 'unit', 12, 4500000.00, 2, 0, 2, 1),
('FURN-01', 'Meja Kafe', 'unit', 12, 750000.00, 12, 0, 12, 5),
('FURN-02', 'Kursi Kafe', 'unit', 12, 350000.00, 28, 0, 28, 10),

-- A. BAHAN PENDUKUNG MASAKAN (id_kategori = 13)
('BAHAN-01', 'Tepung Terigu', 'kg', 13, 14000.00, 5, 0, 5, 2),
('BAHAN-02', 'Tepung Maizena', 'kg', 13, 18000.00, 2, 0, 2, 1),
('BAHAN-03', 'Tepung Panir', 'kg', 13, 28000.00, 3, 0, 3, 1),
('BAHAN-04', 'Margarin', 'kg', 13, 32000.00, 2, 0, 2, 1),

-- B. BUMBU DAN PELENGKAP MAKANAN (id_kategori = 14)
('BUMBU-01', 'Garam Dapur', 'kg', 14, 12000.00, 2, 0, 2, 1),
('BUMBU-02', 'Lada Bubuk', 'pcs', 14, 12000.00, 2, 0, 2, 1),
('BUMBU-03', 'Kaldu Bubuk', 'pcs', 14, 10000.00, 3, 0, 3, 1),

-- C. BAHAN PEMANIS (id_kategori = 18)
('PEMANIS-01', 'Gula Pasir', 'kg', 18, 18000.00, 5, 0, 5, 2),

-- D. BAHAN PELENGKAP MINUMAN (id_kategori = 15)
('PELENGKAP-01', 'Susu Kental Manis', 'kaleng', 15, 15000.00, 5, 0, 5, 2),
('PELENGKAP-02', 'Krimer Bubuk', 'kg', 15, 85000.00, 2, 0, 2, 1),
('PELENGKAP-03', 'Whipped Cream', 'pcs', 15, 45000.00, 3, 0, 3, 1),
('PELENGKAP-04', 'Cokelat Batang', 'kg', 15, 95000.00, 2, 0, 2, 1),

-- E. BAHAN BAKAR OPERASIONAL (id_kategori = 16)
('OPS-01', 'Gas LPG 3 Kg', 'tabung', 16, 22000.00, 4, 0, 4, 1),

-- F. PERLENGKAPAN KEBERSIHAN (id_kategori = 17)
('OPS-02', 'Sabun Cuci Piring', 'liter', 17, 18000.00, 3, 0, 3, 1),
('OPS-03', 'Cairan Pembersih Lantai', 'liter', 17, 15000.00, 2, 0, 2, 1),
('OPS-04', 'Cairan Disinfektan', 'liter', 17, 25000.00, 2, 0, 2, 1),
('OPS-05', 'Hand Soap', 'liter', 17, 20000.00, 2, 0, 2, 1),
('OPS-06', 'Hand Sanitizer', 'botol', 17, 18000.00, 3, 0, 3, 1),
('OPS-07', 'Sarung Tangan Plastik', 'box', 17, 25000.00, 3, 0, 3, 1),
('OPS-08', 'Spons Cuci Piring', 'pcs', 17, 3000.00, 10, 0, 10, 3),
('OPS-09', 'Plastik Sampah', 'roll', 17, 12000.00, 5, 0, 5, 2),
('OPS-10', 'Tisu Dapur', 'roll', 17, 12000.00, 10, 0, 10, 3),
('OPS-11', 'Lap Dapur', 'pcs', 17, 8000.00, 5, 0, 5, 2),
('OPS-12', 'Aluminium Foil', 'roll', 17, 25000.00, 3, 0, 3, 1),
('OPS-13', 'Plastic Wrap', 'roll', 17, 20000.00, 3, 0, 3, 1),

-- G. KEMASAN MAKANAN DAN MINUMAN (id_kategori = 10)
('KEMAS-07', 'Cup Plastik 12oz', 'pack', 10, 18000.00, 8, 0, 8, 3),
('KEMAS-08', 'Gelas Kertas', 'pack', 10, 25000.00, 5, 0, 5, 2),
('KEMAS-09', 'Kertas Food Wrapper', 'pack', 10, 20000.00, 5, 0, 5, 2),
('KEMAS-10', 'Tisu Makan', 'pack', 10, 12000.00, 10, 0, 10, 3),
('KEMAS-11', 'Sendok Plastik', 'pack', 10, 12000.00, 10, 0, 10, 3),
('KEMAS-12', 'Garpu Plastik', 'pack', 10, 12000.00, 10, 0, 10, 3),
('KEMAS-13', 'Kotak Makanan', 'pack', 10, 25000.00, 5, 0, 5, 2);

INSERT INTO transaksi (nomor_transaksi, tanggal, jenis, id_user, keterangan) VALUES
('TRX-KAFE-001', '2026-12-03 08:30:00', 'MASUK', 2, 'Restock bahan minuman, air, snack, keju, gas, dan kemasan pagi'),
('TRX-KAFE-002', '2026-12-03 17:30:00', 'KELUAR', 3, 'Pemakaian operasional minuman, makanan ringan, gas, dan takeaway');

INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah) VALUES
(1, 4, 12),
(1, 8, 57),
(1, 9, 5),
(1, 13, 5),
(1, 14, 4),
(1, 20, 6),
(1, 29, 2),
(1, 31, 10),
(1, 35, 8),
(1, 37, 2),
(2, 3, 3),
(2, 4, 10),
(2, 8, 76),
(2, 9, 4),
(2, 13, 6),
(2, 14, 4),
(2, 16, 3),
(2, 24, 5),
(2, 26, 2),
(2, 28, 1),
(2, 29, 2),
(2, 30, 26),
(2, 31, 5),
(2, 32, 5),
(2, 35, 4),
(2, 36, 3),
(2, 37, 2);