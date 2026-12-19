<?php
/** Read-only cashier shortages report. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function ssr_fail(string $message,int $code=422): never {throw new RuntimeException($message,$code);}
function ssr_date(mixed $value,string $label): string {
    if(!is_string($value)) ssr_fail('Select a valid '.$label.'.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$d || $d->format('Y-m-d')!==$value || $value<'2000-01-01') ssr_fail('Select a valid '.$label.'.');
    return $value;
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
function dsr_shortage_range(PDO $db,int $branch,string $from,string $to,int $employee):array {
    if($employee && !dsr_one($db,'SELECT 1 FROM employees WHERE branch_id=? AND id=?',[$branch,$employee]))ssr_fail('Invalid cashier filter.',403);
    $cashiers=dsr_rows($db,'SELECT id,name FROM employees WHERE branch_id=? ORDER BY name,id',[$branch]);
    $sql='SELECT od.business_date AS date,e.name AS cashier,c.difference_amount AS amount,c.notes,es.id AS source_id,1 AS kind FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id WHERE od.branch_id=? AND c.status=2 AND es.status=2 AND od.business_date<=? AND (?=0 OR e.id=?)';
    $args=[$branch,$to,$employee,$employee];
    $hasIncome=dsr_has($db,'other_income_receipts');
    if($hasIncome){$sql.=" UNION ALL SELECT od.business_date,e.name,r.amount,r.notes,r.id,2 FROM other_income_receipts r JOIN operational_days od ON od.id=r.operational_day_id AND od.branch_id=r.branch_id JOIN employees e ON e.id=r.employee_id AND e.branch_id=r.branch_id WHERE r.branch_id=? AND r.status=1 AND r.receipt_kind='shortage_return' AND od.business_date<=? AND (?=0 OR e.id=?)";$args=array_merge($args,[$branch,$to,$employee,$employee]);}
    $opening=(int)round((float)dsr_one($db,'SELECT COALESCE(SUM(amount),0) FROM ('.$sql.') x WHERE date<?',array_merge($args,[$from]))*100);
    $entries=dsr_rows($db,'SELECT * FROM ('.$sql.') x WHERE date>=? ORDER BY date,kind,source_id LIMIT 10001',array_merge($args,[$from]));
    if(count($entries)>10000)ssr_fail('Too many records. Narrow the date range.',409);
    $balance=$opening;$rows=[['date'=>$from,'cashier'=>'Opening Balance','amount'=>null,'balance'=>$balance/100,'notes'=>'','kind'=>'opening']];
    foreach($entries as $r){$change=(int)round((float)$r['amount']*100);$balance+=$change;$rows[]=['date'=>$r['date'],'cashier'=>$r['cashier'],'amount'=>$change/100,'balance'=>$balance/100,'kind'=>(int)$r['kind']===2?'return':'duty','notes'=>((int)$r['kind']===2?'Shortage return'.($r['notes']?' — ':''):'').($r['notes']??'')];}
    
    return ['rows'=>$rows,'cashiers'=>$cashiers,'total'=>($balance-$opening)/100,'closing'=>$balance/100,'has_returns'=>$hasIncome];
}
try{
    if(request_method()!=='POST')ssr_fail('Use POST with JSON report filters. This report is read-only.',405);
    $access=require_permission('report-cashiers-shortages.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ssr_fail('Cashier Shortages is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-cashiers-shortages.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $employee=filter_var($input['cashier']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if(($input['cashier']??'')==='')$employee=0;
    if($employee===false)ssr_fail('Invalid cashier filter.');
    $db->beginTransaction();
    $data=dsr_shortage_range($db,$branch,$from,$to,(int)$employee);
    $db->commit();
    $data['options']=['cashier'=>$data['cashiers']];
    $data['allowed_actions']=array_map('intval',$access['actions']);
    json_success('Cashier Shortages loaded.',$data);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Cashier Shortages: '.$e->getMessage());json_error('Unable to load Cashier Shortages.',500);}
