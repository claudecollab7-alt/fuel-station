<?php
/** Read-only cumulative DSR report. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function ssr_fail(string $message,int $code=422): never {throw new RuntimeException($message,$code);}
function ssr_date(mixed $value,string $label): string {
    if(!is_string($value)) ssr_fail('Select a valid '.$label.'.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$d || $d->format('Y-m-d')!==$value || $value<'2000-01-01') ssr_fail('Select a valid '.$label.'.');
    return $value;
}
try{
    if(request_method()!=='POST')ssr_fail('Use POST with JSON report filters. This report is read-only.',405);
    $access=require_permission('report-cashiers-duty.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ssr_fail('Cashier Duty is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-cashiers-duty.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $rows=function($sql,$args)use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $options=['fuel'=>$rows('SELECT DISTINCT f.id,f.name FROM fuel_types f JOIN fuel_guns g ON g.fuel_type_id=f.id WHERE g.branch_id=? AND f.company_id=? ORDER BY f.name',[$branch,$company]),'cashier'=>$rows('SELECT id,name FROM employees WHERE branch_id=? AND (staff_type=3 OR EXISTS(SELECT 1 FROM employee_shifts es WHERE es.employee_id=employees.id)) ORDER BY name',[$branch]),'shift'=>$rows('SELECT id,shift_name name FROM work_shifts WHERE branch_id=? ORDER BY shift_name',[$branch])];
    unset($options['fuel']);$filters=[];foreach($options as $k=>$opts){$v=$input[$k]??'';if($v==='')continue;$id=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!in_array($id,array_map('intval',array_column($opts,'id')),true))ssr_fail('Invalid '.$k.' filter.');$filters[$k]=$id;}
    $where='od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2';$args=[$branch,$from,$to];foreach(['cashier'=>'es.employee_id','shift'=>'es.work_shift_id'] as $k=>$col){if(isset($filters[$k])){$where.=" AND $col=?";$args[]=$filters[$k];}}
    unset($options['fuel']);
    $db->beginTransaction();
    $methods=array_column($rows('SELECT id,method_code,method_name FROM payment_methods WHERE company_id=? OR company_id IS NULL',[$company]),null,'id');
    $snap=$rows("SELECT es.id,es.employee_id,e.name cashier,od.business_date,es.started_at,c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id WHERE $where ORDER BY od.business_date,es.started_at,es.id",$args);
    $out=[];
    foreach($snap as $s){
        $j=json_decode($s['closing_json'],true);$fuel=$j['summary']['fuel']['rows']??null;$f=$j['summary']['financial']??null;
        if(!is_array($fuel)||!is_array($f)||!is_array($j['tenders']??null))ssr_fail('A finalized duty has incomplete snapshot details.');
        $x=['cashier_id'=>(int)$s['employee_id'],'cashier'=>$s['cashier'],'date'=>$s['business_date'],'guns'=>'','quantity'=>0,'amount'=>0,'cash'=>0,'petro'=>0,'card'=>0,'wallet'=>0,'cheque'=>0,'other'=>0];$guns=[];
        foreach($fuel as $r){foreach(['litres','amount'] as $k)if(!isset($r[$k])||!is_numeric($r[$k]))ssr_fail('Incomplete finalized sales values.');$x['quantity']+=(float)$r['litres'];$x['amount']+=(float)$r['amount'];$guns[]=(string)($r['name']??$r['gun_code']??$r['gun']??'');}
        $x['guns']=implode(', ',array_unique(array_filter($guns)));
        foreach(['credit'=>'credit_issued','lubes'=>'lube_sales'] as $k=>$v){if(!isset($f[$v])||!is_numeric($f[$v]))ssr_fail('Incomplete finalized financial values.');$x[$k]=(float)$f[$v];}
        if(!isset($f['adjustment_sums']['cashier_expense']))ssr_fail('Incomplete finalized expense values.');$x['expenses']=(float)$f['adjustment_sums']['cashier_expense'];
        foreach($j['tenders'] as $id=>$value){if(!is_numeric($value))ssr_fail('Invalid finalized tender.');$m=$methods[$id]??[];$code=strtoupper($m['method_code']??'');$name=strtolower($m['method_name']??'');$key=match(true){$code==='CASH'=>'cash',$code==='CHEQUE'=>'cheque',str_contains($name,'petro')||str_contains($name,'drivetrack')=>'petro',$code==='CARD'=>'card',in_array($code,['UPI','WALLET'],true)=>'wallet',default=>'other'};$x[$key]+=(float)$value;}
        $x['amount']=round($x['amount'],2);$x['quantity']=round($x['quantity'],3);$out[]=$x;
    }
    $db->commit();json_success('Cashier Duty loaded.',['rows'=>$out,'options'=>$options,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Cashier Duty: '.$e->getMessage());json_error('Unable to load Cashier Duty.',500);}
