-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 03 Des 2026 pada 15.30
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_inventori_kolaborasi`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` varchar(120) NOT NULL,
  `satuan` varchar(20) NOT NULL DEFAULT 'pcs',
  `id_kategori` int(11) NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok_awal` int(11) NOT NULL DEFAULT 0,
  `stok_ditambahkan` int(11) NOT NULL DEFAULT 0,
  `stok_tersedia` int(11) NOT NULL DEFAULT 0,
  `stok_minimum` int(11) NOT NULL DEFAULT 5
) ;

--
-- Dumping data untuk tabel `barang`
--

INSERT INTO `barang` (`id_barang`, `kode_barang`, `nama_barang`, `satuan`, `id_kategori`, `harga`, `stok_awal`, `stok_ditambahkan`, `stok_tersedia`, `stok_minimum`) VALUES
(1, 'KOPI-01', 'Biji Kopi Arabica Gayo', 'kg', 1, 185000.00, 15, 0, 15, 4),
(2, 'KOPI-02', 'Biji Kopi Robusta Lampung', 'kg', 1, 115000.00, 12, 0, 12, 3),
(3, 'KOPI-03', 'Biji Kopi House Blend Espresso', 'kg', 1, 150000.00, 20, 0, 17, 5),
(4, 'SUSU-01', 'Susu UHT Full Cream', 'liter', 2, 19500.00, 36, 12, 38, 10),
(5, 'SUSU-02', 'Susu Oat Milk Barista', 'liter', 2, 42000.00, 12, 0, 12, 4),
(6, 'SUSU-03', 'Susu Evaporasi', 'liter', 2, 24000.00, 15, 0, 15, 5),
(7, 'SUSU-04', 'Krimer Cair', 'liter', 2, 26000.00, 12, 0, 12, 4),
(8, 'AIR-01', 'Air Mineral Galon', 'liter', 3, 1200.00, 190, 57, 171, 57),
(9, 'BUAH-01', 'Buah Alpukat Mentega', 'kg', 4, 32000.00, 10, 5, 11, 3),
(10, 'BUAH-02', 'Buah Mangga Harum Manis', 'kg', 4, 28000.00, 12, 0, 12, 3),
(11, 'BUAH-03', 'Buah Stroberi Segar', 'kg', 4, 45000.00, 6, 0, 6, 2),
(12, 'BUAH-04', 'Buah Jeruk Peras Manis', 'kg', 4, 25000.00, 15, 0, 15, 4),
(13, 'SNACK-01', 'Kentang Goreng Beku', 'kg', 5, 38000.00, 15, 5, 14, 5),
(14, 'SNACK-02', 'Sosis Sapi Beku', 'kg', 5, 65000.00, 10, 4, 10, 3),
(15, 'SNACK-03', 'Nugget Ayam Beku', 'kg', 5, 52000.00, 10, 0, 10, 3),
(16, 'BUBUK-01', 'Bubuk Matcha Jepang Pure', 'kg', 6, 165000.00, 5, 0, 2, 2),
(17, 'BUBUK-02', 'Bubuk Cokelat Dark Belgian', 'kg', 6, 98000.00, 8, 0, 8, 2),
(18, 'BUBUK-03', 'Bubuk Red Velvet Premium', 'kg', 6, 90000.00, 6, 0, 6, 2),
(19, 'BUBUK-04', 'Bubuk Taro Latte', 'kg', 6, 88000.00, 5, 0, 5, 2),
(20, 'GULA-01', 'Gula Aren Cair Organik', 'liter', 7, 35000.00, 15, 6, 21, 4),
(21, 'GULA-02', 'Simple Syrup', 'liter', 7, 22000.00, 18, 0, 18, 5),
(22, 'SIRUP-01', 'Sirup Vanilla', 'liter', 7, 85000.00, 6, 0, 6, 2),
(23, 'SIRUP-02', 'Sirup Caramel', 'liter', 7, 85000.00, 6, 0, 6, 2),
(24, 'MASAK-01', 'Minyak Goreng', 'liter', 7, 18000.00, 20, 0, 15, 6),
(25, 'SAUS-01', 'Saus Sambal', 'liter', 7, 28000.00, 8, 0, 8, 2),
(26, 'SAUS-02', 'Saus Tomat', 'liter', 7, 25000.00, 8, 0, 6, 2),
(27, 'SAUS-03', 'Mayones', 'liter', 7, 32000.00, 6, 0, 6, 2),
(28, 'SAUS-04', 'Kecap Manis', 'liter', 7, 30000.00, 6, 0, 5, 2),
(29, 'TOPPING-01', 'Keju Cheddar', 'kg', 8, 110000.00, 5, 2, 5, 2),
(30, 'ES-01', 'Es Batu Kristal Tube', 'kg', 9, 12000.00, 40, 0, 14, 15),
(31, 'KEMAS-01', 'Cup Plastik 16oz', 'pack', 10, 20000.00, 8, 10, 13, 5),
(32, 'KEMAS-02', 'Tutup Cup 16oz', 'pack', 10, 10000.00, 8, 0, 3, 5),
(33, 'KEMAS-03', 'Sedotan Steril', 'pack', 10, 12000.00, 10, 0, 10, 4),
(34, 'KEMAS-04', 'Roll Plastik Cup Sealer', 'roll', 10, 65000.00, 4, 0, 4, 2),
(35, 'KEMAS-05', 'Kantong Plastik Takeaway', 'pack', 10, 15000.00, 12, 8, 16, 4),
(36, 'KEMAS-06', 'Box Kertas Snack', 'pack', 10, 25000.00, 10, 0, 7, 4),
(37, 'GAS-01', 'Tabung Gas LPG 12kg', 'tabung', 11, 210000.00, 5, 2, 5, 2),
(38, 'ALAT-01', 'Gelas Kopi Kaca', 'pcs', 12, 22000.00, 30, 0, 30, 10),
(39, 'ALAT-02', 'Sendok Stainless', 'pcs', 12, 8000.00, 40, 0, 40, 15),
(40, 'ALAT-03', 'Garpu Stainless', 'pcs', 12, 8000.00, 40, 0, 40, 15),
(41, 'ALAT-04', 'Piring Saji', 'pcs', 12, 25000.00, 30, 0, 30, 10),
(42, 'ALAT-05', 'Mangkuk Saji', 'pcs', 12, 24000.00, 25, 0, 25, 8),
(43, 'ALAT-06', 'Mesin Kopi Espresso', 'unit', 12, 8500000.00, 2, 0, 2, 1),
(44, 'ALAT-07', 'Kompor Gas', 'unit', 12, 850000.00, 2, 0, 2, 1),
(45, 'ALAT-08', 'Kulkas Freezer', 'unit', 12, 4500000.00, 2, 0, 2, 1),
(46, 'FURN-01', 'Meja Kafe', 'unit', 12, 750000.00, 12, 0, 12, 5),
(47, 'FURN-02', 'Kursi Kafe', 'unit', 12, 350000.00, 28, 0, 28, 10),
(48, 'BAHAN-01', 'Tepung Terigu', 'kg', 13, 14000.00, 5, 0, 5, 2),
(49, 'BAHAN-02', 'Tepung Maizena', 'kg', 13, 18000.00, 2, 0, 2, 1),
(50, 'BAHAN-03', 'Tepung Panir', 'kg', 13, 28000.00, 3, 0, 3, 1),
(51, 'BAHAN-04', 'Margarin', 'kg', 13, 32000.00, 2, 0, 2, 1),
(52, 'BUMBU-01', 'Garam Dapur', 'kg', 14, 12000.00, 2, 0, 2, 1),
(53, 'BUMBU-02', 'Lada Bubuk', 'pcs', 14, 12000.00, 2, 0, 2, 1),
(54, 'BUMBU-03', 'Kaldu Bubuk', 'pcs', 14, 10000.00, 3, 0, 3, 1),
(55, 'PEMANIS-01', 'Gula Pasir', 'kg', 18, 18000.00, 5, 0, 5, 2),
(56, 'PELENGKAP-01', 'Susu Kental Manis', 'kaleng', 15, 15000.00, 5, 0, 5, 2),
(57, 'PELENGKAP-02', 'Krimer Bubuk', 'kg', 15, 85000.00, 2, 0, 2, 1),
(58, 'PELENGKAP-03', 'Whipped Cream', 'pcs', 15, 45000.00, 3, 0, 3, 1),
(59, 'PELENGKAP-04', 'Cokelat Batang', 'kg', 15, 95000.00, 2, 0, 2, 1),
(60, 'OPS-01', 'Gas LPG 3 Kg', 'tabung', 16, 22000.00, 4, 0, 4, 1),
(61, 'OPS-02', 'Sabun Cuci Piring', 'liter', 17, 18000.00, 3, 0, 3, 1),
(62, 'OPS-03', 'Cairan Pembersih Lantai', 'liter', 17, 15000.00, 2, 0, 2, 1),
(63, 'OPS-04', 'Cairan Disinfektan', 'liter', 17, 25000.00, 2, 0, 2, 1),
(64, 'OPS-05', 'Hand Soap', 'liter', 17, 20000.00, 2, 0, 2, 1),
(65, 'OPS-06', 'Hand Sanitizer', 'botol', 17, 18000.00, 3, 0, 3, 1),
(66, 'OPS-07', 'Sarung Tangan Plastik', 'box', 17, 25000.00, 3, 0, 3, 1),
(67, 'OPS-08', 'Spons Cuci Piring', 'pcs', 17, 3000.00, 10, 0, 10, 3),
(68, 'OPS-09', 'Plastik Sampah', 'roll', 17, 12000.00, 5, 0, 5, 2),
(69, 'OPS-10', 'Tisu Dapur', 'roll', 17, 12000.00, 10, 0, 10, 3),
(70, 'OPS-11', 'Lap Dapur', 'pcs', 17, 8000.00, 5, 0, 5, 2),
(71, 'OPS-12', 'Aluminium Foil', 'roll', 17, 25000.00, 3, 0, 3, 1),
(72, 'OPS-13', 'Plastic Wrap', 'roll', 17, 20000.00, 3, 0, 3, 1),
(73, 'KEMAS-07', 'Cup Plastik 12oz', 'pack', 10, 18000.00, 8, 0, 8, 3),
(74, 'KEMAS-08', 'Gelas Kertas', 'pack', 10, 25000.00, 5, 0, 5, 2),
(75, 'KEMAS-09', 'Kertas Food Wrapper', 'pack', 10, 20000.00, 5, 0, 5, 2),
(76, 'KEMAS-10', 'Tisu Makan', 'pack', 10, 12000.00, 10, 0, 10, 3),
(77, 'KEMAS-11', 'Sendok Plastik', 'pack', 10, 12000.00, 10, 0, 10, 3),
(78, 'KEMAS-12', 'Garpu Plastik', 'pack', 10, 12000.00, 10, 0, 10, 3),
(79, 'KEMAS-13', 'Kotak Makanan', 'pack', 10, 25000.00, 5, 0, 5, 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_detail` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL
) ;

--
-- Dumping data untuk tabel `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_barang`, `jumlah`) VALUES
(1, 1, 4, 12),
(2, 1, 8, 57),
(3, 1, 9, 5),
(4, 1, 13, 5),
(5, 1, 14, 4),
(6, 1, 20, 6),
(7, 1, 29, 2),
(8, 1, 31, 10),
(9, 1, 35, 8),
(10, 1, 37, 2),
(11, 2, 3, 3),
(12, 2, 4, 10),
(13, 2, 8, 76),
(14, 2, 9, 4),
(15, 2, 13, 6),
(16, 2, 14, 4),
(17, 2, 16, 3),
(18, 2, 24, 5),
(19, 2, 26, 2),
(20, 2, 28, 1),
(21, 2, 29, 2),
(22, 2, 30, 26),
(23, 2, 31, 5),
(24, 2, 32, 5),
(25, 2, 35, 4),
(26, 2, 36, 3),
(27, 2, 37, 2);

--
-- Trigger `detail_transaksi`
--
DELIMITER $$
CREATE TRIGGER `trg_revisi_stok_before_insert` BEFORE INSERT ON `detail_transaksi` FOR EACH ROW BEGIN
    DECLARE v_jenis ENUM('MASUK', 'KELUAR');
    DECLARE v_stok_tersedia INT;

    SELECT jenis INTO v_jenis
    FROM transaksi
    WHERE id_transaksi = NEW.id_transaksi;

    SELECT stok_tersedia INTO v_stok_tersedia
    FROM barang
    WHERE id_barang = NEW.id_barang;

    IF v_jenis = 'MASUK' THEN
        UPDATE barang
        SET stok_ditambahkan = stok_ditambahkan + NEW.jumlah,
            stok_tersedia = stok_tersedia + NEW.jumlah
        WHERE id_barang = NEW.id_barang;
    ELSEIF v_jenis = 'KELUAR' THEN
        IF v_stok_tersedia < NEW.jumlah THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Error: Stok bahan tidak mencukupi untuk transaksi KELUAR!';
        ELSE
            UPDATE barang
            SET stok_tersedia = stok_tersedia - NEW.jumlah
            WHERE id_barang = NEW.id_barang;
        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(80) NOT NULL,
  `jenis_bahan` enum('PRIMER','SEKUNDER') NOT NULL DEFAULT 'PRIMER',
  `satuan_basis` varchar(30) NOT NULL DEFAULT 'Unit'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `jenis_bahan`, `satuan_basis`) VALUES
(1, 'Biji Kopi (Kg)', 'PRIMER', 'Kilogram (Kg)'),
(2, 'Susu Cair (Liter)', 'PRIMER', 'Liter (L)'),
(3, 'Air Mineral (Liter)', 'PRIMER', 'Liter (L)'),
(4, 'Buah Segar Jus (Kg)', 'PRIMER', 'Kilogram (Kg)'),
(5, 'Makanan Ringan Beku (Kg)', 'PRIMER', 'Kilogram (Kg)'),
(6, 'Bubuk Minuman Non-Kopi (Kg)', 'SEKUNDER', 'Kilogram (Kg)'),
(7, 'Sirup, Gula dan Saus (Liter)', 'SEKUNDER', 'Liter (L)'),
(8, 'Topping dan Bahan Pelengkap (Kg)', 'SEKUNDER', 'Kilogram (Kg)'),
(9, 'Es Batu (Kg)', 'SEKUNDER', 'Kilogram (Kg)'),
(10, 'Kemasan Takeaway (Pack)', 'SEKUNDER', 'Pack / Roll'),
(11, 'Bahan Bakar Dapur (Tabung)', 'SEKUNDER', 'Tabung'),
(12, 'Peralatan dan Furnitur Kafe (Unit)', 'SEKUNDER', 'Unit / Pcs'),
(13, 'Bahan Pendukung Masakan (Kg)', 'PRIMER', 'Kilogram (Kg)'),
(14, 'Bumbu dan Pelengkap Makanan (Pcs)', 'PRIMER', 'Pcs'),
(15, 'Bahan Pelengkap Minuman (Beragam Satuan)', 'PRIMER', 'Kg / Liter / Pcs'),
(16, 'Bahan Bakar Operasional (Tabung)', 'SEKUNDER', 'Tabung'),
(17, 'Perlengkapan Kebersihan (Beragam Satuan)', 'SEKUNDER', 'Liter / Pcs / Roll'),
(18, 'Bahan Pemanis (Kg)', 'PRIMER', 'Kilogram (Kg)');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengguna`
--

CREATE TABLE `pengguna` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `role` enum('ADMIN','PETUGAS','MANAJER') NOT NULL DEFAULT 'PETUGAS'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengguna`
--

INSERT INTO `pengguna` (`id_user`, `nama_lengkap`, `username`, `role`) VALUES
(1, 'Rivaldi', 'rivaldi_admin', 'ADMIN'),
(2, 'Hermawan', 'hermawan_barista', 'PETUGAS'),
(3, 'Dzaki', 'dzaki_qa', 'PETUGAS'),
(4, 'Lulu', 'lulu_manajer', 'MANAJER');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int(11) NOT NULL,
  `nomor_transaksi` varchar(40) NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `jenis` enum('MASUK','KELUAR','PENYESUAIAN') NOT NULL,
  `id_user` int(11) NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `nomor_transaksi`, `tanggal`, `jenis`, `id_user`, `keterangan`) VALUES
(1, 'TRX-KAFE-001', '2026-12-03 08:30:00', 'MASUK', 2, 'Restock bahan minuman, air, snack, keju, gas, dan kemasan pagi'),
(2, 'TRX-KAFE-002', '2026-12-03 17:30:00', 'KELUAR', 3, 'Pemakaian operasional minuman, makanan ringan, gas, dan takeaway');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`),
  ADD KEY `fk_barang_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_detail_transaksi` (`id_transaksi`),
  ADD KEY `fk_detail_barang` (`id_barang`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indeks untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `nomor_transaksi` (`nomor_transaksi`),
  ADD KEY `fk_transaksi_user` (`id_user`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `fk_detail_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) REFERENCES `pengguna` (`id_user`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
