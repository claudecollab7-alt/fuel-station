-- Bring OLD credit payments (saved before the Cash/Card/Cheque/Wallet update) in line with the new model.
-- IMPORT ORDER: 1) 2026_12_30_credit_payment_modes.sql  2) 2026_12_30_cheque_clearing.sql  3) this file.
-- BACK UP THE DATABASE FIRST. Safe to run twice. Deletes nothing. Changes only the cheque rows described below.
--
-- What it does:
--   A. Old cheque payments still marked Pending but already counted in the customer balance are set to Cleared.
--      Cleared date = the payment's reference date, else the receipt date.
--   B. Old cheque payments get cheque number and cheque date copied from the old reference number and reference date
--      (only where the new cheque fields are still empty).
-- What it does NOT do (nothing in the old rows says which wallet, card machine or bank was used):
--   - Wallet name, card machine and cheque bank stay blank on old rows.
--   - NEFT, RTGS, IMPS, Bank Transfer and UPI payments keep their own mode. They are not renamed, so they still
--     show correctly in ledgers and reports, and no amount changes.
--   - Cash and Card payments are untouched. Cancelled (reversed) receipts are untouched.

-- ===== PREVIEW (run these SELECTs first; they change nothing) =====
-- 1) Old cheques that step A will set to Cleared
SELECT pa.id AS allocation_id, c.receipt_no, c.received_at, pa.amount, pa.reference_no, pa.reference_date, pa.clearing_status
FROM payment_allocations pa
JOIN collections c ON c.id=pa.collection_id
JOIN payment_methods pm ON pm.id=pa.payment_method_id
WHERE pm.method_code='CHEQUE' AND c.indent_group_id IS NOT NULL AND c.status=1 AND pa.clearing_status=1;
-- 2) Old cheques that step B will fill cheque number / date for
SELECT pa.id AS allocation_id, c.receipt_no, pa.reference_no AS will_become_cheque_no, pa.reference_date AS will_become_cheque_date
FROM payment_allocations pa
JOIN collections c ON c.id=pa.collection_id
JOIN payment_methods pm ON pm.id=pa.payment_method_id
WHERE pm.method_code='CHEQUE' AND c.indent_group_id IS NOT NULL AND c.status IN (1,3)
  AND ((pa.cheque_no IS NULL AND pa.reference_no IS NOT NULL) OR (pa.cheque_date IS NULL AND pa.reference_date IS NOT NULL));
-- 3) For information only: old payments whose wallet / card machine cannot be known and stay blank
SELECT pm.method_code, COUNT(*) AS payments, SUM(pa.amount) AS total
FROM payment_allocations pa
JOIN collections c ON c.id=pa.collection_id
JOIN payment_methods pm ON pm.id=pa.payment_method_id
WHERE c.indent_group_id IS NOT NULL AND c.status=1
  AND ((pm.method_code='UPI' AND pa.wallet_id IS NULL) OR (pm.method_code='CARD' AND pa.card_machine_id IS NULL) OR (pm.method_code='CHEQUE' AND pa.cheque_bank_account_id IS NULL))
GROUP BY pm.method_code;

-- ===== UPDATES =====
START TRANSACTION;

-- A. Old Pending cheques that already reduced the balance become Cleared.
UPDATE payment_allocations pa
JOIN collections c ON c.id=pa.collection_id
JOIN payment_methods pm ON pm.id=pa.payment_method_id
SET pa.clearing_status=2,
    pa.cheque_cleared_at=COALESCE(pa.cheque_cleared_at, CAST(COALESCE(pa.reference_date, DATE(c.received_at)) AS DATETIME))
WHERE pm.method_code='CHEQUE' AND c.indent_group_id IS NOT NULL AND c.status=1 AND pa.clearing_status=1;

-- B. Copy the old reference into the new cheque fields where they are still empty.
UPDATE payment_allocations pa
JOIN collections c ON c.id=pa.collection_id
JOIN payment_methods pm ON pm.id=pa.payment_method_id
SET pa.cheque_no=COALESCE(pa.cheque_no, NULLIF(LEFT(pa.reference_no,40),'')),
    pa.cheque_date=COALESCE(pa.cheque_date, pa.reference_date)
WHERE pm.method_code='CHEQUE' AND c.indent_group_id IS NOT NULL AND c.status IN (1,3)
  AND ((pa.cheque_no IS NULL AND pa.reference_no IS NOT NULL) OR (pa.cheque_date IS NULL AND pa.reference_date IS NOT NULL));

COMMIT;
