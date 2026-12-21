<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

if (request_method() !== 'GET') {
    json_error('This report is read-only.', 405);
}
$route = 'report-lubes-sale-variance.php';
$access = require_permission($route, ACTION_VIEW);
$user = $access['user'];
$branch = (int)($user['branch_id'] ?? 0);
if ((int)($user['role_type'] ?? 0) === 2 || $branch < 1) {
    json_error('Use an active branch login.', 403);
}
$db = db();
$scope = $db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1');
$scope->execute([$branch]);
$company = (int)$scope->fetchColumn();
if ($company < 1) json_error('Your branch or business is inactive.', 403);

if (isset($_GET['export_action'])) {
    $action = filter_var($_GET['export_action'], FILTER_VALIDATE_INT);
    if (!in_array($action, [5,6,7,8,9], true)) json_error('Invalid export action.', 422);
    require_permission($route, $action);
    json_success('Export permission verified.');
    exit;
}

// Location 2 is Bunk/Table. This is the posted stock balance used by the
// existing physical inspection module, not a fresh estimate from sales.
$q = $db->prepare('SELECT p.id,p.name,p.sku,p.unit,p.image_path,p.status,
    COALESCE(s.quantity,0) AS system_quantity
    FROM lube_products p
    LEFT JOIN lube_location_stock s
      ON s.branch_id=? AND s.product_id=p.id AND s.location_type=2
    WHERE p.company_id=?
      AND (p.status=1 OR COALESCE(s.quantity,0)<>0)
    ORDER BY p.display_order,p.id');
$q->execute([$branch,$company]);
$rows=[];
foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $rows[]=[
        'ref'=>encryptReference('lube-product',(int)$r['id']),
        'name'=>$r['name'], 'sku'=>$r['sku'], 'unit'=>$r['unit'],
        'photo'=>$r['image_path'], 'status'=>(int)$r['status'],
        'system_quantity'=>(string)$r['system_quantity']
    ];
}
// The report never grants stock adjustment permission. Use the real
// inspection module's effective permissions (including plan restrictions).
$check=$db->prepare('SELECT * FROM menus WHERE menu_path=? AND status=1 LIMIT 1');
$check->execute(['lubes-physical-inspection.php']);
$inspectionMenu=$check->fetch(PDO::FETCH_ASSOC);
$inspectionActions=$inspectionMenu?effective_actions_for_menu($user,$inspectionMenu):[];
json_success('Current bunk stock loaded.', [
    'rows'=>$rows,
    'allowed_actions'=>array_values(array_map('intval',$access['actions'])),
    'can_settle'=>in_array(ACTION_UPDATE,$inspectionActions,true),
    'today'=>date('Y-m-d'),
    'as_of'=>date('d-m-Y H:i:s')
]);
