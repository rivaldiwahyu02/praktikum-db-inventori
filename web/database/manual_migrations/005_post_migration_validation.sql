-- FASE 2 / POST-MIGRATION READ-ONLY VALIDATION
-- Run on the same database after 002-004; do not proceed to cutover on any mismatch.

SELECT DATABASE() AS database_name, VERSION() AS server_version;

SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE()
  AND TABLE_NAME IN ('kategori','pengguna','barang','transaksi','detail_transaksi',
                     'audit_transaksi','stock_opname_detail')
ORDER BY TABLE_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA=DATABASE()
  AND TABLE_NAME IN ('pengguna','barang','transaksi','detail_transaksi',
                     'audit_transaksi','stock_opname_detail')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, tc.CONSTRAINT_TYPE,
       kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME,
       rc.UPDATE_RULE, rc.DELETE_RULE
FROM information_schema.TABLE_CONSTRAINTS AS tc
LEFT JOIN information_schema.KEY_COLUMN_USAGE AS kcu
  ON kcu.CONSTRAINT_SCHEMA=tc.CONSTRAINT_SCHEMA
 AND kcu.TABLE_NAME=tc.TABLE_NAME
 AND kcu.CONSTRAINT_NAME=tc.CONSTRAINT_NAME
LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS AS rc
  ON rc.CONSTRAINT_SCHEMA=tc.CONSTRAINT_SCHEMA
 AND rc.TABLE_NAME=tc.TABLE_NAME
 AND rc.CONSTRAINT_NAME=tc.CONSTRAINT_NAME
WHERE tc.CONSTRAINT_SCHEMA=DATABASE()
  AND tc.TABLE_NAME IN ('pengguna','barang','transaksi','detail_transaksi',
                        'audit_transaksi','stock_opname_detail')
ORDER BY tc.TABLE_NAME, tc.CONSTRAINT_TYPE, tc.CONSTRAINT_NAME;

SELECT t.id_transaksi, t.jenis, t.status_posting,
       COUNT(d.id_detail) AS detail_count
FROM transaksi AS t
LEFT JOIN detail_transaksi AS d ON d.id_transaksi=t.id_transaksi
GROUP BY t.id_transaksi, t.jenis, t.status_posting
ORDER BY id_transaksi;

SELECT COUNT(*) AS transactions_without_status
FROM transaksi WHERE status_posting IS NULL;

SELECT COUNT(*) AS missing_direction_for_stock_events
FROM detail_transaksi AS d
JOIN transaksi AS t ON t.id_transaksi=d.id_transaksi
WHERE t.status_posting='POSTED'
  AND t.jenis IN ('MASUK','KELUAR','PENYESUAIAN','KOMPENSASI')
  AND d.arah_stok IS NULL;

SELECT COUNT(*) AS nonpositive_detail_quantity
FROM detail_transaksi WHERE jumlah <= 0;

SELECT COUNT(*) AS negative_stock_items
FROM barang
WHERE stok_awal < 0 OR stok_ditambahkan < 0
   OR stok_tersedia < 0 OR stok_minimum < 0;

SELECT COUNT(*) AS active_users_without_password
FROM pengguna WHERE status_akun='AKTIF' AND password_hash IS NULL;

SELECT COUNT(*) AS source_detail_orphans
FROM detail_transaksi AS d
LEFT JOIN detail_transaksi AS src ON src.id_detail=d.id_detail_asal
WHERE d.id_detail_asal IS NOT NULL AND src.id_detail IS NULL;

SELECT COUNT(*) AS item_count,
       SUM(IF(q.stok_tersedia <> q.stok_awal + q.delta_posted, 1, 0)) AS balance_mismatch_count
FROM (
  SELECT b.id_barang,b.stok_awal,b.stok_tersedia,
         COALESCE(SUM(CASE WHEN t.status_posting='POSTED' AND d.arah_stok='TAMBAH'
                           THEN d.jumlah ELSE 0 END),0)
       - COALESCE(SUM(CASE WHEN t.status_posting='POSTED' AND d.arah_stok='KURANG'
                           THEN d.jumlah ELSE 0 END),0) AS delta_posted
  FROM barang AS b
  LEFT JOIN detail_transaksi AS d ON d.id_barang=b.id_barang
  LEFT JOIN transaksi AS t ON t.id_transaksi=d.id_transaksi
  GROUP BY b.id_barang,b.stok_awal,b.stok_tersedia
) AS q;

-- NOTE: unit_snapshot, legacy posted_at/posted_by, payload_hash and historical source
-- references are intentionally NULL for records where those facts were not recorded.
-- Do not invent values merely to make NULL counts equal zero.
