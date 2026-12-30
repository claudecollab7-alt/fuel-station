-- Credit Payment Collections: Wallet / Card / Cheque details (api/credit-payments.php,
-- credit-payments.php and the Credit Payment Collection popup on cashier-shift-closing.php).
-- Safe to re-run. Import once on the live database.
ALTER TABLE `payment_allocations`
  ADD COLUMN IF NOT EXISTS `wallet_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'wallet_accounts.id for Wallet (UPI) receipts' AFTER `reference_date`,
  ADD COLUMN IF NOT EXISTS `card_machine_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'swiping_machines.id for Card receipts' AFTER `wallet_id`,
  ADD COLUMN IF NOT EXISTS `cheque_no` varchar(40) DEFAULT NULL AFTER `card_machine_id`,
  ADD COLUMN IF NOT EXISTS `cheque_date` date DEFAULT NULL AFTER `cheque_no`,
  ADD COLUMN IF NOT EXISTS `cheque_bank_account_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'bank_accounts.id the cheque is deposited to' AFTER `cheque_date`;
