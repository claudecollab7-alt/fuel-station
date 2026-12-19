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
function dsr_income_range(PDO $db,int $branch,string $from,string $to):array {
    if(!dsr_has($db,'other_income_receipts'))cae_fail('Other Income table is not installed.',409);
    $rows=dsr_rows($db,"SELECT od.business_date AS date,COALESCE(u.name,'—') AS receiver,r.income_type_name AS type,COALESCE(pm.method_name,'Unspecified') AS mode,r.amount,COALESCE(r.notes,'') AS notes,0 AS credit,0 AS cashier_income FROM other_income_receipts r JOIN operational_days od ON od.id=r.operational_day_id AND od.branch_id=r.branch_id LEFT JOIN payment_methods pm ON pm.id=r.payment_method_id LEFT JOIN users u ON u.id=r.created_by WHERE r.branch_id=? AND od.business_date BETWEEN ? AND ? AND r.status=1 ORDER BY od.business_date,r.id LIMIT 10001",[$branch,$from,$to]);
    $credits=dsr_rows($db,"SELECT c.id,od.business_date AS date,COALESCE(e.name,'—') AS receiver,COALESCE(ig.name,'Other Credit') AS customer,c.receipt_no,c.amount,CASE WHEN es.id IS NULL THEN 0 ELSE 1 END AS cashier_income FROM collections c JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id LEFT JOIN employees e ON e.id=c.received_by AND e.branch_id=c.branch_id LEFT JOIN indent_groups ig ON ig.id=c.indent_group_id AND ig.branch_id=c.branch_id LEFT JOIN employee_shifts es ON es.id=c.employee_shift_id AND es.operational_day_id=od.id WHERE c.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=1 ORDER BY od.business_date,c.id LIMIT 10001",[$branch,$from,$to]);
    if(count($rows)+count($credits)>10000)cae_fail('Too many receipts. Narrow the date range.',409);
    // Group payment allocations once. A receipt with split tenders appears once per method, not once per full receipt.
    $allocs=dsr_rows($db,"SELECT c.id,COALESCE(pm.method_name,'Unspecified') AS mode,SUM(pa.amount) AS amount FROM collections c JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id JOIN payment_allocations pa ON pa.collection_id=c.id LEFT JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE c.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=1 AND pa.clearing_status IN (1,2) GROUP BY c.id,pm.method_name ORDER BY c.id,pm.method_name",[$branch,$from,$to]);
    $by=[];foreach($allocs as $a)$by[$a['id']][]=$a;
    $mismatches=0;
    foreach($credits as $c){$base=['date'=>$c['date'],'receiver'=>$c['receiver'],'type'=>'Credit Customer Collections','notes'=>$c['receipt_no'],'customer'=>$c['customer'],'credit'=>1,'cashier_income'=>(int)$c['cashier_income']];$total=(int)round((float)$c['amount']*100);$parts=$by[$c['id']]??[];$allocated=0;foreach($parts as $a)$allocated+=(int)round((float)$a['amount']*100);
        if($allocated>$total||$allocated<0){$mismatches++;$rows[]=$base+['mode'=>'Unspecified','amount'=>$total/100];continue;}
        foreach($parts as $a)$rows[]=$base+['mode'=>$a['mode'],'amount'=>(float)$a['amount']];
        if($allocated<$total||!$parts)$rows[]=$base+['mode'=>'Unspecified','amount'=>($total-$allocated)/100];
    }
    if(count($rows)>20000)cae_fail('Too many payment lines. Narrow the date range.',409);
    usort($rows,static fn($a,$b)=>strcmp($a['date'],$b['date']));
    $settings=json_decode((string)dsr_one($db,"SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='other_income_types_v1' LIMIT 1",[$branch]),true);
    $types=['Credit Customer Collections'];
    foreach(($settings['types']??[]) as $item)if(is_array($item)&&isset($item['name']))$types[]=(string)$item['name'];
    $modes=array_column(dsr_rows($db,'SELECT pm.method_name FROM payment_methods pm JOIN branches b ON b.id=? WHERE pm.status=1 AND (pm.company_id IS NULL OR pm.company_id=b.company_id) ORDER BY pm.method_name',[$branch]),'method_name');
    return ['rows'=>$rows,'mismatches'=>$mismatches,'types'=>array_values(array_unique($types)),'modes'=>$modes];
}
try{if(request_method()!=='GET')cae_fail('Read only.',405);$access=require_permission('report-all-incomes.php',ACTION_VIEW);$db=db();$branch=cae_scope($db,$access['user']);if(isset($_GET['export_action'])){$a=cae_int($_GET['export_action'],'export');if(!in_array($a,[5,6,7,8,9],true))cae_fail('Invalid export.');require_permission('report-all-incomes.php',$a);json_success('Export verified.');exit;}$allowed=array_map('intval',$access['actions']);$view=$_GET['view']??'setup';$modes=dsr_rows($db,'SELECT DISTINCT pm.method_name name FROM payment_methods pm JOIN branches b ON b.id=? WHERE (pm.company_id IS NULL OR pm.company_id=b.company_id) ORDER BY name',[$branch]);$types=dsr_rows($db,'SELECT DISTINCT income_type_name name FROM other_income_receipts WHERE branch_id=? ORDER BY name',[$branch]);$settings=json_decode((string)dsr_one($db,"SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='other_income_types_v1'",[$branch]),true);foreach(($settings['types']??[]) as $t)$types[]=['name'=>$t['name']];$types[]=['name'=>'Credit Customer Collections'];$opts=fn($a)=>array_map(fn($n)=>['id'=>$n,'name'=>$n],array_values(array_unique(array_column($a,'name'))));if($view==='setup'){json_success('Options',['mode'=>$opts($modes),'type'=>$opts($types),'allowed_actions'=>$allowed]);exit;}$from=cae_date($_GET['from']??null,'Start Date');$to=cae_date($_GET['to']??null,'End Date');if($from>$to)cae_fail('Invalid date range.');$d=dsr_income_range($db,$branch,$from,$to);$rows=[];$secondary=[];$office=0;$cashier=0;$credit=0;foreach($d['rows'] as $r){if(($_GET['include']??'1')==='0'&&$r['credit'])continue;if(!empty($_GET['mode'])&&$r['mode']!==$_GET['mode'])continue;if(!empty($_GET['type'])&&$r['type']!==$_GET['type'])continue;if($r['credit']){$credit+=(float)$r['amount'];$r['type']='Payment Collections - '.($r['customer']??'Other Credit');}if($r['cashier_income']){$secondary[]=$r;$cashier+=(float)$r['amount'];}else{$rows[]=$r;$office+=(float)$r['amount'];}}json_success('Loaded',['rows'=>$rows,'secondary'=>$secondary,'stats'=>[$office+$cashier,$office-($credit-array_sum(array_map(static fn($r)=>$r['credit']?(float)$r['amount']:0,$secondary))),$cashier,$credit]]);}catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());error_log($e->getMessage());json_error('Unable to load report.',500);}