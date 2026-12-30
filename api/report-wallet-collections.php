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
 $menu='report-wallet-collections.php';$access=require_permission($menu,ACTION_VIEW);$db=db();$branch=cae_scope($db,$access['user']);
 if(isset($_GET['export_action'])){$a=cae_int($_GET['export_action'],'export');if(!in_array($a,[5,6,7,8,9],true))cae_fail('Invalid export.');require_permission($menu,$a);json_success('Export verified.');exit;}
 $shifts=dsr_rows($db,'SELECT id,shift_name name FROM work_shifts WHERE branch_id=? ORDER BY shift_name',[$branch]);
 if(($_GET['view']??'setup')==='setup'){json_success('Options',['allowed_actions'=>array_map('intval',$access['actions']),'shift'=>$shifts]);exit;}
 $from=cae_date($_GET['from']??null,'Start Date');$to=cae_date($_GET['to']??null,'End Date');if($from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)cae_fail('Select up to 366 days.');
 $shift=cae_int($_GET['shift']??0,'shift');if($shift&&!in_array($shift,array_map('intval',array_column($shifts,'id')),true))cae_fail('Invalid shift.');
 $methods=dsr_rows($db,"SELECT pm.id FROM payment_methods pm JOIN branches b ON b.id=? WHERE pm.method_code='UPI' AND (pm.company_id=b.company_id OR pm.company_id IS NULL)",[$branch]);
 $providers=[];foreach(dsr_rows($db,'SELECT id,wallet_name,provider_name FROM wallet_accounts WHERE branch_id=?',[$branch]) as $r)$providers[(int)$r['id']]=$r['provider_name']?:$r['wallet_name'];
 $args=[$branch,$from,$to];$filter='';if($shift){$filter=' AND es.work_shift_id=?';$args[]=$shift;}
 $snap=dsr_rows($db,"SELECT es.id,e.name receiver,od.business_date date,c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2 $filter ORDER BY od.business_date,es.id LIMIT 10001",$args);
 if(count($snap)>10000)cae_fail('Narrow the date range.');$rows=[];$seen=[];
 foreach($snap as $s){if(isset($seen[$s['id']]))cae_fail('Multiple finalized snapshots for a duty.');$seen[$s['id']]=true;$j=json_decode($s['closing_json'],true,512,JSON_THROW_ON_ERROR);foreach($methods as $m){$id=$m['id'];$details=$j['tender_details'][$id]??[];if(abs(array_sum(array_column($details,'amount'))+(float)($j['summary']['financial']['credit_tenders'][$id]??0)-(float)($j['tenders'][$id]??0))>0.01)cae_fail('Wallet tender details are incomplete. Reconcile the closing first.');foreach($details as $r){$pid=(int)($r['provider_id']??0);$rows[]=['source'=>'duty','provider'=>'p'.$pid,'name'=>$providers[$pid]??'Unspecified wallet provider','date'=>$s['date'],'receiver'=>$s['receiver'],'slips'=>$r['slips']??null,'amount'=>(float)$r['amount'],'notes'=>$r['notes']??''];}}}
 $receipts=dsr_rows($db,"SELECT c.id,od.business_date date,COALESCE(e.name,'—') receiver,c.receipt_no,c.amount,COALESCE((SELECT SUM(a.amount) FROM collection_allocations a WHERE a.collection_id=c.id),0) allocated, x.pid, x.card FROM collections c JOIN (SELECT pa.collection_id,pa.wallet_id pid,SUM(pa.amount) card FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.clearing_status IN (1,2) AND pm.method_code='UPI' GROUP BY pa.collection_id,pa.wallet_id) x ON x.collection_id=c.id JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id LEFT JOIN employees e ON e.id=c.received_by AND e.branch_id=c.branch_id LEFT JOIN employee_shifts es ON es.id=c.employee_shift_id AND es.operational_day_id=od.id WHERE c.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=1 AND c.indent_group_id IS NOT NULL $filter ORDER BY od.business_date,c.id LIMIT 10001",$args);
 if(count($receipts)>10000)cae_fail('Narrow the date range.');
 foreach($receipts as $r){$card=round((float)$r['card'],2);if($card<=0)continue;$total=round((float)$r['amount'],2);$allocated=round((float)$r['allocated'],2);if($allocated<0||$allocated>$total||$card>$total)cae_fail('Invalid receipt allocation: '.$r['receipt_no']);if($allocated>0&&$allocated<$total&&$card!=$total)cae_fail('Mixed-tender partial allocation cannot be classified: '.$r['receipt_no']);$bill=$allocated===$total?$card:($card===$total?$allocated:0);foreach(['bill'=>$bill,'advance'=>$card-$bill] as $source=>$amount){if($amount<=0)continue;$rows[]=['source'=>$source,'provider'=>$r['pid']?'p'.(int)$r['pid']:'unknown','name'=>$providers[(int)$r['pid']]??'Wallet (provider not recorded)','date'=>$r['date'],'receiver'=>$r['receiver'],'slips'=>null,'amount'=>$amount,'notes'=>$r['receipt_no']];}}
 $groups=[];$stats=['duty'=>0,'bill'=>0,'advance'=>0];foreach($rows as $r){$key=$r['source'].'/'.$r['provider'];if(!isset($groups[$key]))$groups[$key]=['source'=>$r['source'],'provider'=>$r['provider'],'name'=>$r['name'],'count'=>0,'amount'=>0];$groups[$key]['count']++;$groups[$key]['amount']+=$r['amount'];$stats[$r['source']]+=$r['amount'];}
 json_success('Loaded',['rows'=>$rows,'groups'=>array_values($groups),'stats'=>$stats]);
} catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());error_log($e->getMessage());json_error('Unable to load wallet collections.',500);}
