USE db_inventori_kolaborasi;

-- === 1. DATA KATEGORI (PRIMER & SEKUNDER + BASIS KG/LITER/PACK) ===
INSERT INTO kategori (nama_kategori, jenis_bahan, satuan_basis) VALUES 
('Biji Kopi (Kg)', 'PRIMER', 'Kilogram (Kg)'),
('Susu & Olahan Dairy (Liter)', 'PRIMER', 'Liter (L)'),
('Buah Segar untuk Jus (Kg)', 'PRIMER', 'Kilogram (Kg)'),
('Bubuk Minuman Non-Kopi (Kg)', 'SEKUNDER', 'Kilogram (Kg)'),
('Sirup, Gula & Pemanis (Liter)', 'SEKUNDER', 'Liter (L)'),
('Es & Kemasan Minuman (Kg/Pack)', 'SEKUNDER', 'Kg / Pack');

-- === 2. DATA PENGGUNA (4 ANGGOTA TIM) ===
INSERT INTO pengguna (nama_lengkap, username, role) VALUES 
('Rivaldi', 'rivaldi_admin', 'ADMIN'),
('Hermawan', 'hermawan_barista', 'PETUGAS'),
('Dzaki', 'dzaki_qa', 'PETUGAS'),
('Lulu', 'lulu_manajer', 'MANAJER');

-- === 3. DATA 20 BAHAN BAKU KAFE (COFFEE, NON-COFFEE, JUS) ===
-- Catatan: stok_tersedia awal disamakan dengan stok_awal sebelum transaksi berjalan
INSERT INTO barang (kode_barang, nama_barang, satuan, id_kategori, harga, stok_awal, stok_ditambahkan, stok_tersedia, stok_minimum) VALUES 
-- Kategori 1: Biji Kopi (PRIMER)
('KOPI-01', 'Biji Kopi Arabica Gayo', 'kg', 1, 185000.00, 15, 0, 15, 4),
('KOPI-02', 'Biji Kopi Robusta Lampung', 'kg', 1, 115000.00, 12, 0, 12, 3),
('KOPI-03', 'Biji Kopi House Blend Espresso', 'kg', 1, 150000.00, 20, 0, 20, 5),

-- Kategori 2: Susu & Dairy (PRIMER)
('SUSU-01', 'Susu UHT Full Cream', 'liter', 2, 19500.00, 36, 0, 36, 10),
('SUSU-02', 'Susu Oat Milk Barista', 'liter', 2, 42000.00, 12, 0, 12, 4),
('SUSU-03', 'Susu Evaporasi & Krimer Cair', 'liter', 2, 24000.00, 15, 0, 15, 5),

-- Kategori 3: Buah Segar Jus (PRIMER)
('BUAH-01', 'Buah Alpukat Mentega', 'kg', 3, 32000.00, 10, 0, 10, 3),
('BUAH-02', 'Buah Mangga Harum Manis', 'kg', 3, 28000.00, 12, 0, 12, 3),
('BUAH-03', 'Buah Stroberi Segar', 'kg', 3, 45000.00, 6, 0, 6, 2),
('BUAH-04', 'Buah Jeruk Peras Manis', 'kg', 3, 25000.00, 15, 0, 15, 4),

-- Kategori 4: Bubuk Non-Kopi (SEKUNDER)
('BUBUK-01', 'Bubuk Matcha Jepang Pure', 'kg', 4, 165000.00, 5, 0, 5, 2),
('BUBUK-02', 'Bubuk Cokelat Dark Belgian', 'kg', 4, 98000.00, 8, 0, 8, 2),
('BUBUK-03', 'Bubuk Red Velvet Premium', 'kg', 4, 90000.00, 6, 0, 6, 2),
('BUBUK-04', 'Bubuk Taro Latte', 'kg', 4, 88000.00, 5, 0, 5, 2),

-- Kategori 5: Sirup & Gula (SEKUNDER)
('GULA-01', 'Gula Aren Cair Organik', 'liter', 5, 35000.00, 15, 0, 15, 4),
('GULA-02', 'Simple Syrup (Gula Cair)', 'liter', 5, 22000.00, 18, 0, 18, 5),
('SIRUP-01', 'Sirup Vanilla & Caramel', 'liter', 5, 85000.00, 6, 0, 6, 2),

-- Kategori 6: Es & Kemasan (SEKUNDER)
('ES-01', 'Es Batu Kristal Tube', 'kg', 6, 12000.00, 40, 0, 40, 15),
('CUP-01', 'Cup Plastik 16oz + Tutup (Isi 50)', 'pack', 6, 24000.00, 8, 0, 8, 6),
('SEDOT-01', 'Sedotan Steril & Cup Sealer', 'pack', 6, 18000.00, 10, 0, 10, 4);

-- === 4. DATA TRANSAKSI HARIAN (COFFEE, NON-COFFEE, JUS) ===
INSERT INTO transaksi (nomor_transaksi, tanggal, jenis, id_user, keterangan) VALUES 
('TRX-KAFE-001', '2026-12-03 08:30:00', 'MASUK', 2, 'Restock bahan dari supplier pagi (Susu, Alpukat, Gula Aren, Cup)'),
('TRX-KAFE-002', '2026-12-03 17:30:00', 'KELUAR', 3, 'Pemakaian operasional menu Coffee, Non-Coffee, dan Jus');

INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah) VALUES 
-- Rincian Transaksi MASUK (id_transaksi = 1) -> otomatis menambah stok_ditambahkan & stok_tersedia
(1, 4, 12),  -- Susu UHT masuk +12 liter (36 -> 48)
(1, 7, 5),   -- Buah Alpukat masuk +5 kg (10 -> 15)
(1, 15, 6),  -- Gula Aren Cair masuk +6 liter (15 -> 21)
(1, 19, 10), -- Cup Plastik 16oz masuk +10 pack (8 -> 18)

-- Rincian Transaksi KELUAR (id_transaksi = 2) -> otomatis mengurangi stok_tersedia
(2, 3, 3),   -- Biji Kopi House Blend terpakai 3 kg (sisa 17 kg)
(2, 4, 10),  -- Susu UHT terpakai 10 liter (sisa 38 liter)
(2, 7, 4),   -- Buah Alpukat terpakai 4 kg (sisa 11 kg)
(2, 8, 3),   -- Buah Mangga terpakai 3 kg (sisa 9 kg)
(2, 11, 3),  -- Bubuk Matcha terpakai 3 kg (sisa 2 kg -> status PERLU RESTOCK)
(2, 12, 2),  -- Bubuk Cokelat terpakai 2 kg (sisa 6 kg)
(2, 16, 4),  -- Simple Syrup terpakai 4 liter (sisa 14 liter)
(2, 18, 26), -- Es Batu Kristal terpakai 26 kg (sisa 14 kg -> status PERLU RESTOCK)
(2, 19, 5);  -- Cup Plastik 16oz terpakai 5 pack (sisa 13 pack)