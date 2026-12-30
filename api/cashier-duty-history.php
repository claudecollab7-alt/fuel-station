<?php
/** Fuel Station ERP - Read-only, branch-scoped cashier duty history. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

$access = require_permission('cashiers-on-duty.php', ACTION_VIEW_HISTORY);

try {
    if (request_method() !== 'GET') {
        json_error('Only GET is supported.', 405);
    }
    $db = db();
    $user = $access['user'];
    if ((int)($user['role_type'] ?? 0) === 2 || (int)($user['branch_id'] ?? 0) < 1) {
        json_error('Select an active branch account.', 403);
    }
    $branchId = (int)$user['branch_id'];
    $check = $db->prepare('SELECT b.id,b.company_id,b.branch_name,c.company_name FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1 LIMIT 1');
    $check->execute([$branchId]);
    $branch = $check->fetch(PDO::FETCH_ASSOC);
    if (!$branch) json_error('This branch is inactive.', 403);
    $companyId = (int)$branch['company_id'];

    $op = (string)($_GET['operation'] ?? 'calendar');
    $validDate = static function (string $date): string {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) json_error('Invalid duty date.', 422);
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date || $date < '2000-01-01' || $date > '2100-12-31') json_error('Invalid duty date.', 422);
        return $date;
    };
    $validMonth = static function (string $month): string {
        if (!preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/D', $month) || $month < '2000-01' || $month > '2100-12') json_error('Invalid calendar month.', 422);
        return $month;
    };

    if ($op === 'calendar') {
        $today = (new DateTimeImmutable('now', new DateTimeZone((string)env_value('APP_TIMEZONE', 'Asia/Kolkata'))))->format('Y-m-d');
        $date = $validDate((string)($_GET['date'] ?? $today));
        $month = $validMonth((string)($_GET['month'] ?? substr($date, 0, 7)));
        $monthStart = $month . '-01';
        $monthEnd = (new DateTimeImmutable($monthStart))->modify('+1 month')->format('Y-m-d');

        $query = $db->prepare('SELECT od.business_date, COUNT(*) AS duty_count,
                      SUM(CASE WHEN es.status=2 THEN 1 ELSE 0 END) AS completed_count
                 FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id
                WHERE od.branch_id=? AND od.business_date>=? AND od.business_date<? AND es.status IN (1,2,3)
                GROUP BY od.business_date ORDER BY od.business_date');
        $query->execute([$branchId, $monthStart, $monthEnd]);
        $marked = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $marked[(string)$row['business_date']] = [
                'count' => (int)$row['duty_count'],
                'completed' => (int)$row['completed_count'],
            ];
        }

        $shifts = $db->prepare('SELECT id,shift_name FROM work_shifts WHERE branch_id=? AND status=1 ORDER BY start_time,id');
        $shifts->execute([$branchId]);
        $shiftList = array_map(static fn(array $r): array => ['id'=>(int)$r['id'], 'name'=>(string)$r['shift_name']], $shifts->fetchAll(PDO::FETCH_ASSOC));

        $query = $db->prepare('SELECT es.id, es.employee_id, es.work_shift_id, es.started_at, es.ended_at, es.status,
                 e.name AS cashier, e.mobile, ws.shift_name,
                 cc.status AS closing_status, cc.expected_amount, cc.declared_amount, cc.difference_amount, cc.closed_at, cc.closing_json
            FROM employee_shifts es
            JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=?
            JOIN employees e ON e.id=es.employee_id AND e.branch_id=?
            JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=?
            LEFT JOIN cashier_shift_closings cc ON cc.shift_id=es.id AND cc.status=2
            WHERE od.business_date=? AND es.status IN (1,2,3)
            ORDER BY ws.start_time, ws.id, es.started_at, es.id');
        $query->execute([$branchId, $branchId, $branchId, $date]);
        $records = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $finished = (int)$r['status'] === 2;
            $hasFinal = $finished && (int)($r['closing_status'] ?? 0) === 2;
            // Saved figures only: finalized duties keep exactly what they saved; others show no totals.
            $snap = $hasFinal ? json_decode((string)($r['closing_json'] ?? ''), true) : null;
            $sumFuel = is_array($snap['summary']['fuel'] ?? null) ? $snap['summary']['fuel'] : [];
            $sumMoney = is_array($snap['summary']['financial'] ?? null) ? $snap['summary']['financial'] : [];
            $pick = static fn(array $a, string $k): ?float => $hasFinal && isset($a[$k]) && is_numeric($a[$k]) ? (float)$a[$k] : null;
            $records[] = [
                'ref' => encryptReference('employee-shift', (int)$r['id']),
                'work_shift_id' => (int)$r['work_shift_id'],
                'shift' => (string)$r['shift_name'],
                'cashier' => (string)$r['cashier'],
                'mobile' => (string)($r['mobile'] ?? ''),
                'started_at' => (string)$r['started_at'],
                'ended_at' => $r['ended_at'] === null ? null : (string)$r['ended_at'],
                'status' => (int)$r['status'] === 3 ? 'Cancelled' : ($finished ? 'Completed' : 'On Duty'),
                'finalized' => $hasFinal,
                'expected' => $hasFinal ? (float)$r['expected_amount'] : null,
                'declared' => $hasFinal ? (float)$r['declared_amount'] : null,
                'difference' => $hasFinal ? (float)$r['difference_amount'] : null,
                'fuel_sales' => $pick($sumFuel, 'total'),
                'lube_sales' => $pick($sumMoney, 'lube_sales'),
                'credit_issued' => $pick($sumMoney, 'credit_issued'),
                'credit_collections' => $pick($sumMoney, 'credit_collections'),
            ];
        }
        json_success('Duty history loaded.', [
            'today' => $today, 'month' => $month, 'date' => $date,
            'marked' => $marked, 'shifts' => $shiftList, 'records' => $records,
            'allowed_actions' => array_map('intval', $access['actions']),
        ]);
    }
    if ($op === 'details') {
        $ref = (string)($_GET['shift_ref'] ?? '');
        try { $shiftId = decryptReference($ref, 'employee-shift'); } catch (RuntimeException $ex) { json_error('Invalid duty reference.', 422); }
        if ($shiftId <= 0) json_error('Invalid duty reference.', 422);
        $query = $db->prepare('SELECT es.id,es.employee_id,es.started_at,es.ended_at,es.status,od.business_date,
                    e.name AS cashier,e.mobile,ws.shift_name,
                    cc.status AS closing_status,cc.closing_json,cc.expected_amount,cc.declared_amount,
                    cc.difference_amount,cc.notes,cc.closed_at
                FROM employee_shifts es
                JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=?
                JOIN employees e ON e.id=es.employee_id AND e.branch_id=?
                JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=?
                LEFT JOIN cashier_shift_closings cc ON cc.shift_id=es.id
                WHERE es.id=? LIMIT 1');
        $query->execute([$branchId, $branchId, $branchId, $shiftId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if (!$row) json_error('Duty not found for your branch.', 404);
        $query = $db->prepare('SELECT g.gun_code, ft.name AS fuel,
                 ga.opening_meter_value AS opening,ga.closing_meter_value AS closing,
                 ga.started_at,ga.ended_at,ga.id AS assignment_id
            FROM gun_assignments ga
            JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=?
            JOIN fuel_types ft ON ft.id=g.fuel_type_id
            WHERE ga.employee_shift_id=? ORDER BY g.gun_code,ga.id');
        $query->execute([$branchId, $shiftId]);
        $snapshot = json_decode((string)($row['closing_json'] ?? ''), true);
        if (!is_array($snapshot)) $snapshot = [];
        $gunRows = $query->fetchAll(PDO::FETCH_ASSOC);
        $final = (int)$row['status'] === 2 && (int)($row['closing_status'] ?? 0) === 2;
        $fuel = $final && is_array($snapshot['summary']['fuel'] ?? null) ? $snapshot['summary']['fuel'] : [];
        $money = $final && is_array($snapshot['summary']['financial'] ?? null) ? $snapshot['summary']['financial'] : [];
        // Use the finalized calculation snapshot, not current fuel rates or a fresh calculation.
        $savedFuel = [];
        foreach (($fuel['rows'] ?? []) as $line) {
            if (is_array($line) && (int)($line['assignment_id'] ?? 0) > 0) {
                $savedFuel[(int)$line['assignment_id']] = $line;
            }
        }
        $number = static fn($value): ?float => is_numeric($value) && is_finite((float)$value) ? (float)$value : null;
        $guns = [];
        foreach ($gunRows as $g) {
            $assignmentId = (int)$g['assignment_id'];
            $reading = $snapshot['readings'][(string)$assignmentId] ?? [];
            $line = $savedFuel[$assignmentId] ?? [];
            $verified = $final && $line && empty($line['warning']) && $number($line['litres'] ?? null) !== null && $number($line['amount'] ?? null) !== null;
            $guns[] = [
                'name' => (string)$g['gun_code'], 'fuel' => (string)$g['fuel'],
                'opening' => $number($line['opening'] ?? $g['opening']),
                'closing' => $number($line['closing'] ?? $g['closing']),
                'testing' => $number($line['testing'] ?? $reading['testing'] ?? null),
                'sales_qty' => $verified ? $number($line['litres']) : null,
                'sales_amount' => $verified ? $number($line['amount']) : null,
            ];
        }
        // Older snapshots may lack a customer name. Resolve only slips belonging to this duty and branch.
        $creditQ = $db->prepare('SELECT ii.id,ii.issue_no,ig.name AS customer_name,ic.name AS beneficiary_name
            FROM indent_issues ii JOIN gun_assignments ga ON ga.id=ii.assignment_id
            JOIN operational_days od ON od.id=ii.operational_day_id AND od.branch_id=?
            JOIN indent_customers ic ON ic.id=ii.indent_customer_id
            JOIN indent_groups ig ON ig.id=ic.indent_group_id AND ig.branch_id=?
            WHERE ga.employee_shift_id=?');
        $creditQ->execute([$branchId, $branchId, $shiftId]);
        $creditById = []; $creditByRef = [];
        foreach ($creditQ->fetchAll(PDO::FETCH_ASSOC) as $credit) {
            $creditById[(int)$credit['id']] = $credit;
            $creditByRef[(string)$credit['issue_no']][] = $credit;
        }
        $breakdown = []; $creditLines = []; $lubeLines = [];
        if ($final && is_array($snapshot['summary'] ?? null)) {
            $adjust = is_array($money['adjustment_sums'] ?? null) ? $money['adjustment_sums'] : [];
            foreach (($money['credit_issues'] ?? []) as $entry) {
                if (!is_array($entry)) continue;
                $slip = (string)($entry['issue_no'] ?? '');
                $matches = $creditByRef[$slip] ?? [];
                $linked = $creditById[(int)($entry['id'] ?? 0)] ?? (count($matches) === 1 ? $matches[0] : []);
                $name = trim((string)($entry['customer_name'] ?? ''));
                if ($name === '') $name = trim((string)($linked['customer_name'] ?? ''));
                if ($name === '') $name = trim((string)($entry['beneficiary_name'] ?? $linked['beneficiary_name'] ?? ''));
                $creditLines[] = ['ref'=>$slip, 'customer_name'=>$name !== '' ? $name : null,
                    'qty'=>$number($entry['quantity'] ?? null), 'rate'=>$number($entry['rate'] ?? null), 'amount'=>$number($entry['amount'] ?? null)];
            }
            foreach (($money['lube_lines'] ?? []) as $entry) {
                if (!is_array($entry)) continue;
                $lubeLines[] = ['name'=>(string)($entry['product_name'] ?? ''), 'qty'=>(float)($entry['sold_qty'] ?? 0), 'rate'=>(float)($entry['selling_rate'] ?? 0), 'amount'=>(float)($entry['line_total'] ?? 0), 'mode'=>(string)($entry['payment_mode'] ?? '')];
            }
            $breakdown = [
                ['name'=>'Fuel Sales', 'amount'=>(float)($fuel['total'] ?? 0), 'effect'=>1],
                ['name'=>'Lube Sales', 'amount'=>(float)($money['lube_sales'] ?? 0), 'effect'=>1],
                ['name'=>'Credit Sales (excluded from cash)', 'amount'=>-(float)($money['credit_issued'] ?? 0), 'effect'=>-1],
                ['name'=>'Cash Given to credit customers', 'amount'=>-(float)($money['cash_given'] ?? 0), 'effect'=>-1],
                ['name'=>'Credit Collections', 'amount'=>(float)($money['credit_collections'] ?? 0), 'effect'=>1],
                ['name'=>'Office Amount Given', 'amount'=>(float)($adjust['office_given'] ?? 0), 'effect'=>1],
                ['name'=>'Cashier Expenses', 'amount'=>-(float)($adjust['cashier_expense'] ?? 0), 'effect'=>-1],
                ['name'=>'Advance Returned', 'amount'=>-(float)($adjust['advance_returned'] ?? 0), 'effect'=>-1],
                ['name'=>'Net Collection Due (saved)', 'amount'=>$number($row['expected_amount']), 'effect'=>0],
            ];
        }
        // Saved tender details are declarations, not proof of bank/cheque settlement.
        $tenders = [];
        if ($final && is_array($snapshot['tenders'] ?? null)) {
            $methodQ = $db->prepare('SELECT id,method_name FROM payment_methods WHERE company_id=? OR company_id IS NULL');
            $methodQ->execute([$companyId]);
            $methodNames = [];
            foreach ($methodQ->fetchAll(PDO::FETCH_ASSOC) as $m) $methodNames[(string)$m['id']] = (string)$m['method_name'];
            foreach ($snapshot['tenders'] as $id => $amount) {
                if (!isset($methodNames[(string)$id])) continue;
                $tenders[] = ['name'=>$methodNames[(string)$id], 'amount'=>(float)$amount];
            }
        }
        // Cash summary is read from the same finalized snapshot as the duty totals.
        // Older snapshots may not contain denomination data; keep those values unavailable.
        $cashReceived = $final ? $number($money['cash_handovers'] ?? null) : null;
        $cashCounted = $final ? $number($money['cash_counted'] ?? null) : null;
        $cashDenominations = null;
        if ($final && is_array($money['cash_denominations'] ?? null)) {
            $cashDenominations = [];
            foreach ($money['cash_denominations'] as $value => $count) {
                if (is_numeric($value) && (float)$value > 0 && is_numeric($count)
                    && (float)$count > 0 && (float)$count === floor((float)$count)) {
                    $cashDenominations[] = ['value'=>(float)$value, 'count'=>(int)$count];
                }
            }
            usort($cashDenominations, static fn(array $a, array $b): int => $b['value'] <=> $a['value']);
        }
        // Credit payments received during this duty, with the live cheque status. 'counted' says whether the saved
        // closing figures included the receipt (a cheque cleared after closing never changes a closed duty).
        $countedIds = [];
        foreach (($money['sources'] ?? []) as $src) {
            if (is_array($src) && ($src['source_kind'] ?? '') === 'collection') $countedIds[(int)$src['source_id']] = true;
        }
        $collQ = $db->prepare("SELECT c.id,c.receipt_no,c.status,c.received_at,c.amount AS receipt_amount,ig.name AS customer,
                pa.amount AS part_amount,pa.clearing_status,pa.cheque_no,pa.cheque_date,pm.method_code,pm.method_name,
                w.wallet_name,sm.machine_name
            FROM collections c
            LEFT JOIN indent_groups ig ON ig.id=c.indent_group_id
            LEFT JOIN payment_allocations pa ON pa.collection_id=c.id
            LEFT JOIN payment_methods pm ON pm.id=pa.payment_method_id
            LEFT JOIN wallet_accounts w ON w.id=pa.wallet_id
            LEFT JOIN swiping_machines sm ON sm.id=pa.card_machine_id
            WHERE c.branch_id=? AND c.employee_shift_id=? ORDER BY c.id,pa.id");
        $collQ->execute([$branchId, $shiftId]);
        $creditCollections = [];
        foreach ($collQ->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $code = (string)($c['method_code'] ?? '');
            $clear = (int)($c['clearing_status'] ?? 0);
            $cstatus = (int)$c['status'];
            if ($code === 'CHEQUE') {
                $state = $clear === 1 || $cstatus === 3 ? 'Pending' : ($clear === 2 ? 'Cleared' : ($clear === 3 ? 'Bounced' : ($clear === 4 ? 'Reversed' : 'Pending')));
            } else {
                $state = $clear === 4 || $cstatus === 2 ? 'Reversed' : 'Received';
            }
            $detail = [];
            if ($c['wallet_name'] !== null) $detail[] = (string)$c['wallet_name'];
            if ($c['machine_name'] !== null) $detail[] = (string)$c['machine_name'];
            if ($c['cheque_no'] !== null && $c['cheque_no'] !== '') $detail[] = 'Cheque ' . $c['cheque_no'] . ($c['cheque_date'] ? ' dated ' . $c['cheque_date'] : '');
            $creditCollections[] = [
                'receipt' => (string)$c['receipt_no'], 'customer' => (string)($c['customer'] ?? ''),
                'mode' => $code !== '' ? ($code === 'UPI' ? 'Wallet' : (string)$c['method_name']) : 'Cash',
                'detail' => implode(', ', $detail),
                'amount' => (float)($c['part_amount'] ?? $c['receipt_amount']),
                'status' => $state,
                'counted' => $final ? isset($countedIds[(int)$c['id']]) : null,
            ];
        }
        // Another open duty of the same cashier blocks reopening this one; describe it so the page can explain and link to it.
        $openDuty = null;
        if ($final) {
            $oq = $db->prepare('SELECT es.id,es.started_at,od.business_date,ws.shift_name FROM employee_shifts es
                JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=?
                JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=?
                WHERE es.employee_id=? AND es.id<>? AND es.status=1 AND es.ended_at IS NULL ORDER BY es.started_at LIMIT 1');
            $oq->execute([$branchId, $branchId, (int)$row['employee_id'], $shiftId]);
            if ($o = $oq->fetch(PDO::FETCH_ASSOC)) {
                $openDuty = ['id' => (int)$o['id'], 'ref' => encryptReference('employee-shift', (int)$o['id']), 'date' => (string)$o['business_date'], 'shift' => (string)$o['shift_name'], 'started_at' => (string)$o['started_at']];
            }
        }
        json_success('Duty details loaded.', [
            'open_duty' => $openDuty, 'id' => (int)$row['id'],
            'company_name' => (string)$branch['company_name'],
            'branch_name' => (string)$branch['branch_name'],
            'cash_counted' => $cashCounted,
            'cash_uncounted' => $cashReceived !== null && $cashCounted !== null ? round($cashReceived - $cashCounted, 2) : null,
            'cash_denominations' => $cashDenominations,
            'ref' => $ref, 'cashier' => (string)$row['cashier'],
            'mobile' => (string)($row['mobile'] ?? ''),
            'date' => (string)$row['business_date'], 'shift' => (string)$row['shift_name'],
            'started_at' => (string)$row['started_at'],
            'ended_at' => $row['ended_at'] === null ? null : (string)$row['ended_at'],
            'status' => (int)$row['status'] === 3 ? 'Cancelled' : ((int)$row['status'] === 2 ? 'Completed' : 'On Duty'),
            'finalized' => $final,
            'reopen_revision' => $final ? hash('sha256',(string)$row['closing_json'].'|'.$row['closed_at']) : null,
            'expected' => $final ? (float)$row['expected_amount'] : null,
            'declared' => $final ? (float)$row['declared_amount'] : null,
            'difference' => $final ? (float)$row['difference_amount'] : null,
            'notes' => $final ? (string)($row['notes'] ?? '') : '',
            'fuel_sales_qty' => $number($fuel['litres'] ?? null),
            'fuel_sales_amount' => $number($fuel['total'] ?? null),
            'credit_cash' => $final ? $number($money['credit_cash'] ?? null) : null, 'credit_collection_lines' => $creditCollections,
            'guns' => $guns, 'tenders' => $tenders, 'breakdown'=>$breakdown, 'cash_handovers'=>$cashReceived, 'credit_lines'=>$creditLines, 'lube_lines'=>$lubeLines,
        ]);
    }
    json_error('Unsupported history operation.', 422);
} catch (Throwable $error) {
    if ($error instanceof RuntimeException && (int)$error->getCode() >= 400 && (int)$error->getCode() < 600) {
        json_error($error->getMessage(), (int)$error->getCode());
    }
    $ticket=bin2hex(random_bytes(6));error_log('[Duty history '.$ticket.'] '.$error->getMessage().' in '.$error->getFile().':'.$error->getLine());
    json_error('Duty history server error (api/cashier-duty-history.php). Reference: '.$ticket.'. Contact support with this reference.',500);
}
