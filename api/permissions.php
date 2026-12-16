<?php
declare(strict_types=1);

// The shared permission library is loaded by bootstrap; this file is the API.
require_once dirname(__DIR__) . '/include/bootstrap.php';

function rp_reference($value): int
{
    if (!is_string($value) || trim($value) === '') {
        json_error('Select a role. The encrypted role reference is missing.', 422);
    }
    try {
        return decryptReference(trim($value), 'role');
    } catch (Throwable $e) {
        json_error('Invalid or expired role reference. Reopen the role from Role List.', 422);
    }
    return 0;
}

function rp_target(PDO $pdo, array $user, int $id, bool $lock = false): array
{
    $stmt = $pdo->prepare('SELECT id, company_id, role_name, role_type, status FROM roles WHERE id = :id' . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([':id' => $id]);
    $role = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$role) json_error('Role not found. Refresh Role List.', 404);
    $type = (int)$role['role_type'];
    if ((int)$user['role_type'] === 2) {
        if ($role['company_id'] !== null || !in_array($type, [1, 2], true)) {
            json_error('Platform users can manage only platform roles and subscription plans.', 403);
        }
    } else {
        $ownTenantRole = $type === 3 && (int)($user['company_id'] ?? 0) > 0 && (int)$role['company_id'] === (int)$user['company_id'];
        $ownPlan = $type === 1 && $role['company_id'] === null && $id === (int)($user['branch_plan_role_id'] ?? 0);
        if (!$ownTenantRole && !$ownPlan) json_error('This role is outside your authorized business or plan.', 403);
    }
    return $role;
}

function rp_is_owner(array $user): bool
{
    return (int)$user['role_type'] === 2 && ($user['role_name'] ?? '') === 'Platform Owner' && $user['company_id'] === null;
}

function rp_lock_reason(array $user, array $role): string
{
    if ((int)$role['role_type'] === 2 && $role['role_name'] === 'Platform Owner') return 'Platform Owner permissions are protected.';
    if ((int)$role['id'] === (int)$user['role_id']) return 'Your currently logged-in role is protected.';
    if ((int)$user['role_type'] !== 2 && (int)$role['role_type'] !== 3) return 'Subscription plan permissions are read-only for branch users.';
    return '';
}

function rp_snapshot(PDO $pdo, array $user, array $role, bool $lock = false): array
{
    $stmt = $pdo->prepare('SELECT menu_id, action_ids, status FROM role_permissions WHERE role_id = :id ORDER BY menu_id' . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([':id' => (int)$role['id']]);
    $saved = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $saved[(int)$row['menu_id']] = ['ids' => normalize_csv_ids($row['action_ids']), 'status' => (int)$row['status']];
    }
    $active = active_action_ids();
    $menus = [];
    $platform = (int)$user['role_type'] === 2;
    $owner = rp_is_owner($user);
    foreach ($pdo->query('SELECT id, parent_id, menu_name, menu_path, available_action_ids FROM menus WHERE status = 1 ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC) as $menu) {
        $id = (int)$menu['id'];
        $available = array_values(array_intersect(normalize_csv_ids($menu['available_action_ids']), $active));
        if ((int)$role['role_type'] === 1 && $menu['menu_path'] === 'actions.php') continue; // platform-only action master
        if (!$platform && (int)$role['role_type'] === 3 && !tenant_role_menu_is_grantable($menu)) continue;
        if (!$owner) {
            // A delegated administrator cannot grant permissions beyond their own effective access.
            $available = array_values(array_intersect($available, effective_actions_for_menu($user, $menu)));
        }
        if (!$available) continue;
        $selected = (($saved[$id]['status'] ?? 0) === 1) ? $saved[$id]['ids'] : [];
        $menus[$id] = [
            'id' => $id, 'menu_name' => $menu['menu_name'], 'menu_path' => $menu['menu_path'],
            'available_action_ids' => $available,
            'selected_action_ids' => array_values(array_intersect($selected, $available)),
        ];
    }
    // Keep the cashier duty section menus together, directly under Cashiers On Duty,
    // instead of scattering them by sort order among unrelated pages.
    $dutyParent = null;
    $dutyChildren = [];
    foreach ($menus as $menuId => $row) {
        if ($row['menu_path'] === DUTY_MENU_ON_DUTY) $dutyParent = $menuId;
        elseif (in_array($row['menu_path'], duty_admin_menu_paths(), true)) $dutyChildren[$menuId] = $row;
    }
    if ($dutyParent !== null && $dutyChildren) {
        $ordered = [];
        foreach ($menus as $menuId => $row) {
            if (isset($dutyChildren[$menuId])) continue;
            $ordered[$menuId] = $row;
            if ($menuId === $dutyParent) {
                foreach ($dutyChildren as $childId => $child) $ordered[$childId] = $child;
            }
        }
        $menus = $ordered;
    }
    // Include the full persisted permission snapshot, including hidden grants, in the revision.
    $revision = hash('sha256', json_encode([$role, $saved, $menus], JSON_THROW_ON_ERROR));
    return ['saved' => $saved, 'menus' => $menus, 'revision' => $revision];
}

function rp_requested(array $data, array $menus): array
{
    if (!isset($data['permissions']) || !is_array($data['permissions'])) json_error('Permission list is missing. Reload the page.', 422);
    $requested = [];
    foreach ($data['permissions'] as $row) {
        if (!is_array($row) || !isset($row['menu_id'], $row['action_ids']) || !is_array($row['action_ids'])) json_error('Invalid permission row.', 422);
        $id = positive_id($row['menu_id'], 'menu_id');
        if (!isset($menus[$id]) || isset($requested[$id])) json_error('Unknown, restricted or duplicate menu: #' . $id . '.', 422);
        $ids = [];
        foreach ($row['action_ids'] as $action) {
            if ((!is_int($action) && !is_string($action)) || !preg_match('/^\d+$/D', (string)$action) || (int)$action < 1 || (int)$action > 65535) json_error('Invalid action ID for ' . $menus[$id]['menu_name'] . '.', 422);
            $ids[] = (int)$action;
        }
        $ids = normalize_csv_ids($ids);
        if (array_diff($ids, $menus[$id]['available_action_ids'])) json_error('Action not available for ' . $menus[$id]['menu_name'] . '. Reload permissions.', 422);
        $requested[$id] = $ids;
    }
    // Every displayed row must be submitted, even rows with no selected actions.
    if (count($requested) !== count($menus)) json_error('Incomplete permission list. Reload the page before saving.', 409);
    return $requested;
}

$pdo = null;
try {
    $method = request_method();
    if (!in_array($method, ['GET', 'PUT'], true)) json_error('Method not allowed. Use GET or PUT.', 405);
    $access = require_permission('permission-form.php', $method === 'GET' ? ACTION_VIEW : ACTION_MANAGE_PERMISSIONS);
    $user = $access['user'];
    $pdo = db();
    $data = $method === 'PUT' ? request_data() : $_GET;
    $id = rp_reference($data['ref'] ?? null);
    if ($method === 'PUT') $pdo->beginTransaction();
    $role = rp_target($pdo, $user, $id, $method === 'PUT');
    $lockReason = rp_lock_reason($user, $role);
    if ($method === 'PUT' && $lockReason !== '') json_error($lockReason, 403);
    $snapshot = rp_snapshot($pdo, $user, $role, $method === 'PUT');
    if ($method === 'GET') {
        json_success('Permissions loaded.', [
            'role' => $role, 'menus' => array_values($snapshot['menus']),
            'actions' => permission_actions_list(true), 'allowed_actions' => $access['actions'],
            'target_locked' => $lockReason !== '', 'lock_reason' => $lockReason,
            'revision' => $snapshot['revision'],
        ]);
    }
    if (!is_string($data['revision'] ?? null) || !hash_equals($snapshot['revision'], $data['revision'])) {
        json_error('Permissions changed since the page was loaded. Reload and review before saving.', 409);
    }
    $requested = rp_requested($data, $snapshot['menus']);
    $changes = [];
    foreach ($requested as $menuId => $ids) {
        $menu = $snapshot['menus'][$menuId];
        if ($ids === $menu['selected_action_ids']) continue;
        $existing = $snapshot['saved'][$menuId] ?? ['ids' => [], 'status' => 0];
        $old = $existing['status'] === 1 ? $existing['ids'] : [];
        // Do not erase actions outside the displayed/delegated permission scope.
        $hidden = array_values(array_diff($old, $menu['available_action_ids']));
        $next = normalize_csv_ids(array_merge($hidden, $ids));
        if ($next && !in_array(ACTION_VIEW, $next, true) && in_array(ACTION_VIEW, $menu['available_action_ids'], true)) {
            json_error('View permission is required when other actions remain selected for ' . $menu['menu_name'] . '.', 422);
        }
        if (strlen(csv_ids($next)) > 1000) json_error('Too many actions for ' . $menu['menu_name'] . '.', 422);
        $changes[$menuId] = ['old' => $old, 'new' => $next];
    }
    $upsert = $pdo->prepare('INSERT INTO role_permissions (role_id, menu_id, action_ids, status, created_at, updated_at) VALUES (:role_id, :menu_id, :actions, 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE action_ids = VALUES(action_ids), status = 1, updated_at = NOW()');
    $remove = $pdo->prepare('DELETE FROM role_permissions WHERE role_id = :role_id AND menu_id = :menu_id');
    foreach ($changes as $menuId => $change) {
        $params = [':role_id' => $id, ':menu_id' => $menuId];
        if (!$change['new']) $remove->execute($params);
        else $upsert->execute($params + [':actions' => csv_ids($change['new'])]);
    }
    if ($changes) {
        // Write the audit row within the same transaction; a failed audit rolls back changes.
        $audit = $pdo->prepare('INSERT INTO audit_logs (company_id, branch_id, user_id, menu_id, action_id, record_id, old_data, new_data, ip_address, created_at) VALUES (:company, :branch, :user, :menu, :action, :record, :old, :new, :ip, NOW())');
        $before = $after = [];
        foreach ($changes as $menuId => $change) { $before[$menuId] = $change['old']; $after[$menuId] = $change['new']; }
        $audit->execute([':company' => $role['company_id'], ':branch' => $user['branch_id'] ?? null, ':user' => (int)$user['id'], ':menu' => (int)$access['menu']['id'], ':action' => ACTION_MANAGE_PERMISSIONS, ':record' => $id, ':old' => json_encode(['permissions' => $before], JSON_THROW_ON_ERROR), ':new' => json_encode(['permissions' => $after], JSON_THROW_ON_ERROR), ':ip' => request_ip()]);
    }
    $pdo->commit();
    json_success($changes ? 'Role permissions updated successfully.' : 'Permissions are already up to date.', ['changed_menus' => count($changes)]);
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Role Permissions API: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    json_error('Role Permissions API could not complete the request. Check the PHP error log (Role Permissions API).', 500);
}
