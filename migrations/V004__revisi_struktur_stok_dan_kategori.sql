USE db_inventori_kolaborasi;

-- 1. Tambah jenis bahan (PRIMER / SEKUNDER) & basis satuan pada tabel kategori
ALTER TABLE kategori
ADD COLUMN jenis_bahan ENUM('PRIMER', 'SEKUNDER') NOT NULL DEFAULT 'PRIMER' AFTER nama_kategori,
ADD COLUMN satuan_basis VARCHAR(30) NOT NULL DEFAULT 'Unit' AFTER jenis_bahan;

-- 2. Tambah kolom satuan per barang & rincian kolom stok pada tabel barang
ALTER TABLE barang
ADD COLUMN satuan VARCHAR(20) NOT NULL DEFAULT 'pcs' AFTER nama_barang,
ADD COLUMN stok_awal INT NOT NULL DEFAULT 0 AFTER harga,
ADD COLUMN stok_ditambahkan INT NOT NULL DEFAULT 0 AFTER stok_awal,
CHANGE COLUMN stok stok_tersedia INT NOT NULL DEFAULT 0;

-- 3. Perbarui Trigger agar otomatis menghitung stok_ditambahkan dan stok_tersedia
-- Catatan: Ganti 'trg_validasi_stok' di bawah sesuai nama trigger pada file V003 kalian jika berbeda
DROP TRIGGER IF EXISTS trg_validasi_stok;
DROP TRIGGER IF EXISTS before_insert_detail_transaksi;

DELIMITER //

CREATE TRIGGER trg_revisi_stok_before_insert
BEFORE INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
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
END //

DELIMITER ;