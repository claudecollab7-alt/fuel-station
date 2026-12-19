<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function cls_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function cls_scope(PDO $db,array $user): int {
    if ((int)($user['role_type']??0)===2) cls_fail('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1) cls_fail('Your login is not assigned to a branch.',403);
    $q=$db->prepare('SELECT 1 FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1 LIMIT 1');
    $q->execute([$branch]);if(!$q->fetchColumn())cls_fail('Branch or business is inactive.',403);
    return $branch;
}
function cls_column_exists(PDO $db,string $table,string $column): bool {
    // Fixed identifiers: never interpolate user-controlled values into SQL.
    $check=$db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
    $check->execute([$table,$column]);return (bool)$check->fetchColumn();
}
function cls_date(mixed $value,string $label): string {
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))cls_fail('Invalid '.$label.'.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$date||$date->format('Y-m-d')!==$value||$value<'2000-01-01')cls_fail('Invalid '.$label.'.');
    return $value;
}
function cls_int(mixed $value,string $label): int {
    if($value===null||$value==='')return 0;
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($id===false)cls_fail('Invalid '.$label.'.');
    return (int)$id;
}
try {
 if(request_method()!=='GET') cls_fail('Read-only report.',405);
 $route='report-cashier-lubes-sales.php'; $access=require_permission($route,ACTION_VIEW); $db=db(); $branch=cls_scope($db,$access['user']);
 if(isset($_GET['export_action'])) { $a=cls_int($_GET['export_action'],'export action'); if(!in_array($a,[5,6,7,8,9],true))cls_fail('Invalid export action.'); require_permission($route,$a); json_success('Export permission verified.'); exit; }
 $view=$_GET['view']??'setup';
 if($view==='setup') { $q=$db->prepare('SELECT p.id,p.name FROM lube_products p JOIN branches b ON b.company_id=p.company_id WHERE b.id=? ORDER BY p.name,p.id'); $q->execute([$branch]); json_success('Options loaded.',['products'=>$q->fetchAll(PDO::FETCH_ASSOC),'allowed_actions'=>array_values(array_map('intval',$access['actions']))]); exit; }
 if($view!=='rows')cls_fail('Unsupported view.',404);
 if(!cls_column_exists($db,'lube_sales','employee_shift_id'))cls_fail('Cashier shift link is missing.',409);
 $from=cls_date($_GET['from']??null,'Start Date'); $to=cls_date($_GET['to']??null,'End Date'); if($from>$to)cls_fail('Invalid date range.'); $product=cls_int($_GET['product_id']??null,'lube');
 $sql='SELECT od.business_date AS date,e.id AS cashier_id,e.name AS cashier_name,s.id AS sale_id,l.id AS line_id,p.name AS lube_name,l.sold_qty AS quantity,l.line_total AS amount FROM lube_sales s JOIN lube_sale_lines l ON l.sale_id=s.id JOIN employee_shifts es ON es.id=s.employee_shift_id AND es.status IN (1,2) JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=s.branch_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=s.branch_id JOIN branches b ON b.id=s.branch_id JOIN lube_products p ON p.id=l.product_id AND p.company_id=b.company_id WHERE s.branch_id=? AND od.business_date BETWEEN ? AND ?';
 $params=[$branch,$from,$to]; if($product){$sql.=' AND l.product_id=?';$params[]=$product;} $sql.=' ORDER BY od.business_date,e.name,e.id,s.id,l.id LIMIT 10001'; $q=$db->prepare($sql);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);if(count($rows)>10000)cls_fail('Narrow the date range: more than 10,000 sale lines.',409);json_success('Sales loaded.',['rows'=>$rows]);
} catch(Throwable $e){if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500)json_error($e->getMessage(),$e->getCode());else{error_log('Cashier lubes sales: '.$e->getMessage());json_error('Unable to load cashier lubes sales.',500);}}
