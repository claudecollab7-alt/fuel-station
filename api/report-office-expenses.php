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
try {
 if(request_method()!=='GET')cae_fail('Read only.',405);
 $access=require_permission('report-office-expenses.php',ACTION_VIEW);$db=db();$branch=cae_scope($db,$access['user']);
 if(isset($_GET['export_action'])){$a=cae_int($_GET['export_action'],'export');if(!in_array($a,[5,6,7,8,9],true))cae_fail('Invalid export.');require_permission('report-office-expenses.php',$a);json_success('Export verified.');exit;}
 $modes=dsr_rows($db,"SELECT DISTINCT pm.method_name AS name FROM payment_methods pm JOIN branches b ON b.id=? WHERE pm.company_id IS NULL OR pm.company_id=b.company_id ORDER BY name",[$branch]);$modes[]=['name'=>'Unspecified'];
 $types=dsr_rows($db,"SELECT DISTINCT description AS name FROM expenses WHERE branch_id=? AND expense_kind IN ('office','salary') AND employee_shift_id IS NULL ORDER BY name",[$branch]);
 $settings=json_decode((string)dsr_one($db,"SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='office_expense_types_v1'",[$branch]),true);foreach(($settings['types']??[]) as $t)if(isset($t['name']))$types[]=['name'=>$t['name']];
 $opts=fn($a)=>array_map(fn($n)=>['id'=>$n,'name'=>$n],array_values(array_unique(array_column($a,'name'))));
 if(($_GET['view']??'setup')==='setup'){json_success('Options',['mode'=>$opts($modes),'type'=>$opts($types),'allowed_actions'=>array_map('intval',$access['actions'])]);exit;}
 $from=cae_date($_GET['from']??null,'Start Date');$to=cae_date($_GET['to']??null,'End Date');if($from>$to)cae_fail('Invalid date range.');
 $rows=dsr_rows($db,"SELECT e.id,DATE(e.expense_date) AS date,e.description AS type,COALESCE(u.name,'—') AS receiver,COALESCE(pm.method_name,'Unspecified') AS mode,COALESCE(pm.method_code,'') AS method_code,e.amount,COALESCE(e.notes,'') AS notes FROM expenses e LEFT JOIN users u ON u.id=e.created_by LEFT JOIN payment_allocations pa ON pa.id=(SELECT MIN(p.id) FROM payment_allocations p WHERE p.expense_id=e.id AND p.clearing_status IN (1,2)) LEFT JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE e.branch_id=? AND e.status=1 AND e.employee_shift_id IS NULL AND e.expense_kind IN ('office','salary') AND DATE(e.expense_date) BETWEEN ? AND ? ORDER BY e.expense_date DESC,e.id DESC LIMIT 10001",[$branch,$from,$to]);
 if(count($rows)>10000)cae_fail('Too many expenses. Narrow the date range.',409);
 $rows=array_values(array_filter($rows,static fn($r)=>(empty($_GET['mode'])||$r['mode']===$_GET['mode'])&&(empty($_GET['type'])||$r['type']===$_GET['type'])));$total=0;$cash=0;$noncash=0;foreach($rows as $r){$v=(int)round((float)$r['amount']*100);$total+=$v;if(strtoupper($r['method_code'])==='CASH')$cash+=$v;elseif($r['method_code']!=='')$noncash+=$v;}
 json_success('Loaded',['rows'=>$rows,'stats'=>[$total/100,$cash/100,$noncash/100,count($rows)]]);
} catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());error_log($e->getMessage());json_error('Unable to load report.',500);}
