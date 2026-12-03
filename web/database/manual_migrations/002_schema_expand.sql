-- FASE 2 / FORWARD SCHEMA (EXPAND ONLY)
-- REVIEW REQUIRED. Do not run against the active database until approved.
-- Run once, after 001 passes, on a restored staging clone first.
-- This file deliberately does NOT drop the active stock trigger.

-- Authentication uses the existing inventory identity; no parallel `users` table.
ALTER TABLE pengguna
  ADD COLUMN password_hash VARCHAR(255) NULL AFTER username,
  ADD COLUMN status_akun ENUM('PENDING','AKTIF','NONAKTIF') NOT NULL DEFAULT 'PENDING' AFTER role;

-- Exact fixed-point quantity baseline: values currently stored as integers convert exactly.
-- DECIMAL(12,3) is selected as the technical target: 9 integer digits and 0.001 resolution.
ALTER TABLE barang
  MODIFY COLUMN stok_awal DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  MODIFY COLUMN stok_ditambahkan DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  MODIFY COLUMN stok_tersedia DECIMAL(12,3) NOT NULL DEFAULT 0.000,
  MODIFY COLUMN stok_minimum DECIMAL(12,3) NOT NULL DEFAULT 5.000;

ALTER TABLE detail_transaksi
  MODIFY COLUMN jumlah DECIMAL(12,3) NOT NULL,
  ADD COLUMN arah_stok ENUM('TAMBAH','KURANG') NULL AFTER jumlah,
  ADD COLUMN id_detail_asal INT(11) NULL AFTER arah_stok,
  ADD COLUMN satuan_snapshot VARCHAR(20) NULL AFTER id_detail_asal,
  ADD COLUMN kode_barang_snapshot VARCHAR(30) NULL AFTER satuan_snapshot,
  ADD COLUMN nama_barang_snapshot VARCHAR(120) NULL AFTER kode_barang_snapshot,
  ADD COLUMN kondisi_barang ENUM('LAYAK','KARANTINA','RUSAK') NULL AFTER nama_barang_snapshot;

-- Expand, do not reorder or reinterpret the existing three transaction kinds.
ALTER TABLE transaksi
  MODIFY COLUMN jenis ENUM(
    'MASUK','KELUAR','PENYESUAIAN',
    'RETUR_DARI_PENGGUNA','RETUR_KE_PEMASOK','KOMPENSASI'
  ) NOT NULL,
  ADD COLUMN status_posting ENUM('DRAFT','POSTED','DIBATALKAN') NULL DEFAULT NULL AFTER jenis,
  ADD COLUMN posted_at DATETIME NULL AFTER status_posting,
  ADD COLUMN posted_by INT(11) NULL AFTER id_user,
  ADD COLUMN alasan VARCHAR(500) NULL AFTER keterangan,
  ADD COLUMN id_transaksi_asal INT(11) NULL AFTER alasan,
  ADD COLUMN payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER id_transaksi_asal,
  ADD COLUMN created_at DATETIME NULL AFTER payload_hash,
  ADD COLUMN updated_at DATETIME NULL AFTER created_at;

ALTER TABLE transaksi
  ADD KEY idx_transaksi_status_tanggal (status_posting, tanggal),
  ADD KEY idx_transaksi_asal (id_transaksi_asal),
  ADD CONSTRAINT fk_transaksi_poster
    FOREIGN KEY (posted_by) REFERENCES pengguna (id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_transaksi_asal
    FOREIGN KEY (id_transaksi_asal) REFERENCES transaksi (id_transaksi)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- Protect posted history: replace the live header->detail cascade with RESTRICT.
-- Existing detail rows remain intact. Application must delete draft details before draft header.
ALTER TABLE detail_transaksi
  DROP FOREIGN KEY fk_detail_transaksi,
  ADD CONSTRAINT fk_detail_transaksi
    FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_detail_asal
    FOREIGN KEY (id_detail_asal) REFERENCES detail_transaksi (id_detail)
    ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE detail_transaksi
  ADD KEY idx_detail_transaksi_barang (id_barang, id_transaksi);

-- Append-only lifecycle events; legacy rows are recorded as migration mapping events,
-- not as invented historical posting events.
CREATE TABLE audit_transaksi (
  id_audit BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_transaksi INT(11) NOT NULL,
  id_user INT(11) NULL,
  jenis_event VARCHAR(40) NOT NULL,
  status_sebelum VARCHAR(20) NULL,
  status_sesudah VARCHAR(20) NULL,
  alasan VARCHAR(500) NULL,
  idempotency_key VARCHAR(100) NOT NULL,
  event_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_audit),
  UNIQUE KEY uq_audit_transaksi_idempotency (idempotency_key),
  KEY idx_audit_transaksi_event (id_transaksi, event_at),
  KEY idx_audit_user_event (id_user, event_at),
  CONSTRAINT fk_audit_transaksi_header
    FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_audit_transaksi_user
    FOREIGN KEY (id_user) REFERENCES pengguna (id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- One stocktake result per item per adjustment header. A null detail link represents
-- a recorded zero-delta count; it has no stock movement.
CREATE TABLE stock_opname_detail (
  id_opname_detail BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_transaksi INT(11) NOT NULL,
  id_barang INT(11) NOT NULL,
  id_detail_transaksi INT(11) NULL,
  saldo_sistem DECIMAL(12,3) NOT NULL,
  jumlah_fisik DECIMAL(12,3) NOT NULL,
  satuan_snapshot VARCHAR(20) NOT NULL,
  counted_by INT(11) NOT NULL,
  counted_at DATETIME NOT NULL,
  alasan VARCHAR(500) NULL,
  PRIMARY KEY (id_opname_detail),
  UNIQUE KEY uq_opname_transaksi_barang (id_transaksi, id_barang),
  UNIQUE KEY uq_opname_detail_transaksi (id_detail_transaksi),
  KEY idx_opname_barang_counted (id_barang, counted_at),
  CONSTRAINT fk_opname_transaksi
    FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_opname_barang
    FOREIGN KEY (id_barang) REFERENCES barang (id_barang)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_opname_detail_transaksi
    FOREIGN KEY (id_detail_transaksi) REFERENCES detail_transaksi (id_detail)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_opname_counter
    FOREIGN KEY (counted_by) REFERENCES pengguna (id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_opname_saldo_nonnegative CHECK (saldo_sistem >= 0),
  CONSTRAINT chk_opname_fisik_nonnegative CHECK (jumlah_fisik >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- No INSERT/UPDATE of existing stock balances is performed in this expand step.
-- Do not backfill item snapshots from the current master: that would invent historical values.
-- New Laravel postings should populate the snapshots after an approved application release.
-- Cutover and DROP TRIGGER are in a separate, gated artifact.
