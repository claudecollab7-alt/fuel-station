<?php
/**
 * Fuel Station ERP | Settings > Set Opening Balance > Swiping Machine.
 * One dated, non-negative unsettled EDC receivable baseline per actual terminal.
 * No bank receipts, settlements, or daily totals are created by this configuration.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';
require_once __DIR__.'/edc-ledger-service.php';

function oedc_fail(string $message, int $httpCode = 422): never
{
    throw new RuntimeException($message, $httpCode);
}

function oedc_scope(PDO $db, array $user, bool $forUpdate = false): array
{
    if ((int)($user['role_type'] ?? 0) === 2) oedc_fail('Sign in to an authorized business branch.', 403);
    $branch = (int)($user['branch_id'] ?? 0);
    if ($branch < 1) oedc_fail('No branch is assigned to this login.', 403);
    $sql = 'SELECT b.id, b.company_id FROM branches b JOIN companies c ON c.id = b.company_id
             WHERE b.id = ? AND b.status = 1 AND c.status = 1 LIMIT 1';
    if ($forUpdate) $sql .= ' FOR UPDATE';
    $q = $db->prepare($sql);
    $q->execute([$branch]);
    $result = $q->fetch(PDO::FETCH_ASSOC);
    if (!$result) oedc_fail('Your branch or company is inactive.', 403);
    return [(int)$result['id'], (int)$result['company_id']];
}

function oedc_date(mixed $raw): string
{
    if (!is_string($raw)) oedc_fail('Select the opening balance date.');
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
    if (!$d || $d->format('Y-m-d') !== $raw || $raw < '2000-01-01' || $raw > date('Y-m-d')) {
        oedc_fail('Choose a valid date, not later than today.');
    }
    return $raw;
}

/** Validates DECIMAL without converting the value into a float. */
function oedc_amount(mixed $raw): string
{
    if (!is_string($raw) && !is_int($raw)) oedc_fail('Enter a valid opening due amount.');
    $value = trim((string)$raw);
    if (!preg_match('/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,2})?$/D', $value)) {
        oedc_fail('Due amount must be positive or zero, with at most 14 digits and two decimal places.');
    }
    $parts = explode('.', $value, 2);
    return $parts[0] . '.' . str_pad($parts[1] ?? '', 2, '0');
}

function oedc_rows(PDO $db, int $branch): array
{
    $q = $db->prepare('SELECT id, machine_name, provider_name, terminal_id,
            opening_due_amount, opening_due_date
        FROM swiping_machines WHERE branch_id = ? AND status = 1
        ORDER BY machine_name, id');
    $q->execute([$branch]);
    $rows = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rows[] = [
            'id' => (int)$r['id'],
            'name' => (string)$r['machine_name'],
            'provider' => (string)$r['provider_name'],
            'terminal_id' => (string)$r['terminal_id'],
            'stored_date' => ($r['opening_due_date'] === null ? null : (string)$r['opening_due_date']),
            'amount' => ($r['opening_due_amount'] === null ? null : (string)$r['opening_due_amount'])
        ];
    }
    return $rows;
}

function oedc_revision(array $rows): string
{
    $compact = [];
    foreach ($rows as $r) {
        $compact[] = [$r['id'], $r['name'], $r['provider'], $r['terminal_id'], $r['stored_date'], $r['amount']];
    }
    return hash('sha256', json_encode($compact, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
}

function oedc_handle_error(Throwable $ex, string $context): never
{
    if ($ex instanceof RuntimeException && $ex->getCode() >= 400 && $ex->getCode() < 500) {
        json_error($ex->getMessage(), (int)$ex->getCode());
    }
    if ($ex instanceof PDOException && $ex->getCode() === '42S22') {
        json_error('EDC opening balance fields are missing. Run sql/34_opening_edc_balance.sql.', 500);
    }
    error_log($context . ': ' . $ex->getMessage());
    json_error('Unable to process EDC opening balances. Check the PHP error log.', 500);
}

$method = request_method();
if ($method === 'GET') {
    $access = require_permission('opening-swiping-machines.php', ACTION_VIEW);
    try {
        $db = db();
        [$branch] = oedc_scope($db, $access['user']);
        $rows = oedc_rows($db, $branch);
        json_success('EDC opening balances loaded.', [
            'machines' => $rows,
            'revision' => oedc_revision($rows),
            'today' => date('Y-m-d'),
            'allowed_actions' => array_values(array_map('intval', $access['actions']))
        ]);
    } catch (Throwable $ex) { oedc_handle_error($ex, 'EDC opening balance GET'); }
}

if ($method !== 'POST') json_error('Method not allowed.', 405);
$access = require_permission('opening-swiping-machines.php', ACTION_UPDATE);
$data = request_data();
if (($data['operation'] ?? '') !== 'save') json_error('Unknown EDC opening operation.', 422);
if (!is_array($data['items'] ?? null) || count($data['items']) > 500) {
    json_error('Invalid EDC opening balances.', 422);
}
if (!is_string($data['revision'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $data['revision'])) {
    json_error('Refresh the EDC balances before saving.', 409);
}
try { $date = oedc_date($data['date'] ?? null); }
catch (RuntimeException $ex) { json_error($ex->getMessage(), (int)$ex->getCode()); }

$db = db();
try {
    $db->beginTransaction();
    [$branch, $company] = oedc_scope($db, $access['user'], true);
    day_lock_guard_range($db,$branch,'2000-01-01','9999-12-31','Changing opening balances while a day is locked');
    $rows = oedc_rows($db, $branch);
    if (!hash_equals(oedc_revision($rows), $data['revision'])) {
        oedc_fail('EDC machines or balances have changed. Refresh and try again.', 409);
    }
    if (count($data['items']) !== count($rows)) oedc_fail('EDC machine list changed. Refresh and retry.', 409);
    $byId = [];
    foreach ($rows as $row) $byId[$row['id']] = $row;
    $seen = []; $changes = [];
    foreach ($data['items'] as $item) {
        if (!is_array($item)) oedc_fail('Invalid opening balance row.');
        $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !isset($byId[$id]) || isset($seen[$id])) oedc_fail('Unknown or duplicate EDC machine.', 409);
        $seen[$id] = true;
        $raw = $item['amount'] ?? null;
        if ($raw === null || (is_string($raw) && trim($raw) === '')) continue; // Blank preserves previous baseline.
        $amount = oedc_amount($raw);
        $old = $byId[$id];
        if ($old['stored_date'] === $date && $old['amount'] !== null &&
            (string)$old['amount'] === $amount) continue;
        el_guard_opening($db,$branch,$company,$old,$date);
        $changes[$id] = ['old' => $old, 'amount' => $amount];
    }
    if ($changes === []) {
        $db->commit();
        json_success('No EDC opening balances changed.', ['updated' => 0]);
    }
    $update = $db->prepare('UPDATE swiping_machines
        SET opening_due_amount = ?, opening_due_date = ?, updated_by = ?, updated_at = NOW()
        WHERE id = ? AND branch_id = ? AND status = 1');
    $oldAudit = []; $newAudit = [];
    foreach ($changes as $id => $change) {
        $update->execute([$change['amount'], $date, (int)$access['user']['id'], $id, $branch]);
        if ($update->rowCount() !== 1) oedc_fail('An EDC machine changed while saving. Refresh and retry.', 409);
        $oldAudit[] = ['machine_id' => $id, 'date' => $change['old']['stored_date'], 'amount' => $change['old']['amount']];
        $newAudit[] = ['machine_id' => $id, 'date' => $date, 'amount' => $change['amount']];
    }
    audit_log((int)$access['user']['id'], ACTION_UPDATE, [
        'company_id' => $company, 'branch_id' => $branch,
        'menu_id' => (int)$access['menu']['id'],
        'old_data' => ['edc_opening_due' => $oldAudit],
        'new_data' => ['edc_opening_due' => $newAudit]
    ]);
    $db->commit();
    json_success(count($changes) . ' EDC opening balance(s) saved.', ['updated' => count($changes)]);
} catch (Throwable $ex) {
    if ($db->inTransaction()) $db->rollBack();
    oedc_handle_error($ex, 'EDC opening balance save');
}
