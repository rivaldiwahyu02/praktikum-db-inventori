-- FASE 2 / CUTOVER — DESTRUCTIVE DDL, NEVER RUN AS PART OF A ROUTINE MIGRATION.
-- Only run after explicit approval, tested backup, maintenance stop-write, exact trigger
-- definition verification, post-migration validation, and signed cutover checklist.
-- DDL may implicitly commit. If the verified trigger name/definition differs, STOP.
-- Do not run while Laravel Service or any other writer is changing stock.

DROP TRIGGER trg_revisi_stok_before_insert;

-- Verify immediately; this query should return zero rows for this trigger.
SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE, EVENT_MANIPULATION, ACTION_TIMING
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA=DATABASE()
  AND TRIGGER_NAME='trg_revisi_stok_before_insert';

-- Do not reopen stock writes until balances reconcile and the Laravel Service is the
-- single authorized writer. No trigger is recreated by this artifact.
