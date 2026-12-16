-- Cashier duty permissions (Cashiers On Duty, Shift Closing, Duty History).
-- Import in phpMyAdmin; it is safe to import again (no duplicates, role grants are kept).
-- Order: import this file first, then upload the new code. Existing
-- sql/2026_12_16_credit_cash_given.sql is unrelated and keeps its own order.
--
-- 1) Two new actions: 55 Change Duty Details, 56 Link Transaction.
-- 2) Eight hidden menus under "Cashiers On Duty" (one per closing section + Duty History).
-- 3) Grants those menus to every plan role (Basic/Medium/Premium) that already
--    holds the "Cashiers On Duty" menu. Branch administrators also get every action
--    of these menus in code, including actions added later.
-- Roles you created (for example "cashier") get nothing until you tick the boxes on
-- Administration > Permissions.

START TRANSACTION;

INSERT INTO `permission_actions`
  (`id`, `action_name`, `purpose`, `group_id`, `sort_order`, `status`, `created_by`, `updated_by`, `created_at`, `updated_at`)
VALUES
  (55, 'Change Duty Details', 'Change the cashier, working date or shift of a cashier duty.', 3, 55, 1, NULL, NULL, NOW(), NOW()),
  (56, 'Link Transaction', 'Link an existing transaction to a cashier duty.', 3, 56, 1, NULL, NULL, NOW(), NOW())
ON DUPLICATE KEY UPDATE `id` = `id`;

-- Hidden section menus (show_in_sidebar = 0). Re-importing refreshes name, sort order and actions
-- of these 8 menus only (so an older import is corrected); nothing else is touched.
INSERT INTO `menus`
  (`parent_id`, `menu_name`, `menu_path`, `show_in_sidebar`, `active_menu_id`, `icon`, `menu_image`, `available_action_ids`, `sort_order`, `status`, `created_at`, `updated_at`)
SELECT p.`id`, s.`menu_name`, s.`menu_path`, 0, p.`id`, 'users-round', NULL, s.`actions`, s.`sort_order`, 1, NOW(), NOW()
FROM `menus` p
JOIN (
  SELECT 'Shift Closing - Duty Header'          AS `menu_name`, 'cashier-shift-closing.php?section=header'           AS `menu_path`, '1,3,7,9,10,12,13,55,56' AS `actions`, 31 AS `sort_order`
  UNION ALL SELECT 'Shift Closing - Readings',            'cashier-shift-closing.php?section=readings',         '1,3',       32
  UNION ALL SELECT 'Shift Closing - Cash Handover',       'cashier-shift-closing.php?section=cash-handover',    '1,2,3,4',   33
  UNION ALL SELECT 'Shift Closing - Office Amount Given', 'cashier-shift-closing.php?section=office-given',     '1,2,3,4',   34
  UNION ALL SELECT 'Shift Closing - Advance Returned',    'cashier-shift-closing.php?section=advance-returned', '1,2,3,4',   35
  UNION ALL SELECT 'Shift Closing - Cashier Expenses',    'cashier-shift-closing.php?section=expenses',         '1,2,3,4',   36
  UNION ALL SELECT 'Shift Closing - Payment Tenders',     'cashier-shift-closing.php?section=tenders',          '1,2,3,4',   37
  UNION ALL SELECT 'Duty History',                  'cashier-duty-history.php',                           '1,9,45',    38
) s
WHERE p.`menu_path` = 'cashiers-on-duty.php'
ON DUPLICATE KEY UPDATE
  `menu_name` = VALUES(`menu_name`),
  `sort_order` = VALUES(`sort_order`),
  `available_action_ids` = VALUES(`available_action_ids`),
  `status` = 1;

-- Give the new menus to the plan roles that already own Cashiers On Duty.
INSERT INTO `role_permissions` (`role_id`, `menu_id`, `action_ids`, `status`, `created_at`, `updated_at`)
SELECT rp.`role_id`, m.`id`, m.`available_action_ids`, 1, NOW(), NOW()
FROM `role_permissions` rp
JOIN `roles` r ON r.`id` = rp.`role_id` AND r.`company_id` IS NULL AND r.`role_type` = 1
JOIN `menus` parent ON parent.`id` = rp.`menu_id` AND parent.`menu_path` = 'cashiers-on-duty.php'
JOIN `menus` m ON m.`parent_id` = parent.`id` AND m.`menu_path` IN (
  'cashier-shift-closing.php?section=header',
  'cashier-shift-closing.php?section=readings',
  'cashier-shift-closing.php?section=cash-handover',
  'cashier-shift-closing.php?section=office-given',
  'cashier-shift-closing.php?section=advance-returned',
  'cashier-shift-closing.php?section=expenses',
  'cashier-shift-closing.php?section=tenders',
  'cashier-duty-history.php'
)
WHERE rp.`status` = 1
ON DUPLICATE KEY UPDATE `role_permissions`.`id` = `role_permissions`.`id`;

COMMIT;
