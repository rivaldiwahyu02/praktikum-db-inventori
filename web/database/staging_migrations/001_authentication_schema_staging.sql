-- STAGING ONLY: authentication schema for the existing `pengguna` table.
-- This is a reviewed preparation artifact, NOT an instruction to execute now.
-- Do not run against production or the active inventory database.
--
-- IMPORTANT: this is an auth-only alternative to the authentication statements in
-- manual_migrations/002_schema_expand.sql and 004_schema_finalize.sql. Do not apply
-- both paths: both define password_hash/status_akun and the active-password CHECK.
-- If the full Fase 2 schema is approved/applied on a staging clone, use its reviewed
-- sequence and the separate activation-column draft instead of this file.
--
-- Scope: alters only `pengguna`; no stock, transaction, trigger, category, or item
-- table/data operations are present. MariaDB DDL can implicitly commit.
-- The staging database must be created separately before this artifact is used.
-- This explicit schema selection prevents the unqualified DDL below from targeting
-- `db_inventori_kolaborasi` even if that was previously selected in the SQL client.
USE db_inventori_kolaborasi_staging;
--
-- OPERATOR GATE (run these read-only checks individually on the isolated staging DB;
-- inspect results and STOP unless the database name, table engine, and absent-column
-- precondition are exactly expected):
--   SELECT DATABASE() AS database_name, VERSION() AS server_version;
--   SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
--     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pengguna';
--   SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
--     FROM information_schema.COLUMNS
--     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pengguna'
--       AND COLUMN_NAME IN ('password_hash','status_akun',
--                           'activation_token_hash','activation_expires_at');
--   SHOW CREATE TABLE pengguna;
-- Expected for this standalone path: the selected database is the dedicated staging
-- database; `pengguna` is InnoDB; none of the four columns or named constraints/index
-- below already exists. If only some exist, STOP and reconcile manually; do not rerun.
--
-- FORWARD DDL (execute only after explicit approval, staging backup, and operator gate):
ALTER TABLE pengguna
  ADD COLUMN password_hash VARCHAR(255) NULL AFTER username,
  ADD COLUMN status_akun ENUM('PENDING','AKTIF','NONAKTIF') NOT NULL DEFAULT 'PENDING' AFTER role,
  ADD COLUMN activation_token_hash VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  ADD COLUMN activation_expires_at DATETIME NULL,
  ADD UNIQUE KEY uq_pengguna_activation_token_hash (activation_token_hash),
  ADD CONSTRAINT chk_pengguna_active_has_password
    CHECK (status_akun <> 'AKTIF' OR password_hash IS NOT NULL);

-- POST-CHANGE VERIFICATION (read-only; compare SHOW CREATE TABLE with the approved design):
--   SHOW CREATE TABLE pengguna;
--   SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
--     FROM information_schema.COLUMNS
--     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pengguna'
--       AND COLUMN_NAME IN ('password_hash','status_akun',
--                           'activation_token_hash','activation_expires_at')
--     ORDER BY ORDINAL_POSITION;
--   SELECT INDEX_NAME, NON_UNIQUE, COLUMN_NAME
--     FROM information_schema.STATISTICS
--     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pengguna'
--       AND INDEX_NAME='uq_pengguna_activation_token_hash';
--   SELECT CONSTRAINT_NAME, CONSTRAINT_TYPE
--     FROM information_schema.TABLE_CONSTRAINTS
--     WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='pengguna'
--       AND CONSTRAINT_NAME='chk_pengguna_active_has_password';
-- Verify separately that all other table definitions, row counts, saldo values, and
-- trigger definitions are unchanged. Do not issue activation tokens as part of DDL.
--
-- ROLLBACK PLAN (not executed automatically; only before enrollment/token issuance and
-- only with explicit approval, a fresh backup, and all writers stopped):
--   USE db_inventori_kolaborasi_staging;
--   ALTER TABLE pengguna
--     DROP CONSTRAINT chk_pengguna_active_has_password,
--     DROP INDEX uq_pengguna_activation_token_hash,
--     DROP COLUMN activation_expires_at,
--     DROP COLUMN activation_token_hash,
--     DROP COLUMN status_akun,
--     DROP COLUMN password_hash;
-- This rollback permanently removes password hashes, account statuses, and activation
-- hashes/timestamps created after the change. Never use it after accounts are activated
-- or tokens have been issued; prefer a separately reviewed forward fix or tested restore.
