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
 $access=require_permission('report-cheque-collections.php',ACTION_VIEW);$db=db();$branch=cae_scope($db,$access['user']);
 if(isset($_GET['export_action'])){$action=cae_int($_GET['export_action'],'export');if(!in_array($action,[5,6,7,8,9],true))cae_fail('Invalid export.');require_permission('report-cheque-collections.php',$action);json_success('Export verified.');exit;}
 if(($_GET['view']??'setup')==='setup'){json_success('Options',['allowed_actions'=>array_map('intval',$access['actions'])]);exit;}
 $from=cae_date($_GET['from']??null,'Start Date');$to=cae_date($_GET['to']??null,'End Date');if($from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)cae_fail('Select a valid date range of up to 366 days.');
 $methods=dsr_rows($db,"SELECT pm.id FROM payment_methods pm JOIN branches b ON b.id=? WHERE pm.method_code='CHEQUE' AND (pm.company_id=b.company_id OR pm.company_id IS NULL)",[$branch]);
 $snap=dsr_rows($db,"SELECT es.id,es.employee_id,e.name receiver,od.business_date date,c.closed_at,c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2 ORDER BY od.business_date,es.id LIMIT 10001",[$branch,$from,$to]);
 if(count($snap)>10000)cae_fail('Narrow the date range.');
 $rows=[];$amount=0;$cashiers=[];
 foreach($snap as $s){
   $j=json_decode($s['closing_json'],true,512,JSON_THROW_ON_ERROR);
   foreach($methods as $m){
     $id=$m['id'];$sum=0;
     foreach(($j['tender_details'][$id]??[]) as $r){
       if(!is_numeric($r['amount']??null))cae_fail('Incomplete cheque payment details.');
       $v=round((float)$r['amount'],2);$sum+=$v;
       $rows[]=['date'=>$s['date'].($s['closed_at']?' '.substr($s['closed_at'],11,5):''),'receiver'=>$s['receiver'],'party'=>$r['party']??'','bank'=>$r['bank']??'','reference'=>$r['reference']??'','amount'=>$v,'cheque_date'=>$r['date']??'','notes'=>$r['notes']??''];
       $amount+=$v;$cashiers[$s['employee_id']]=true;
     }
     if(abs($sum+(float)($j['summary']['financial']['credit_tenders'][$id]??0)-(float)($j['tenders'][$id]??0))>0.01)cae_fail('Cheque details do not reconcile with declared amounts. Review duty history.');
   }
 }
 // Cheques received from credit customers (Credit Payments page and closing popup), read straight from the receipts.
 foreach(dsr_rows($db,"SELECT c.id,od.business_date date,COALESCE(e.name,'—') receiver,c.received_by,COALESCE(ig.name,'Customer') party,COALESCE(ba.bank_name,'') bank,COALESCE(pa.cheque_no,pa.reference_no,'') reference,pa.amount,pa.cheque_date,c.receipt_no,c.status AS rstatus FROM payment_allocations pa JOIN collections c ON c.id=pa.collection_id JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id JOIN payment_methods pm ON pm.id=pa.payment_method_id AND pm.method_code='CHEQUE' LEFT JOIN employees e ON e.id=c.received_by AND e.branch_id=c.branch_id LEFT JOIN indent_groups ig ON ig.id=c.indent_group_id LEFT JOIN bank_accounts ba ON ba.id=pa.cheque_bank_account_id WHERE c.branch_id=? AND c.status IN (1,3) AND pa.clearing_status IN (1,2) AND od.business_date BETWEEN ? AND ? ORDER BY od.business_date,c.id LIMIT 10001",[$branch,$from,$to]) as $r){
   $v=round((float)$r['amount'],2);$rows[]=['date'=>$r['date'],'receiver'=>$r['receiver'],'party'=>$r['party'],'bank'=>$r['bank'],'reference'=>$r['reference'],'amount'=>$v,'cheque_date'=>$r['cheque_date']??'','notes'=>'Credit payment '.$r['receipt_no'].((int)$r['rstatus']===3?' (Pending)':'')];
   $amount+=$v;$cashiers[$r['received_by']]=true;
 }
 json_success('Loaded',['rows'=>$rows,'stats'=>[round($amount,2),count($rows),count($cashiers),count($rows)?round($amount/count($rows),2):0]]);
} catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());error_log($e->getMessage());json_error('Unable to load Cheque report.',500);}
