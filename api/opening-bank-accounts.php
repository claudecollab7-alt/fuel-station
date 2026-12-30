<?php
/** Fuel Station ERP | Settings > Set Opening Balance > Bank Account.
 * One dated baseline per bank; do not create receipts, deposits, or ledger transactions.
 * Real accounts: existing bank_accounts.opening_balance / opening_balance_date.
 * Bank-name-only masters: existing branch app_settings (no invented account numbers).
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';
require_once __DIR__ . '/bank-ledger-service.php';

const OBA_KEY = 'opening_bank_master_balances_v1';
const OBA_MASTER_KEY = 'bunk_bank_master_v1';

function oba_fail(string $message, int $status = 422): never {
    throw new RuntimeException($message, $status);
}
function oba_scope(PDO $db, array $user, bool $lock = false): array {
    if ((int)($user['role_type'] ?? 0) === 2) oba_fail('A business branch login is required.', 403);
    $branch = (int)($user['branch_id'] ?? 0);
    if ($branch <= 0) oba_fail('No branch is selected for your account.', 403);
    $q = $db->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id
       WHERE b.id=? AND b.status=1 AND c.status=1 LIMIT 1' . ($lock ? ' FOR UPDATE' : ''));
    $q->execute([$branch]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    if (!$row) oba_fail('Your branch or company is inactive.', 403);
    return [(int)$row['id'], (int)$row['company_id']];
}
function oba_date(mixed $date): string {
    if (!is_string($date)) oba_fail('Select an opening balance date.');
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date || $date < '2000-01-01' || $date > date('Y-m-d')) {
        oba_fail('Choose a valid opening balance date, not later than today.');
    }
    return $date;
}
/** Return signed DECIMAL(18,2) text without binary float conversion. */
function oba_signed(mixed $raw, mixed $side): string {
    if (!is_string($raw) && !is_int($raw)) oba_fail('Enter a valid opening balance amount.');
    $v = trim((string)$raw);
    if (!preg_match('/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,2})?$/D', $v)) {
        oba_fail('Opening balance must be non-negative, at most 14 digits, with up to two decimals.');
    }
    if (!is_string($side) || !in_array($side, ['debit', 'credit'], true)) {
        oba_fail('Choose Debit (+) or Credit (-).');
    }
    $parts = explode('.', $v, 2);
    $canonical = $parts[0] . '.' . str_pad($parts[1] ?? '', 2, '0');
    if ($canonical === '0.00') return '0.00';
    return ($side === 'credit' ? '-' : '') . $canonical;
}
function oba_setting(PDO $db, int $branch, string $key): ?string {
    $s = $db->prepare('SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key=? ORDER BY id DESC LIMIT 1');
    $s->execute([$branch, $key]);
    $v = $s->fetchColumn();
    return $v === false ? null : (string)$v;
}
function oba_master(PDO $db, int $branch): array {
    $raw = oba_setting($db, $branch, OBA_MASTER_KEY);
    if ($raw === null) return [];
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) oba_fail('Bank master configuration is invalid.', 500);
    $rows = []; $seen = [];
    foreach ($decoded as $item) {
        if (!is_array($item) || (int)($item['status'] ?? 1) !== 1) continue;
        $id = (string)($item['id'] ?? '');
        $name = trim((string)($item['name'] ?? ''));
        if (!preg_match('/^[a-f0-9]{16}$/D', $id) || $name === '' || isset($seen[$id])) continue;
        $seen[$id] = true;
        $rows[] = ['id'=>$id, 'name'=>$name,
            'account_type'=>(string)($item['account_type'] ?? 'Current'),
            'real_id'=>(int)($item['bank_account_id'] ?? 0)];
    }
    return $rows;
}
/** For bank-name-only masters, maintain one dated baseline (not a payment ledger). */
function oba_virtual_openings(PDO $db, int $branch): array {
    $raw = oba_setting($db, $branch, OBA_KEY);
    if ($raw === null) return [];
    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || !is_array($decoded['balances'] ?? null)) {
        oba_fail('Bank opening balance configuration is invalid. Contact an administrator.', 500);
    }
    return $decoded['balances'];
}
function oba_real_accounts(PDO $db, int $branch): array {
    $q = $db->prepare('SELECT id, bank_name, account_number, account_type, status,
        opening_balance, opening_balance_date FROM bank_accounts WHERE branch_id=? ORDER BY bank_name,id');
    $q->execute([$branch]);
    $accounts = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $accounts[(int)$r['id']] = $r;
    return $accounts;
}
/** Produces one visible row per active bank master, and real accounts not in the master. */
function oba_rows(PDO $db, int $branch): array {
    $master = oba_master($db, $branch);
    $virtual = oba_virtual_openings($db, $branch);
    $accounts = oba_real_accounts($db, $branch);
    $linked = []; $rows = [];
    foreach ($master as $item) {
        $rid = $item['real_id'];
        if ($rid > 0) {
            if (!isset($accounts[$rid])) {
                oba_fail('A configured bank points to a missing account. Check Bank Accounts setup.', 409);
            }
            $linked[$rid] = true;
            if ((int)$accounts[$rid]['status'] !== 1) continue;
            $real = $accounts[$rid];
            $hasReal = !empty($real['opening_balance_date']);
            $fallback = $virtual[$item['id']] ?? null;
            $fromVirtual = !$hasReal && is_array($fallback);
            $amount = $hasReal ? (string)$real['opening_balance'] : ($fromVirtual ? (string)($fallback['amount'] ?? '0.00') : null);
            $date = $hasReal ? (string)$real['opening_balance_date'] : ($fromVirtual ? (string)($fallback['date'] ?? '') : null);
        } else {
            $stored = $virtual[$item['id']] ?? null;
            $amount = is_array($stored) ? (string)($stored['amount'] ?? '0.00') : null;
            $date = is_array($stored) ? (string)($stored['date'] ?? '') : null;
            $fromVirtual = false;
        }
        $rows[] = ['key'=>'master:'.$item['id'], 'name'=>$item['name'],
            'account_type'=>$item['account_type'], 'account_id'=>$rid ?: null,
            'stored_date'=>$date ?: null, 'signed_amount'=>$amount,
            'pending_migration'=>$fromVirtual];
    }
    foreach ($accounts as $id => $account) {
        if (isset($linked[$id]) || (int)$account['status'] !== 1) continue;
        $rows[] = ['key'=>'account:'.$id, 'name'=>(string)$account['bank_name'],
            'account_type'=>ucfirst(strtolower((string)$account['account_type'])),
            'account_id'=>$id,
            'stored_date'=>!empty($account['opening_balance_date']) ? (string)$account['opening_balance_date'] : null,
            'signed_amount'=>!empty($account['opening_balance_date']) ? (string)$account['opening_balance'] : null,
            'pending_migration'=>false];
    }
    return $rows;
}
function oba_revision(array $rows): string {
    $compact = [];
    foreach ($rows as $r) {
        $compact[] = [$r['key'], $r['name'], $r['account_type'], $r['account_id'], $r['stored_date'], $r['signed_amount']];
    }
    return hash('sha256', json_encode($compact, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
}
function oba_save_virtual(PDO $db, int $branch, int $actor, array $balances): void {
    $json = json_encode(['version'=>1, 'balances'=>$balances], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $q = $db->prepare("INSERT INTO app_settings (branch_id,setting_key,setting_value,description,updated_by)
         VALUES (?, ?, ?, 'One dated opening baseline per bank-name-only master; real accounts use bank_accounts.', ?)
         ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value), updated_by=VALUES(updated_by), updated_at=NOW()");
    $q->execute([$branch, OBA_KEY, $json, $actor]);
}

$method = request_method();
if ($method === 'GET') {
    $access = require_permission('opening-bank-accounts.php', ACTION_VIEW);
    try {
        $db = db(); [$branch] = oba_scope($db, $access['user']);
        $rows = oba_rows($db, $branch);
        json_success('Bank opening balances loaded.', [
            'banks'=>$rows, 'revision'=>oba_revision($rows),
            'today'=>date('Y-m-d'),
            'allowed_actions'=>array_values(array_map('intval', $access['actions']))
        ]);
    } catch (Throwable $ex) {
        if ($ex instanceof RuntimeException && $ex->getCode() >= 400 && $ex->getCode() < 500) json_error($ex->getMessage(), (int)$ex->getCode());
        error_log('Bank opening balance GET: ' . $ex->getMessage());
        json_error('Unable to load bank opening balances. Review PHP error logs.', 500);
    }
}
if ($method !== 'POST') json_error('Method not allowed.', 405);
$access = require_permission('opening-bank-accounts.php', ACTION_UPDATE);
$data = request_data();
if (($data['operation'] ?? '') !== 'save') json_error('Unknown bank opening balance operation.', 422);
if (!is_array($data['items'] ?? null) || count($data['items']) > 500) json_error('Invalid bank balances submitted.', 422);
if (!is_string($data['revision'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $data['revision'])) {
    json_error('Refresh the page before updating bank balances.', 409);
}
try { $date = oba_date($data['date'] ?? null); }
catch (RuntimeException $ex) { json_error($ex->getMessage(), (int)$ex->getCode()); }
$db = db();
try {
    $db->beginTransaction();
    [$branch, $company] = oba_scope($db, $access['user'], true);
    day_lock_guard_range($db,$branch,'2000-01-01','9999-12-31','Changing opening balances while a day is locked');
    $rows = oba_rows($db, $branch);
    if (!hash_equals(oba_revision($rows), $data['revision'])) {
        oba_fail('Bank setup or balances changed. Refresh and try again.', 409);
    }
    $byKey = [];
    foreach ($rows as $row) $byKey[$row['key']] = $row;
    if (count($data['items']) !== count($rows)) oba_fail('Bank list changed; refresh and retry.', 409);
    $seen = [];
    $proposed = [];
    foreach ($data['items'] as $item) {
        if (!is_array($item)) oba_fail('Invalid bank opening balance row.');
        $key = $item['key'] ?? null;
        if (!is_string($key) || !isset($byKey[$key]) || isset($seen[$key])) oba_fail('Invalid or duplicated bank row.', 409);
        $seen[$key] = true;
        $raw = $item['amount'] ?? null;
        if ($raw === null || (is_string($raw) && trim($raw) === '')) continue; // Blank = leave unchanged.
        $signed = oba_signed($raw, $item['side'] ?? null);
        $previous = $byKey[$key];
        if ($previous['stored_date'] === $date && $previous['signed_amount'] !== null &&
            (string)$previous['signed_amount'] === $signed && !$previous['pending_migration']) continue;
        $proposed[$key] = ['row'=>$previous, 'amount'=>$signed, 'date'=>$date];
    }
    if ($proposed === []) {
        $db->commit();
        json_success('No opening balances changed.', ['updated'=>0]);
    }
    foreach ($proposed as $change) bl_guard_opening($db, $branch, $change['row'], $date);
    $virtual = oba_virtual_openings($db, $branch);
    $updateAccount = $db->prepare('UPDATE bank_accounts SET opening_balance=?,opening_balance_date=?,updated_by=?,updated_at=NOW()
       WHERE id=? AND branch_id=? AND status=1');
    $virtualChanged = false;
    $auditOld = []; $auditNew = [];
    foreach ($proposed as $key => $change) {
        $row = $change['row'];
        $auditOld[] = ['bank'=>$row['name'], 'key'=>$key, 'date'=>$row['stored_date'], 'amount'=>$row['signed_amount']];
        if ($row['account_id']) {
            $updateAccount->execute([$change['amount'],$date,(int)$access['user']['id'],(int)$row['account_id'],$branch]);
            if ($updateAccount->rowCount() < 1) oba_fail('Bank account was changed or deactivated. Refresh and retry.', 409);
            if (str_starts_with($key,'master:')) {
                $masterId = substr($key, 7);
                if (array_key_exists($masterId,$virtual)) { unset($virtual[$masterId]); $virtualChanged = true; }
            }
        } else {
            $masterId = substr($key, 7);
            $virtual[$masterId] = ['date'=>$date, 'amount'=>$change['amount']];
            $virtualChanged = true;
        }
        $auditNew[] = ['bank'=>$row['name'], 'key'=>$key, 'date'=>$date, 'amount'=>$change['amount']];
    }
    if ($virtualChanged) oba_save_virtual($db, $branch, (int)$access['user']['id'], $virtual);
    audit_log((int)$access['user']['id'], ACTION_UPDATE, [
        'company_id'=>$company,'branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],
        'old_data'=>['openings'=>$auditOld], 'new_data'=>['openings'=>$auditNew]
    ]);
    $db->commit();
    json_success(count($proposed).' bank opening balance(s) updated.', ['updated'=>count($proposed)]);
} catch (Throwable $ex) {
    if ($db->inTransaction()) $db->rollBack();
    if ($ex instanceof RuntimeException && $ex->getCode() >= 400 && $ex->getCode() < 500) json_error($ex->getMessage(), (int)$ex->getCode());
    error_log('Bank opening balance save: '.$ex->getMessage());
    json_error('Unable to save bank opening balances. Check the PHP error log.', 500);
}
