-- FASE 2 / BACKFILL LEGACY YANG DIPETAKAN EKSPLISIT
-- Jalankan hanya setelah 001 lolos, 002 selesai di staging, dan daftar transaksi
-- lama telah diverifikasi. Berhenti jika mapping ID/jenis berbeda dari hasil preflight.
-- Script ini TIDAK menyentuh kolom saldo atau mengisi timestamp/pelaku/hash/snapshot palsu.

-- Fakta database aktif terakhir: ID 1 = MASUK (10 detail), ID 2 = KELUAR (17 detail).
-- Kedua transaksi lama berstatus POSTED karena trigger historis telah mengubah saldo.
UPDATE transaksi
SET status_posting = 'POSTED'
WHERE id_transaksi = 1 AND jenis = 'MASUK' AND status_posting IS NULL;

UPDATE transaksi
SET status_posting = 'POSTED'
WHERE id_transaksi = 2 AND jenis = 'KELUAR' AND status_posting IS NULL;

-- Backfill arah ledger hanya untuk dua jenis yang historinya dapat dibuktikan.
UPDATE detail_transaksi AS d
JOIN transaksi AS t ON t.id_transaksi = d.id_transaksi
SET d.arah_stok = 'TAMBAH'
WHERE t.id_transaksi = 1 AND t.jenis = 'MASUK' AND d.arah_stok IS NULL;

UPDATE detail_transaksi AS d
JOIN transaksi AS t ON t.id_transaksi = d.id_transaksi
SET d.arah_stok = 'KURANG'
WHERE t.id_transaksi = 2 AND t.jenis = 'KELUAR' AND d.arah_stok IS NULL;

-- Record the fact that these legacy rows were classified during this migration.
-- event_at is migration time, NOT the original posting time; original poster is unknown.
INSERT IGNORE INTO audit_transaksi
  (id_transaksi, id_user, jenis_event, status_sebelum, status_sesudah,
   alasan, idempotency_key)
SELECT t.id_transaksi, NULL, 'LEGACY_STATUS_MAPPED', NULL, 'POSTED',
       'Pemetaan legacy terverifikasi; waktu posting dan poster historis tidak tersedia.',
       CONCAT('phase2-legacy-posted-', t.id_transaksi)
FROM transaksi AS t
WHERE (t.id_transaksi = 1 AND t.jenis = 'MASUK' AND t.status_posting = 'POSTED')
   OR (t.id_transaksi = 2 AND t.jenis = 'KELUAR' AND t.status_posting = 'POSTED');

-- Expected after this step: 2 mapped transactions; 27 detail directions populated.
-- Any additional legacy transaction (including PENYESUAIAN) remains unmapped and
-- must be reviewed individually before 004_schema_finalize.sql can succeed.
-- Historic posted_at, posted_by, created_at, payload_hash, source references,
-- return condition, and unit snapshot intentionally remain NULL/unknown.
-- No balance column is updated; integer-to-DECIMAL conversion is value-preserving.
