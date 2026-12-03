-- FASE 2 / ROLLBACK & RECOVERY PLAN
-- SAFE DEFAULT: this artifact contains read-only diagnostics only. It performs no DROP,
-- ALTER, UPDATE, DELETE, CREATE, or trigger recreation. Do not uncomment commands ad hoc.
-- MariaDB DDL can implicitly commit; rollback is not one atomic transaction.

SELECT DATABASE() AS database_name, VERSION() AS server_version;

SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE()
  AND TABLE_NAME IN ('audit_transaksi','stock_opname_detail')
ORDER BY TABLE_NAME;

SELECT COUNT(*) AS fractional_stock_cells
FROM barang
WHERE stok_awal<>TRUNCATE(stok_awal,0)
   OR stok_ditambahkan<>TRUNCATE(stok_ditambahkan,0)
   OR stok_tersedia<>TRUNCATE(stok_tersedia,0)
   OR stok_minimum<>TRUNCATE(stok_minimum,0);

SELECT COUNT(*) AS posted_after_cutover
FROM transaksi
WHERE status_posting='POSTED'
  AND posted_at IS NOT NULL;

SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE, EVENT_MANIPULATION, ACTION_TIMING
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA=DATABASE();

-- Recovery rules:
-- 1) Before cutover and before any new-format record is accepted, pause all writers,
--    compare the current schema with backup, and obtain separate approval for a reviewed
--    reverse DDL. Never truncate or delete the new audit/stocktake tables automatically.
-- 2) Once new-format records or fractional quantities exist, do not cast DECIMAL back to
--    INT or drop columns/tables. Use a forward fix or restore a tested backup plus a
--    separately reviewed replay/reconciliation plan.
-- 3) After trigger DROP but before Service writes, keep writes stopped. Recreate a trigger
--    only from a verified backup definition through separate reviewed DDL, after confirming
--    the Service is disabled. Never run dual writers.
-- 4) After Service has posted transactions, do not recreate the old trigger directly.
--    Stop all writers, preserve a fresh backup, reconcile every post-cutover movement, and
--    choose an explicit restore/replay or forward-fix plan. A backup restore can lose newer
--    transactions, so it requires an operational decision.
-- 5) This file intentionally has no automatic inverse DDL: destructive rollback cannot be
--    guaranteed lossless after account onboarding, audit events, stocktakes or fractional
--    movements have been recorded.
