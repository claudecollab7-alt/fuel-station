<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function gst_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function gst_scope(PDO $db,array $user): int {
    if ((int)($user['role_type']??0)===2) gst_fail('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1) gst_fail('Your login is not assigned to a branch.',403);
    $q=$db->prepare('SELECT 1 FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1 LIMIT 1');
    $q->execute([$branch]);if(!$q->fetchColumn())gst_fail('Branch or business is inactive.',403);
    return $branch;
}
function gst_column_exists(PDO $db,string $table,string $column): bool {
    // Fixed identifiers: never interpolate user-controlled values into SQL.
    $check=$db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
    $check->execute([$table,$column]);return (bool)$check->fetchColumn();
}
function gst_date(mixed $value,string $label): string {
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))gst_fail('Invalid '.$label.'.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$date||$date->format('Y-m-d')!==$value||$value<'2000-01-01')gst_fail('Invalid '.$label.'.');
    return $value;
}
function gst_int(mixed $value,string $label): int {
    if($value===null||$value==='')return 0;
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($id===false)gst_fail('Invalid '.$label.'.');
    return (int)$id;
}
try {
 if(request_method()!=='GET') gst_fail('Read-only report.',405);
 $route='report-gst-sales.php'; $access=require_permission($route,ACTION_VIEW); $db=db(); $branch=gst_scope($db,$access['user']);
 if(isset($_GET['export_action'])) { $a=gst_int($_GET['export_action'],'export action'); if(!in_array($a,[5,6,7,8,9],true))gst_fail('Invalid export action.'); require_permission($route,$a); json_success('Export permission verified.'); exit; }
 $view=$_GET['view']??'setup';
 if($view==='setup') { json_success('Options loaded.',['allowed_actions'=>array_values(array_map('intval',$access['actions']))]); exit; }
 if($view!=='rows')gst_fail('Unsupported view.',404);
 if(!gst_column_exists($db,'lube_sales','employee_shift_id'))gst_fail('Cashier shift link is missing.',409);
 $from=gst_date($_GET['from']??null,'Start Date'); $to=gst_date($_GET['to']??null,'End Date'); if($from>$to)gst_fail('Invalid date range.');
 // Lube sales of closed duties only (shift closing status 2). GST is split equally into CGST and SGST.
 $sql='SELECT od.business_date AS date,p.name AS lube_name,SUM(l.gst_amount) AS gst FROM lube_sales s JOIN lube_sale_lines l ON l.sale_id=s.id JOIN employee_shifts es ON es.id=s.employee_shift_id JOIN cashier_shift_closings csc ON csc.shift_id=es.id AND csc.status=2 JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=s.branch_id JOIN branches b ON b.id=s.branch_id JOIN lube_products p ON p.id=l.product_id AND p.company_id=b.company_id WHERE s.branch_id=? AND od.business_date BETWEEN ? AND ? GROUP BY od.business_date,p.id,p.name ORDER BY od.business_date,p.name,p.id LIMIT 10001';
 $q=$db->prepare($sql);$q->execute([$branch,$from,$to]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);if(count($rows)>10000)gst_fail('Narrow the date range: too many rows.',409);
 $out=[];foreach($rows as $r){$gst=round((float)$r['gst'],2);$cgst=round($gst/2,2);$out[]=['date'=>$r['date'],'lube_name'=>$r['lube_name'],'cgst'=>number_format($cgst,2,'.',''),'sgst'=>number_format(round($gst-$cgst,2),2,'.','')];}
 json_success('GST sales loaded.',['rows'=>$out]);
} catch(Throwable $e){if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500)json_error($e->getMessage(),$e->getCode());else{error_log('GST sales: '.$e->getMessage());json_error('Unable to load GST sales report.',500);}}
