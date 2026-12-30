-- Lock DSR / Unlock DSR: permissions only. No new tables, no new columns.
-- Import once on the live database. Safe to re-run. Nothing is deleted or changed in existing business data.
-- Adds permission actions 57 (Lock DSR) and 58 (Unlock DSR), offers them on the DSR menu and grants them to the Premium plan role.
-- Other roles are controlled from Role Permissions.
-- The lock itself uses existing tables: operational_days.status, day_closings, and audit_logs (frozen figures, who, when, why).

INSERT IGNORE INTO `permission_actions` (`id`,`action_name`,`purpose`,`group_id`,`sort_order`,`status`,`created_at`,`updated_at`) VALUES
(57,'Lock DSR','Lock a business day so nothing for that date can be added, edited, deleted or reversed.',3,57,1,NOW(),NOW()),
(58,'Unlock DSR','Unlock a locked business day (newest locked day first) so it can be edited again.',3,58,1,NOW(),NOW());

UPDATE `menus` SET `available_action_ids`=CONCAT(`available_action_ids`,',57,58')
WHERE `menu_path`='dsr.php' AND NOT FIND_IN_SET('57',`available_action_ids`);

UPDATE `role_permissions` rp JOIN `menus` m ON m.id=rp.menu_id AND m.menu_path='dsr.php' JOIN `roles` r ON r.id=rp.role_id AND r.role_name='Premium' AND r.role_type=1
SET rp.`action_ids`=CONCAT(rp.`action_ids`,',57,58')
WHERE NOT FIND_IN_SET('57',rp.`action_ids`);
