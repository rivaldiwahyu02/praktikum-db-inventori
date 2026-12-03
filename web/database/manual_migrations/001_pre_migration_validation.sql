-- FASE 2 / PREFLIGHT READ-ONLY
-- Pilih db_inventori_kolaborasi secara eksplisit di client sebelum menjalankan.
-- Jangan lanjut jika database, jumlah, trigger, atau pemetaan historis berbeda.

SELECT DATABASE() AS database_name, VERSION() AS server_version;

SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('kategori','pengguna','barang','transaksi','detail_transaksi')
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('kategori','pengguna','barang','transaksi','detail_transaksi')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- Capture complete current DDL; compare all columns, indexes and FK names to the reviewed baseline.
SHOW CREATE TABLE kategori;
SHOW CREATE TABLE pengguna;
SHOW CREATE TABLE barang;
SHOW CREATE TABLE transaksi;
SHOW CREATE TABLE detail_transaksi;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, COLLATION
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA=DATABASE()
  AND TABLE_NAME IN ('kategori','pengguna','barang','transaksi','detail_transaksi')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, tc.CONSTRAINT_TYPE,
       kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME,
       rc.UPDATE_RULE, rc.DELETE_RULE
FROM information_schema.TABLE_CONSTRAINTS AS tc
LEFT JOIN information_schema.KEY_COLUMN_USAGE AS kcu
  ON kcu.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
 AND kcu.TABLE_NAME = tc.TABLE_NAME
 AND kcu.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS AS rc
  ON rc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
 AND rc.TABLE_NAME = tc.TABLE_NAME
 AND rc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
WHERE tc.CONSTRAINT_SCHEMA = DATABASE()
  AND tc.TABLE_NAME IN ('kategori','pengguna','barang','transaksi','detail_transaksi')
ORDER BY tc.TABLE_NAME, tc.CONSTRAINT_TYPE, tc.CONSTRAINT_NAME;

SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('migrations','users','password_reset_tokens','sessions',
                     'cache','cache_locks','jobs','job_batches','failed_jobs')
ORDER BY TABLE_NAME;

SHOW TRIGGERS;

SELECT 'kategori' AS table_name, COUNT(*) AS row_count FROM kategori
UNION ALL SELECT 'pengguna', COUNT(*) FROM pengguna
UNION ALL SELECT 'barang', COUNT(*) FROM barang
UNION ALL SELECT 'transaksi', COUNT(*) FROM transaksi
UNION ALL SELECT 'detail_transaksi', COUNT(*) FROM detail_transaksi;

-- Mapping lama harus diperiksa per ID sebelum backfill.
SELECT t.id_transaksi, t.jenis, t.tanggal, COUNT(d.id_detail) AS detail_count
FROM transaksi AS t
LEFT JOIN detail_transaksi AS d ON d.id_transaksi = t.id_transaksi
GROUP BY t.id_transaksi, t.jenis, t.tanggal
ORDER BY t.id_transaksi;

SELECT COUNT(*) AS barang_with_negative_stock
FROM barang
WHERE stok_awal < 0 OR stok_ditambahkan < 0
   OR stok_tersedia < 0 OR stok_minimum < 0;

SELECT COUNT(*) AS detail_with_nonpositive_quantity
FROM detail_transaksi
WHERE jumlah <= 0;

SELECT
  (SELECT COUNT(*) FROM barang b LEFT JOIN kategori k ON k.id_kategori=b.id_kategori
   WHERE k.id_kategori IS NULL) AS orphan_barang_kategori,
  (SELECT COUNT(*) FROM transaksi t LEFT JOIN pengguna p ON p.id_user=t.id_user
   WHERE p.id_user IS NULL) AS orphan_transaksi_pengguna,
  (SELECT COUNT(*) FROM detail_transaksi d LEFT JOIN transaksi t ON t.id_transaksi=d.id_transaksi
   WHERE t.id_transaksi IS NULL) AS orphan_detail_transaksi,
  (SELECT COUNT(*) FROM detail_transaksi d LEFT JOIN barang b ON b.id_barang=d.id_barang
   WHERE b.id_barang IS NULL) AS orphan_detail_barang;

-- Snapshot saldo saat ini, dihitung tanpa mengubah data.
SELECT COUNT(*) AS item_count,
       SUM(IF(q.stok_tersedia <> q.stok_awal + q.masuk - q.keluar, 1, 0)) AS mismatch_count,
       SUM(IF(q.stok_ditambahkan <> q.masuk, 1, 0)) AS added_vs_inbound_mismatch_count
FROM (
  SELECT b.id_barang, b.stok_awal, b.stok_ditambahkan, b.stok_tersedia,
         COALESCE(SUM(CASE WHEN t.jenis='MASUK' THEN d.jumlah ELSE 0 END),0) AS masuk,
         COALESCE(SUM(CASE WHEN t.jenis='KELUAR' THEN d.jumlah ELSE 0 END),0) AS keluar
  FROM barang AS b
  LEFT JOIN detail_transaksi AS d ON d.id_barang=b.id_barang
  LEFT JOIN transaksi AS t ON t.id_transaksi=d.id_transaksi
  GROUP BY b.id_barang, b.stok_awal, b.stok_ditambahkan, b.stok_tersedia
) AS q;

-- EXPECTED AT LAST LIVE VERIFICATION: 18, 4, 79, 2, 27 rows;
-- transaction 1 = MASUK (10 details), transaction 2 = KELUAR (17 details);
-- zero negative stock, nonpositive details, FK orphans and reconciliation mismatches.
-- Any drift requires re-review; these comments are not a substitute for returned results.
