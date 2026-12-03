-- FASE 2 / FINALIZE CONSTRAINTS AFTER EXPLICIT BACKFILL
-- Run only after checking 003's expected mapping and all pre/post-validation results.
-- If any status is NULL, this ALTER must fail; do not work around the failure blindly.

ALTER TABLE transaksi
  MODIFY COLUMN status_posting ENUM('DRAFT','POSTED','DIBATALKAN') NOT NULL DEFAULT 'DRAFT';

ALTER TABLE pengguna
  ADD CONSTRAINT chk_pengguna_active_has_password
    CHECK (status_akun <> 'AKTIF' OR password_hash IS NOT NULL);

ALTER TABLE barang
  ADD CONSTRAINT chk_barang_stok_awal_nonnegative CHECK (stok_awal >= 0),
  ADD CONSTRAINT chk_barang_stok_ditambahkan_nonnegative CHECK (stok_ditambahkan >= 0),
  ADD CONSTRAINT chk_barang_stok_tersedia_nonnegative CHECK (stok_tersedia >= 0),
  ADD CONSTRAINT chk_barang_stok_minimum_nonnegative CHECK (stok_minimum >= 0);

ALTER TABLE detail_transaksi
  ADD CONSTRAINT chk_detail_jumlah_positive CHECK (jumlah > 0);

-- DRAFT may be discarded with an audit event. DIBATALKAN applies to an unposted
-- draft only. A POSTED transaction remains POSTED forever; corrections are new rows.
-- Cross-table lifecycle rules and cumulative source-quantity limits are enforced
-- by the Laravel Service under a database transaction and row locks.
