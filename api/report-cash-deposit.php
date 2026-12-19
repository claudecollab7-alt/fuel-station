<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
function cae_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function cae_scope(PDO $db,array $user): int {
    if ((int)($user['role_type']??0)===2) cae_fail('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1) cae_fail('Your login is not assigned to a branch.',403);
    $q=$db->prepare('SELECT 1 FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1 LIMIT 1');
    $q->execute([$branch]);if(!$q->fetchColumn())cae_fail('Branch or business is inactive.',403);
    return $branch;
}
function cae_column_exists(PDO $db,string $table,string $column): bool {
    // Fixed identifiers: never interpolate user-controlled values into SQL.
    $check=$db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
    $check->execute([$table,$column]);return (bool)$check->fetchColumn();
}
function cae_date(mixed $value,string $label): string {
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))cae_fail('Invalid '.$label.'.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$date||$date->format('Y-m-d')!==$value||$value<'2000-01-01')cae_fail('Invalid '.$label.'.');
    return $value;
}
function cae_int(mixed $value,string $label): int {
    if($value===null||$value==='')return 0;
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($id===false)cae_fail('Invalid '.$label.'.');
    return (int)$id;
}
function dsr_has(PDO $db,string $name): bool {
    static $available=[];
    if (!array_key_exists($name,$available)) {
        $q=$db->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1');
        $q->execute([$name]);$available[$name]=(bool)$q->fetchColumn();
    }
    return $available[$name];
}
function dsr_one(PDO $db,string $sql,array $params=[]): mixed {
    $s=$db->prepare($sql);$s->execute($params);return $s->fetchColumn();
}
function dsr_rows(PDO $db,string $sql,array $params=[]): array {
    $s=$db->prepare($sql);$s->execute($params);return $s->fetchAll(PDO::FETCH_ASSOC);
}
try{if(request_method()!=='GET')cae_fail('Read only.',405);$access=require_permission('report-cash-deposit.php',ACTION_VIEW);$db=db();$branch=cae_scope($db,$access['user']);if(isset($_GET['export_action'])){$a=cae_int($_GET['export_action'],'export');if(!in_array($a,[5,6,7,8,9],true))cae_fail('Invalid export.');require_permission('report-cash-deposit.php',$a);json_success('Export verified.');exit;}$allowed=array_map('intval',$access['actions']);$view=$_GET['view']??'setup';$cashiers=dsr_rows($db,'SELECT id,name FROM employees WHERE branch_id=? ORDER BY name',[$branch]);$shifts=dsr_rows($db,'SELECT id,shift_name name FROM work_shifts WHERE branch_id=? ORDER BY name',[$branch]);if($view==='setup'){json_success('Options',['cashier'=>$cashiers,'shift'=>$shifts,'allowed_actions'=>$allowed]);exit;}
 $from=cae_date($_GET['from']??null,'Start Date');$to=cae_date($_GET['to']??null,'End Date');if($from>$to)cae_fail('Invalid date range.');$c=cae_int($_GET['cashier']??null,'cashier');$s=cae_int($_GET['shift']??null,'shift');$args=[$branch,$from,$to,$c,$c,$s,$s];$where=' od.branch_id=? AND od.business_date BETWEEN ? AND ? AND (?=0 OR es.employee_id=?) AND (?=0 OR es.work_shift_id=?)';$join=' JOIN employee_shifts es ON es.id=ec.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id ';
 $rows=dsr_rows($db,"SELECT ec.id,ec.recorded_at date,e.name receiver,COALESCE(r.name,'—') accepted,ec.amount,ec.employee_shift_id,c.closing_json FROM employee_cash_entries ec $join LEFT JOIN employees r ON r.id=ec.received_by AND r.branch_id=od.branch_id LEFT JOIN cashier_shift_closings c ON c.shift_id=es.id WHERE ec.entry_type=2 AND $where ORDER BY ec.recorded_at,ec.id LIMIT 10001",$args);if(count($rows)>10000)cae_fail('Narrow date range.');$deposit=0;foreach($rows as &$r){$deposit+=(float)$r['amount'];$r['notes']='';$j=json_decode((string)$r['closing_json'],true);foreach(($j['adjustments']??[]) as $a)if(($a['adjustment_kind']??'')==='cash_handover'&&(int)($a['entry_id']??0)==(int)$r['id']){$r['notes']=$a['notes']??'';break;}unset($r['closing_json']);}unset($r);
 $snap=dsr_rows($db,"SELECT c.closing_json,c.difference_amount FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE c.status=2 AND $where",$args);$cash=0;$expense=0;$diff=0;$ids=array_column(dsr_rows($db,"SELECT pm.id FROM payment_methods pm JOIN branches b ON b.id=? WHERE pm.method_code='CASH' AND (pm.company_id=b.company_id OR pm.company_id IS NULL)",[$branch]),'id');foreach($snap as $r){$j=json_decode($r['closing_json'],true,512,JSON_THROW_ON_ERROR);foreach($ids as $id)$cash+=(float)($j['tenders'][$id]??0);$expense+=(float)($j['summary']['financial']['adjustment_sums']['cashier_expense']??0);$diff+=(float)$r['difference_amount'];}json_success('Loaded',['rows'=>$rows,'stats'=>[$cash,$deposit,$expense,$diff]]);}catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());error_log($e->getMessage());json_error('Unable to load report.',500);}