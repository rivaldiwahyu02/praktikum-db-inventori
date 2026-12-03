USE db_inventori_kolaborasi;

-- 1. Laporan Lengkap Stok Bahan Baku (Primer/Sekunder, Satuan, & Rincian Stok)
SELECT b.kode_barang,
       b.nama_barang,
       k.nama_kategori,
       k.jenis_bahan,
       b.satuan,
       b.stok_awal,
       b.stok_ditambahkan,
       b.stok_tersedia,
       b.stok_minimum,
       CASE 
           WHEN b.stok_tersedia <= b.stok_minimum THEN 'PERLU RESTOCK'
           ELSE 'AMAN'
       END AS status_stok
FROM barang b
JOIN kategori k ON b.id_kategori = k.id_kategori
ORDER BY k.jenis_bahan ASC, b.kode_barang ASC;

-- 2. Laporan Riwayat Transaksi Lengkap Beserta Satuan
SELECT t.nomor_transaksi,
       t.tanggal,
       t.jenis,
       p.nama_lengkap AS petugas,
       b.nama_barang,
       k.jenis_bahan,
       d.jumlah,
       b.satuan
FROM transaksi t
JOIN pengguna p ON t.id_user = p.id_user
JOIN detail_transaksi d ON t.id_transaksi = d.id_transaksi
JOIN barang b ON d.id_barang = b.id_barang
JOIN kategori k ON b.id_kategori = k.id_kategori
ORDER BY t.tanggal DESC;