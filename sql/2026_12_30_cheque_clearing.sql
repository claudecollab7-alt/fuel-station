-- Cheque clearing for Credit Payments: a cheque is saved as Pending and only reduces the customer's
-- balance after it is marked Cleared. Bounced cheques never reduce it. Cheques already saved stay Cleared.
-- Safe to re-run. Import once on the live database. Nothing is deleted or changed in existing rows.
ALTER TABLE `payment_allocations`
  ADD COLUMN IF NOT EXISTS `cheque_cleared_at` datetime DEFAULT NULL COMMENT 'When a credit-payment cheque was marked Cleared or Bounced' AFTER `cheque_bank_account_id`,
  ADD COLUMN IF NOT EXISTS `cheque_cleared_by` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'users.id who marked it' AFTER `cheque_cleared_at`;
ALTER TABLE `collections`
  MODIFY COLUMN `status` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Posted,2=Reversed,3=Cheque pending clearing';
