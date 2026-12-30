<?php
/** Fuel Station ERP | Loans > Loan Payment History: read and audited reversal. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function lph_fail(string $message, int $status = 422): never
{
    throw new RuntimeException($message, $status);
}
function lph_date($value): string
{
    if (!is_string($value) || strlen($value) !== 10) lph_fail('Select a valid date.');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) lph_fail('Select a valid date.');
    return $value;
}
function lph_branch(PDO $db, array $user): array
{
    if ((int)($user['role_type'] ?? 0) === 2) lph_fail('A business-branch login is required.', 403);
    $branch = (int)($user['branch_id'] ?? 0);
    if ($branch < 1) lph_fail('No business branch is assigned.', 403);
    $query = $db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id = b.company_id WHERE b.id = ? AND b.status = 1 AND c.status = 1');
    $query->execute([$branch]);
    $company = (int)$query->fetchColumn();
    if ($company < 1) lph_fail('The business branch is inactive.', 403);
    return [$branch, $company];
}
function lph_open_day(PDO $db, int $branch): array
{
    $query = $db->prepare('SELECT id, business_date FROM operational_days WHERE branch_id = ? AND status = 1 ORDER BY business_date DESC, id DESC LIMIT 1 FOR UPDATE');
    $query->execute([$branch]);
    $day = $query->fetch(PDO::FETCH_ASSOC);
    if (!$day) lph_fail('Open the operational day before reversing a loan payment.', 409);
    return $day;
}
function lph_log(PDO $db, int $company, int $branch, int $userId, int $paymentId, array $before, array $after): void
{
    $q = $db->prepare("SELECT id FROM menus WHERE menu_path = 'loan-payments.php' LIMIT 1");
    $q->execute();
    $menuId = (int)$q->fetchColumn();
    $q = $db->prepare('INSERT INTO audit_logs(company_id, branch_id, user_id, menu_id, action_id, record_id, old_data, new_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
    $q->execute([
        $company, $branch, $userId, $menuId ?: null, ACTION_REVERSE, $paymentId,
        json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        json_encode($after, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ]);
}

try {
    $method = request_method();
    $input = $method === 'POST' ? request_data() : [];
    $operation = $method === 'POST' ? (string)($input['operation'] ?? '') : (string)($_GET['view'] ?? 'list');
    $action = ($method === 'POST' && $operation === 'reverse_payment') ? ACTION_REVERSE : ACTION_VIEW;
    $access = require_permission('loan-payments.php', $action);
    $db = db();
    [$branch, $company] = lph_branch($db, $access['user']);
    $actor = (int)$access['user']['id'];

    if ($method === 'GET') {
        if ($operation !== 'list') lph_fail('Unknown request.', 404);
        $from = lph_date($_GET['from'] ?? '');
        $to = lph_date($_GET['to'] ?? '');
        if ($from > $to) lph_fail('Start Date cannot be later than End Date.');
        // Filter is also encrypted; numeric party IDs never need to appear in the URL.
        $reference = $_GET['ref'] ?? '';
        if (!is_string($reference) || strlen($reference) > 512) lph_fail('Invalid loan-party reference.');
        $partyId = 0;
        if ($reference !== '') {
            try { $partyId = decryptReference($reference, 'loan-party'); }
            catch (Throwable $e) { lph_fail('Invalid loan-party reference.'); }
            $check = $db->prepare('SELECT id FROM loan_parties WHERE branch_id = ? AND id = ? LIMIT 1');
            $check->execute([$branch, $partyId]);
            if (!$check->fetchColumn()) lph_fail('Loan party not found in your branch.', 404);
        }
        $q = $db->prepare('SELECT id, party_name FROM loan_parties WHERE branch_id = ? ORDER BY party_name, id LIMIT 5000');
        $q->execute([$branch]);
        $parties = [];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $party) {
            $parties[] = [
                'party_name' => $party['party_name'],
                'ref' => ($partyId === (int)$party['id'] && $reference !== '') ? $reference : encryptReference('loan-party', (int)$party['id']),
            ];
        }
        $sql = "SELECT pay.id, pay.party_id, pay.loan_id, pay.entry_date, pay.amount, pay.reference_no, pay.notes,
                       pay.created_at, loan.entry_date AS loan_date, loan.direction AS loan_direction,
                       party.party_name, COALESCE(method.method_name, '—') AS method_name
                FROM loan_entries pay
                INNER JOIN loan_entries loan ON loan.id = pay.loan_id
                    AND loan.branch_id = pay.branch_id AND loan.party_id = pay.party_id
                    AND loan.entry_type = 'LOAN'
                INNER JOIN loan_parties party ON party.id = pay.party_id AND party.branch_id = pay.branch_id
                LEFT JOIN payment_methods method ON method.id = pay.payment_method_id
                WHERE pay.branch_id = ? AND pay.entry_type = 'PAYMENT' AND pay.status = 1
                    AND pay.entry_date BETWEEN ? AND ?";
        $params = [$branch, $from, $to];
        if ($partyId > 0) { $sql .= ' AND pay.party_id = ?'; $params[] = $partyId; }
        $sql .= ' ORDER BY pay.entry_date DESC, pay.id DESC LIMIT 5001';
        $q = $db->prepare($sql);
        $q->execute($params);
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) > 5000) lph_fail('Too many payment records. Select a shorter date range.', 409);
        $sumCents = 0;
        foreach ($rows as &$row) {
            $sumCents += erp_calc_cents((float)$row['amount']);
            $row['loan_no'] = 'LN-'.str_replace('-', '', $row['loan_date']).'-'.str_pad((string)$row['loan_id'], 5, '0', STR_PAD_LEFT);
            $row['party_ref'] = encryptReference('loan-party', (int)$row['party_id']);
            // No account IDs or internal branch IDs are sent in the rows.
            unset($row['party_id'], $row['loan_id'], $row['loan_date']);
        }
        unset($row);
        $q = $db->prepare('SELECT business_date FROM operational_days WHERE branch_id = ? AND status = 1 ORDER BY business_date DESC, id DESC LIMIT 1');
        $q->execute([$branch]);
        $day = $q->fetchColumn();
        json_success('Loan payment history loaded.', [
            'rows' => $rows,
            'parties' => $parties,
            'total_amount' => number_format($sumCents / 100, 2, '.', ''),
            'payment_count' => count($rows),
            'business_date' => $day ?: null,
            'allowed_actions' => $access['actions'],
        ]);
    }

    if ($method !== 'POST' || $operation !== 'reverse_payment') lph_fail('Unknown operation.', 405);
    $id = filter_var($input['payment_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false || $id === null) lph_fail('Select a valid loan payment.');
    $reason = trim((string)($input['reason'] ?? ''));
    if (mb_strlen($reason, 'UTF-8') < 3 || mb_strlen($reason, 'UTF-8') > 500) {
        lph_fail('Enter a reversal reason between 3 and 500 characters.');
    }
    $db->beginTransaction();
    try {
        $day = lph_open_day($db, $branch);
        $q = $db->prepare("SELECT p.id, p.party_id, p.loan_id, p.entry_date, p.amount, p.reference_no, p.notes,
                                  p.status, loan.status AS loan_status, loan.entry_type AS parent_type
                           FROM loan_entries p
                           JOIN loan_entries loan ON loan.id = p.loan_id AND loan.branch_id = p.branch_id
                                AND loan.party_id = p.party_id
                           WHERE p.branch_id = ? AND p.id = ? AND p.entry_type = 'PAYMENT' LIMIT 1 FOR UPDATE");
        $q->execute([$branch, $id]);
        $payment = $q->fetch(PDO::FETCH_ASSOC);
        if (!$payment || (int)$payment['status'] !== 1) lph_fail('Payment already reversed or not found. Reload the report.', 409);
        if ($payment['parent_type'] !== 'LOAN' || (int)$payment['loan_status'] !== 1) {
            lph_fail('The original loan is inactive. This payment cannot be reversed.', 409);
        }
        day_lock_guard($db, $branch, (string)$payment['entry_date'], 'Reversing this loan payment');
        // This existing ERP uses reversible entries (status = 2) and one open business day.
        // Retain the original payment and record who reversed it; never hard-delete money movements.
        $q = $db->prepare("UPDATE loan_entries SET status = 2, reversed_by = ?, reversed_at = NOW()
                           WHERE branch_id = ? AND id = ? AND entry_type = 'PAYMENT' AND status = 1");
        $q->execute([$actor, $branch, $id]);
        if ($q->rowCount() !== 1) lph_fail('The payment changed during this operation. Reload and try again.', 409);
        lph_log($db, $company, $branch, $actor, (int)$id,
            ['status' => 1, 'loan_id' => $payment['loan_id'], 'amount' => $payment['amount'], 'payment_date' => $payment['entry_date']],
            ['status' => 2, 'reason' => $reason, 'reversed_on_business_date' => $day['business_date']]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    json_success('Loan payment reversed. The original record remains in history.');
} catch (PDOException $e) {
    error_log('Loan Payment History SQL: ' . $e->getMessage());
    json_error('Unable to load loan payments. Check the database migration and server error logs.', 500);
} catch (RuntimeException $e) {
    $status = (int)$e->getCode();
    json_error($e->getMessage(), $status >= 400 && $status <= 499 ? $status : 422);
}
