<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';
if (request_method() !== 'GET') json_error('Method not allowed.', 405);
$access = require_permission('dashboard.php', ACTION_VIEW);
$user = $access['user'];
$pdo = db();
header('Cache-Control: private, no-store, max-age=0');
$isPlatform = (int)($user['role_type'] ?? 0) === 2;

// Branch dashboard metadata; existing DSR/report endpoints retain their own permissions.
if (($_GET['view'] ?? '') === 'home' && !$isPlatform) {
    $branch=(int)($user['branch_id']??0);
    $rows=static function(string $sql,array $args)use($pdo):array{$q=$pdo->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $scope=$rows('SELECT b.branch_name FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1',[$branch]);
    if(!$scope)json_error('Branch unavailable.',403);
    $counts=[];
    foreach(['cashiers'=>'employees','credit'=>'indent_groups','loyalty'=>'loyalty_customers'] as $key=>$table){
        $counts[$key]=(int)$rows('SELECT COUNT(*) n FROM '.$table.' WHERE branch_id=? AND status=1'.($key==='cashiers'?' AND staff_type=3':''),[$branch])[0]['n'];
    }
    $prices=$rows('SELECT f.name,p.rate,p.effective_at FROM fuel_prices p JOIN fuel_types f ON f.id=p.fuel_type_id WHERE p.branch_id=? AND p.effective_at<=NOW() AND p.id=(SELECT p2.id FROM fuel_prices p2 WHERE p2.branch_id=p.branch_id AND p2.fuel_type_id=p.fuel_type_id AND p2.effective_at<=NOW() ORDER BY p2.effective_at DESC,p2.id DESC LIMIT 1) ORDER BY f.name',[$branch]);
    $duties=$rows('SELECT e.name,w.shift_name,od.business_date FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id JOIN work_shifts w ON w.id=es.work_shift_id WHERE od.branch_id=? AND es.status=1 ORDER BY es.started_at DESC',[$branch]);
    $tanks=$rows('SELECT t.tank_code,t.capacity_litres,f.name fuel FROM fuel_tanks t JOIN fuel_types f ON f.id=t.fuel_type_id WHERE t.branch_id=? AND t.status=1 ORDER BY t.tank_code',[$branch]);
    json_success('Branch overview',['mode'=>'branch','name'=>$scope[0]['branch_name'],'today'=>date('Y-m-d'),'counts'=>$counts,'prices'=>$prices,'duties'=>$duties,'tanks'=>$tanks]);
}
if (($_GET['view'] ?? '') === 'home' && $isPlatform) json_success('Platform overview',['mode'=>'platform']);

/** Premium fuel overview, intentionally served by the existing dashboard API. */
if (($_GET['view'] ?? '') === 'fuel') {
    // A platform administrator explicitly selects a branch. Other users may
    // never pick another tenant or branch by modifying a browser parameter.
    $branches = [];
    if ($isPlatform) {
        $branches = $pdo->query('SELECT b.id, b.branch_name, c.company_name
            FROM branches b INNER JOIN companies c ON c.id=b.company_id
            WHERE b.status=1 AND c.status=1 ORDER BY c.company_name,b.branch_name')->fetchAll(PDO::FETCH_ASSOC);
        $requested = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT);
        $branchId = $requested && $requested > 0 ? (int)$requested : 0;
        if ($branchId > 0 && !in_array($branchId, array_map('intval', array_column($branches, 'id')), true)) {
            json_error('Invalid branch selection.', 403);
        }
    } else {
        $branchId = (int)($user['branch_id'] ?? 0);
        if ($branchId < 1) json_error('No branch is assigned to this account.', 403);
    }

    $today = date('Y-m-d');
    $from = $today . ' 00:00:00';
    $to = date('Y-m-d 00:00:00', strtotime($today . ' +1 day'));
    $payload = [
        'mode' => $isPlatform ? 'platform' : 'branch',
        'branch_id' => $branchId,
        'branches' => $branches,
        'business_date' => $today,
        'ready' => false,
        'message' => '',
        'summary' => [], 'fuels' => [], 'payments' => [],
        'employees' => [], 'stock' => [], 'transactions' => [],
    ];
    if ($branchId === 0) {
        $payload['message'] = 'Select a branch to view its fuel operations.';
        json_success('Select a branch.', $payload);
    }

    // Existing starter databases can be used before the optional fuel schema
    // is installed. Do not show invented activity or example amounts.
    $requiredTables = [
        'sales','sale_items','lube_sales','fuel_types','indent_issues','operational_days',
        'collections','payment_allocations','payment_methods',
        'fuel_tanks','tank_dip_readings','fuel_tank_calibration',
        'employee_shifts','employees','work_shifts','gun_assignments','fuel_guns'
    ];
    $available = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()")
                     ->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_values(array_diff($requiredTables, $available));
    if ($missing) {
        $payload['message'] = 'Fuel operational tables are not installed yet. Import the approved fuel schema to enable live totals.';
        $payload['missing_tables'] = $missing;
        json_success('Fuel setup required.', $payload);
    }
    $payload['ready'] = true;

    // Final direct-sale lines and original posted indent issues are the two
    // independent fuel sales events. Consolidation invoices and estimates do
    // NOT generate revenue a second time.
    $stmt = $pdo->prepare('SELECT ft.name AS fuel_name, SUM(si.quantity) AS litres,
            SUM(si.quantity * si.rate) AS amount
        FROM sales s JOIN sale_items si ON si.sale_id=s.id
        JOIN fuel_types ft ON ft.id=si.fuel_type_id
        WHERE s.branch_id=:branch AND s.status=2 AND s.document_type=1 AND si.item_type=1
          AND s.issued_at>=:from_dt AND s.issued_at<:to_dt GROUP BY ft.id,ft.name');
    $stmt->execute([':branch'=>$branchId, ':from_dt'=>$from, ':to_dt'=>$to]);
    $fuelRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT ft.name AS fuel_name, SUM(ii.quantity) AS litres,
            SUM(ii.quantity * ii.rate) AS amount
        FROM indent_issues ii JOIN operational_days od ON od.id=ii.operational_day_id
        JOIN gun_assignments ga ON ga.id=ii.assignment_id
        JOIN fuel_guns fg ON fg.id=ga.gun_id
        JOIN fuel_types ft ON ft.id=fg.fuel_type_id
        WHERE od.branch_id=:branch AND ii.status=1
          AND ii.issued_at>=:from_dt AND ii.issued_at<:to_dt GROUP BY ft.id,ft.name');
    $stmt->execute([':branch'=>$branchId, ':from_dt'=>$from, ':to_dt'=>$to]);
    $fuelRows = array_merge($fuelRows, $stmt->fetchAll(PDO::FETCH_ASSOC));
    $fuels = [];
    $fuelTotal = 0.0;
    $petrol = 0.0;
    $diesel = 0.0;
    foreach ($fuelRows as $r) {
        $name = trim((string)$r['fuel_name']);
        $litres = (float)$r['litres'];
        $amount = (float)$r['amount'];
        if (!isset($fuels[$name])) $fuels[$name] = ['name'=>$name,'litres'=>0,'amount'=>0];
        $fuels[$name]['litres'] += $litres;
        $fuels[$name]['amount'] += $amount;
        $fuelTotal += $amount;
        if (preg_match('/(^|\W)(HSD|DIESEL)(\W|$)/i', $name)) $diesel += $litres;
        if (preg_match('/(^|\W)(MS|PETROL|MOTOR SPIRIT)(\W|$)/i', $name)) $petrol += $litres;
    }
    $payload['fuels'] = array_values($fuels);
    usort($payload['fuels'], static fn($a,$b) => $b['amount'] <=> $a['amount']);

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(si.quantity * si.rate),0) AS amount
        FROM sales s JOIN sale_items si ON si.sale_id=s.id
        WHERE s.branch_id=:branch AND s.status=2 AND s.document_type=1 AND si.item_type=2
        AND s.issued_at>=:from_dt AND s.issued_at<:to_dt');
    $stmt->execute([':branch'=>$branchId, ':from_dt'=>$from, ':to_dt'=>$to]);
    $lube = (float)$stmt->fetchColumn();
    // Dedicated office lubricant sales are posted to lube_sales, not generic
    // sale_items. Include them once; invoice/indent totals are separate flows.
    $officeLube = $pdo->prepare('SELECT COALESCE(SUM(grand_total),0) FROM lube_sales
        WHERE branch_id=:branch AND sale_date=:day');
    $officeLube->execute([':branch'=>$branchId, ':day'=>$today]);
    $lube += (float)$officeLube->fetchColumn();
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM collections
        WHERE branch_id=:branch AND status=1 AND received_at>=:from_dt AND received_at<:to_dt');
    $stmt->execute([':branch'=>$branchId, ':from_dt'=>$from, ':to_dt'=>$to]);
    $creditCollections = (float)$stmt->fetchColumn();
    $payload['summary'] = [
        'fuel_sales'=>$fuelTotal, 'petrol_litres'=>$petrol,
        'diesel_litres'=>$diesel, 'lube_sales'=>$lube,
        'credit_collections'=>$creditCollections, 'total_line_sales'=>erp_calc_total_sales($fuelTotal,$lube),
    ];

    // Method breakdown is of recorded, non-failed credit receipts only.
    // Pending cheques are not represented as cleared money.
    $stmt = $pdo->prepare('SELECT pm.method_name AS name, SUM(pa.amount) AS amount,
            pa.clearing_status AS clearing_status
        FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id
        JOIN collections c ON c.id=pa.collection_id
        WHERE c.branch_id=:branch AND c.status=1 AND pa.clearing_status IN (1,2)
          AND c.received_at>=:from_dt AND c.received_at<:to_dt
        GROUP BY pm.method_name,pa.clearing_status ORDER BY amount DESC');
    $stmt->execute([':branch'=>$branchId, ':from_dt'=>$from, ':to_dt'=>$to]);
    $payload['payments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Active shifts only. Photos use the existing employees.media_files JSON;
    // never reveal an internal filesystem location or private employee fields.
    $stmt = $pdo->prepare('SELECT e.name, e.media_files, ws.shift_name,
        GROUP_CONCAT(DISTINCT CONCAT(fg.gun_code," (",ft.name,")")
          ORDER BY fg.gun_code SEPARATOR ", ") AS guns
        FROM employee_shifts es
        JOIN operational_days od ON od.id=es.operational_day_id
        JOIN employees e ON e.id=es.employee_id AND e.status=1
        JOIN work_shifts ws ON ws.id=es.work_shift_id
        LEFT JOIN gun_assignments ga ON ga.employee_shift_id=es.id AND ga.status=1 AND ga.ended_at IS NULL
        LEFT JOIN fuel_guns fg ON fg.id=ga.gun_id
        LEFT JOIN fuel_types ft ON ft.id=fg.fuel_type_id
        WHERE od.branch_id=:branch AND od.business_date=:today AND es.status=1
        GROUP BY es.id,e.name,e.media_files,ws.shift_name
        ORDER BY es.started_at DESC LIMIT 6');
    $stmt->execute([':branch'=>$branchId, ':today'=>$today]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $photo = '';
        $media = json_decode((string)($r['media_files'] ?? '[]'), true);
        if (is_array($media)) foreach ($media as $file) {
            $path = (string)($file['path'] ?? '');
            $mime = (string)($file['mime'] ?? '');
            if (strpos($mime,'image/')===0 && preg_match('~^uploads/employees/[a-f0-9]{32}\.(?:jpg|jpeg|png|webp|gif)$~i', $path)) {
                $photo = $path;
                break;
            }
        }
        $payload['employees'][] = [
            'name'=>(string)$r['name'], 'photo'=>$photo,
            'shift'=>(string)$r['shift_name'], 'guns'=>(string)($r['guns'] ?? ''),
        ];
    }

    // Measured stock from the most recent physical DIP reading and its exact
    // calibration; no invented ledger balances when DIP/calibration is absent.
    $stmt = $pdo->prepare('SELECT ft.name AS name, COUNT(t.id) AS tank_count,
        COUNT(cal.litres) AS measured_count, COALESCE(SUM(cal.litres),0) AS litres
        FROM fuel_tanks t JOIN fuel_types ft ON ft.id=t.fuel_type_id
        LEFT JOIN tank_dip_readings dr ON dr.id=(SELECT rd.id FROM tank_dip_readings rd
             WHERE rd.tank_id=t.id ORDER BY rd.measured_at DESC,rd.id DESC LIMIT 1)
        LEFT JOIN fuel_tank_calibration cal ON cal.tank_id=t.id AND cal.dip_mm=dr.dip_mm
        WHERE t.branch_id=:branch AND t.status=1
        GROUP BY ft.id,ft.name ORDER BY ft.name');
    $stmt->execute([':branch'=>$branchId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $payload['stock'][] = [
            'name'=>$r['name'], 'litres'=>(float)$r['litres'],
            'complete'=>(int)$r['measured_count']===(int)$r['tank_count'],
            'measured_tanks'=>(int)$r['measured_count'], 'tanks'=>(int)$r['tank_count'],
        ];
    }

    // Normalize UNION reference-number expressions to one character set and
    // collation. Core transaction tables use utf8mb4_general_ci, while
    // lube_sales uses utf8mb4_unicode_ci. This changes query output only,
    // never the database schema or stored invoice references.
    // Transaction feed excludes consolidation invoices, cancelled receipts,
    // drafts and estimates. All four subqueries are branch-scoped.
    $stmt = $pdo->prepare('(SELECT s.issued_at AS occurred_at, "Fuel/Lube Sale" AS title,
           "invoice" AS kind,
           CONVERT(s.document_no USING utf8mb4) COLLATE utf8mb4_unicode_ci AS reference_no,
           COALESCE(SUM(si.quantity*si.rate),0) AS amount
         FROM sales s JOIN sale_items si ON si.sale_id=s.id
         WHERE s.branch_id=:sales_branch AND s.document_type=1 AND s.status=2
           AND s.issued_at>=:sales_from AND s.issued_at<:sales_to
         GROUP BY s.id,s.issued_at,s.document_no)
         UNION ALL
         (SELECT c.received_at AS occurred_at, "Credit Payment" AS title,
           "collection" AS kind,
           CONVERT(c.receipt_no USING utf8mb4) COLLATE utf8mb4_unicode_ci AS reference_no,
           c.amount AS amount
          FROM collections c WHERE c.branch_id=:collection_branch AND c.status=1
           AND c.received_at>=:collection_from AND c.received_at<:collection_to)
         UNION ALL
         (SELECT ls.created_at AS occurred_at, "Office Lube Sale" AS title,
            "lube" AS kind,
           CONVERT(ls.sale_ref USING utf8mb4) COLLATE utf8mb4_unicode_ci AS reference_no,
           ls.grand_total AS amount
          FROM lube_sales ls WHERE ls.branch_id=:lube_branch
            AND ls.sale_date=:today)
         UNION ALL
         (SELECT ii.issued_at AS occurred_at, "Credit Fuel Issue" AS title,
           "indent" AS kind,
           CONVERT(ii.issue_no USING utf8mb4) COLLATE utf8mb4_unicode_ci AS reference_no,
           ii.quantity*ii.rate AS amount
          FROM indent_issues ii JOIN operational_days od ON od.id=ii.operational_day_id
          WHERE od.branch_id=:indent_branch AND ii.status=1
          AND ii.issued_at>=:indent_from AND ii.issued_at<:indent_to)
         ORDER BY occurred_at DESC LIMIT 6');
    $stmt->execute([
        ':sales_branch'=>$branchId, ':sales_from'=>$from, ':sales_to'=>$to,
        ':collection_branch'=>$branchId, ':collection_from'=>$from, ':collection_to'=>$to,
        ':lube_branch'=>$branchId, ':today'=>$today,
        ':indent_branch'=>$branchId, ':indent_from'=>$from, ':indent_to'=>$to,
    ]);
    $payload['transactions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    json_success('Live fuel overview loaded.', $payload);
}

// Original starter dashboard endpoint remains unchanged.
if ($isPlatform) {
    $summary = $pdo->query('SELECT
       (SELECT COUNT(*) FROM companies) AS businesses,
       (SELECT COUNT(*) FROM branches) AS branches,
       (SELECT COUNT(*) FROM users WHERE status=1) AS users,
       (SELECT COUNT(*) FROM roles WHERE status=1) AS roles')->fetch(PDO::FETCH_ASSOC);
    $recentSql = 'SELECT a.created_at, COALESCE(u.name, "System") AS user_name,
       COALESCE(m.menu_name, "System") AS menu_name,
       COALESCE(pa.action_name, "Activity") AS action_name
       FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id
       LEFT JOIN menus m ON m.id=a.menu_id
       LEFT JOIN permission_actions pa ON pa.id=a.action_id
       ORDER BY a.id DESC LIMIT 10';
    $stmt = $pdo->query($recentSql);
} else {
    $branchId = (int)($user['branch_id'] ?? 0);
    if ($branchId < 1) json_error('No branch is assigned to your account.',403);
    $stmt = $pdo->prepare('SELECT
       (SELECT COUNT(*) FROM users WHERE branch_id=:users_branch AND status=1) AS users,
       (SELECT COUNT(*) FROM employees WHERE branch_id=:employees_branch AND status=1) AS employees,
       (SELECT COUNT(*) FROM roles WHERE status=1 AND (company_id=:company_id OR id=:plan_id)) AS roles,
       (SELECT COUNT(*) FROM audit_logs WHERE branch_id=:activity_branch) AS activity');
    $stmt->execute([
       ':users_branch'=>$branchId, ':employees_branch'=>$branchId,
       ':company_id'=>(int)$user['company_id'],
       ':plan_id'=>(int)($user['branch_plan_role_id'] ?? 0), ':activity_branch'=>$branchId
    ]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT a.created_at, COALESCE(u.name, "System") AS user_name,
       COALESCE(m.menu_name, "System") AS menu_name,
       COALESCE(pa.action_name, "Activity") AS action_name
       FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id
       LEFT JOIN menus m ON m.id=a.menu_id
       LEFT JOIN permission_actions pa ON pa.id=a.action_id
       WHERE a.branch_id=:branch_id ORDER BY a.id DESC LIMIT 10');
    $stmt->execute([':branch_id'=>$branchId]);
}
json_success('Dashboard loaded.', [
    'mode'=>$isPlatform?'platform':'branch',
    'summary'=>$summary ?: [],
    'recent'=>$stmt->fetchAll(PDO::FETCH_ASSOC) ?: []
]);
