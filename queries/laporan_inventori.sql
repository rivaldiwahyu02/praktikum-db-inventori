USE db_inventori_kolaborasi;

-- 1. Laporan Stok Barang Saat Ini & Status Minimum
SELECT b.kode_barang, b.nama_barang, k.nama_kategori, 
       b.stok, b.stok_minimum,
       CASE 
           WHEN b.stok <= b.stok_minimum THEN 'PERLU RESTOCK'
           ELSE 'AMAN'
       END AS status_stok
FROM barang b
JOIN kategori k ON b.id_kategori = k.id_kategori
ORDER BY b.kode_barang ASC;

-- 2. Laporan Riwayat Transaksi Lengkap
SELECT t.nomor_transaksi, t.tanggal, t.jenis, p.nama_lengkap AS petugas,
       b.nama_barang, d.jumlah
FROM transaksi t
JOIN pengguna p ON t.id_user = p.id_user
JOIN detail_transaksi d ON t.id_transaksi = d.id_transaksi
JOIN barang b ON d.id_barang = b.id_barang
ORDER BY t.tanggal DESC;