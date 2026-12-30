-- Lock DSR / Unlock DSR.
-- Import once on the live database. Safe to re-run. Nothing is deleted, truncated or changed in existing business data.
-- Adds: history table of every lock/unlock, frozen DSR copies, two permission actions (57 Lock DSR, 58 Unlock DSR),
-- offers them on the DSR menu and grants them to the Premium plan role. Other roles are controlled from Role Permissions.

CREATE TABLE IF NOT EXISTS `day_lock_log` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `operational_day_id` bigint(20) UNSIGNED NOT NULL,
  `business_date` date NOT NULL,
  `action` tinyint(3) UNSIGNED NOT NULL COMMENT '1=Locked,2=Unlocked',
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_dll_day` (`operational_day_id`,`id`),
  KEY `idx_dll_branch_date` (`branch_id`,`business_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Append-only history of DSR lock and unlock';

CREATE TABLE IF NOT EXISTS `day_dsr_snapshots` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `operational_day_id` bigint(20) UNSIGNED NOT NULL,
  `version` int(10) UNSIGNED NOT NULL,
  `snapshot_json` longtext NOT NULL COMMENT 'Frozen DSR figures at lock time',
  `status` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Current (day locked),2=Superseded (day was unlocked)',
  `locked_by` bigint(20) UNSIGNED NOT NULL,
  `locked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `unlocked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dds_day_version` (`operational_day_id`,`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Frozen DSR copy per lock; old versions are kept';

INSERT IGNORE INTO `permission_actions` (`id`,`action_name`,`purpose`,`group_id`,`sort_order`,`status`,`created_at`,`updated_at`) VALUES
(57,'Lock DSR','Lock a business day so nothing for that date can be added, edited, deleted or reversed.',3,57,1,NOW(),NOW()),
(58,'Unlock DSR','Unlock a locked business day (newest locked day first) so it can be edited again.',3,58,1,NOW(),NOW());

-- Offer both actions on the DSR menu.
UPDATE `menus` SET `available_action_ids`=CONCAT(`available_action_ids`,',57,58')
WHERE `menu_path`='dsr.php' AND NOT FIND_IN_SET('57',`available_action_ids`);

-- Grant to the Premium plan role.
UPDATE `role_permissions` rp JOIN `menus` m ON m.id=rp.menu_id AND m.menu_path='dsr.php' JOIN `roles` r ON r.id=rp.role_id AND r.role_name='Premium' AND r.role_type=1
SET rp.`action_ids`=CONCAT(rp.`action_ids`,',57,58')
WHERE NOT FIND_IN_SET('57',rp.`action_ids`);
