-- FASE 2 / CUTOVER GATE READ-ONLY
-- Run immediately before cutover, after independent change approval and backup restore test.
-- Any failed condition, extra trigger, writer, open deployment, or mismatch means STOP.

SELECT DATABASE() AS database_name, VERSION() AS server_version;

SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE, ACTION_TIMING, ACTION_STATEMENT
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA=DATABASE()
ORDER BY EVENT_OBJECT_TABLE, ACTION_TIMING, EVENT_MANIPULATION, TRIGGER_NAME;

-- Operator must compare SHOW CREATE TRIGGER output with the approved definition.
SHOW CREATE TRIGGER trg_revisi_stok_before_insert;

SELECT COUNT(*) AS expected_stock_trigger_count
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA=DATABASE()
  AND EVENT_OBJECT_TABLE='detail_transaksi'
  AND TRIGGER_NAME='trg_revisi_stok_before_insert';

SELECT COUNT(*) AS unexpected_triggers_on_detail
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA=DATABASE()
  AND EVENT_OBJECT_TABLE='detail_transaksi'
  AND TRIGGER_NAME<>'trg_revisi_stok_before_insert';

SELECT status_posting, COUNT(*) AS transaction_count
FROM transaksi GROUP BY status_posting ORDER BY status_posting;

SELECT COUNT(*) AS posted_lines_without_direction
FROM detail_transaksi AS d
JOIN transaksi AS t ON t.id_transaksi=d.id_transaksi
WHERE t.status_posting='POSTED'
  AND t.jenis IN ('MASUK','KELUAR','PENYESUAIAN','KOMPENSASI')
  AND d.arah_stok IS NULL;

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

-- Also verify outside SQL: verified backup/restore, maintenance lock, stopped web/jobs/imports,
-- only one planned DROP TRIGGER, Laravel Service deployed but not yet allowed to write,
-- and an approved operator/reviewer present. SQL cannot prove these operational gates.
