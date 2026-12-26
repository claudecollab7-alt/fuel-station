-- Wallet and EDC settlement ledgers (api/wallet-ledger*.php, api/edc-ledger*.php, api/day-book.php).
-- Safe to re-run: CREATE TABLE IF NOT EXISTS. Import once on the live database.

CREATE TABLE IF NOT EXISTS `wallet_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `wallet_id` bigint(20) UNSIGNED NOT NULL,
  `transaction_date` date NOT NULL,
  `transaction_type` enum('manual','received') NOT NULL,
  `amount` decimal(18,2) UNSIGNED NOT NULL,
  `shift_id` bigint(20) UNSIGNED DEFAULT NULL,
  `batch_number` varchar(100) DEFAULT NULL,
  `txn_count` int(10) UNSIGNED DEFAULT NULL,
  `bank_transaction_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `request_token` varchar(64) NOT NULL,
  `status` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Posted, 2=Reversed',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reversed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wallet_txn_token` (`branch_id`,`request_token`),
  KEY `idx_wallet_txn_date` (`branch_id`,`wallet_id`,`transaction_date`,`status`),
  KEY `idx_wallet_txn_bank` (`bank_transaction_id`),
  KEY `idx_wallet_txn_shift` (`shift_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `edc_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `machine_id` bigint(20) UNSIGNED NOT NULL,
  `transaction_date` date NOT NULL,
  `transaction_type` enum('manual','received') NOT NULL,
  `amount` decimal(18,2) UNSIGNED NOT NULL,
  `shift_id` bigint(20) UNSIGNED DEFAULT NULL,
  `batch_number` varchar(100) DEFAULT NULL,
  `txn_count` int(10) UNSIGNED DEFAULT NULL,
  `bank_transaction_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `request_token` varchar(64) NOT NULL,
  `status` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Posted, 2=Reversed',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reversed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_edc_txn_token` (`branch_id`,`request_token`),
  KEY `idx_edc_txn_date` (`branch_id`,`machine_id`,`transaction_date`,`status`),
  KEY `idx_edc_txn_bank` (`bank_transaction_id`),
  KEY `idx_edc_txn_shift` (`shift_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
