<?php
/** Read-only posted credit collection report. */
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
    $access=require_permission('report-fuel-sales.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ssr_fail('Fuel Sales is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-fuel-sales.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $rows=function($sql,$args)use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $db->beginTransaction();
    $args=[$branch,$from,$to];
    $days=$rows('SELECT business_date FROM operational_days WHERE branch_id=? AND business_date BETWEEN ? AND ? ORDER BY business_date',$args);
    $data=[];foreach($days as $d)$data[$d['business_date']]=['date'=>$d['business_date'],'fuel'=>[],'payments'=>[],'lubes'=>0,'credit'=>0,'income'=>0,'expense'=>0,'difference'=>0,'total'=>0,'quantity'=>0,'testing'=>0];
    $fuels=array_column($rows('SELECT name FROM fuel_types WHERE company_id=? ORDER BY id',[$company]),'name');
    $methods=array_column($rows('SELECT id,method_code,method_name FROM payment_methods WHERE company_id=? OR company_id IS NULL',[$company]),null,'id');
    $wallet=array_column($rows('SELECT id,wallet_name FROM wallet_accounts WHERE branch_id=?',[$branch]),'wallet_name','id');
    $card=array_column($rows('SELECT id,machine_name FROM swiping_machines WHERE branch_id=?',[$branch]),'machine_name','id');
    $payments=['Cash'];foreach($methods as $m)if($m['method_code']!=='CASH')$payments[]=$m['method_name'];
    $snap=$rows('SELECT od.business_date,c.closing_json,c.difference_amount FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2',$args);
    foreach($snap as $s){$d=&$data[$s['business_date']];$j=json_decode($s['closing_json'],true,512,JSON_THROW_ON_ERROR);$f=$j['summary']['fuel']['rows']??null;if(!is_array($f))ssr_fail('Incomplete finalized fuel snapshot.');
      foreach($f as $r){foreach(['opening','closing','testing','litres','amount'] as $k)if(!is_numeric($r[$k]??null))ssr_fail('Incomplete finalized fuel reading.');$n=(string)($r['fuel']??'Unknown');$fuels[]=$n;$v=$d['fuel'][$n]??['gross'=>0,'testing'=>0,'net'=>0,'amount'=>0];$v['gross']+=(float)$r['closing']-(float)$r['opening'];$v['testing']+=(float)$r['testing'];$v['net']+=(float)$r['litres'];$v['amount']+=(float)$r['amount'];$d['fuel'][$n]=$v;$d['total']+=(float)$r['amount'];$d['quantity']+=(float)$r['litres'];$d['testing']+=(float)$r['testing'];}
      $add=function($n,$v)use(&$d,&$payments){$payments[]=$n;$d['payments'][$n]=($d['payments'][$n]??0)+$v;};
      foreach(($j['tenders']??[]) as $id=>$amount){$m=$methods[$id]??['method_code'=>'','method_name'=>'Payment '.$id];$remaining=(float)$amount;if(in_array($m['method_code'],['UPI','CARD'],true)){foreach(($j['tender_details'][$id]??[]) as $detail){$v=min(max(0,$remaining),max(0,(float)($detail['amount']??0)));$map=$m['method_code']==='UPI'?$wallet:$card;$add($map[$detail['provider_id']??0]??$m['method_name'],$v);$remaining-=$v;}}if(abs($remaining)>0.0001)$add($m['method_code']==='CASH'?'Cash':$m['method_name'],$remaining);}
      $d['difference']+=(float)$s['difference_amount'];unset($d);
    }
    $queries=[
      'credit'=>'SELECT od.business_date date,SUM(ROUND(ii.quantity*ii.rate,2)) amount FROM indent_issues ii JOIN operational_days od ON od.id=ii.operational_day_id JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN indent_groups ig ON ig.id=ic.indent_group_id AND ig.branch_id=od.branch_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND ii.status=1 GROUP BY od.business_date',
      'expense'=>'SELECT od.business_date date,SUM(e.amount) amount FROM expenses e JOIN operational_days od ON od.id=e.operational_day_id AND od.branch_id=e.branch_id WHERE e.branch_id=? AND od.business_date BETWEEN ? AND ? AND e.status=1 GROUP BY od.business_date',
      'income'=>'SELECT od.business_date date,SUM(i.amount) amount FROM other_income_receipts i JOIN operational_days od ON od.id=i.operational_day_id AND od.branch_id=i.branch_id WHERE i.branch_id=? AND od.business_date BETWEEN ? AND ? AND i.status=1 GROUP BY od.business_date',
      'lubes'=>'SELECT sale_date date,SUM(grand_total) amount FROM lube_sales WHERE branch_id=? AND sale_date BETWEEN ? AND ? GROUP BY sale_date'];
    foreach($queries as $key=>$sql)foreach($rows($sql,$args) as $r)if(isset($data[$r['date']]))$data[$r['date']][$key]=(float)$r['amount'];
    foreach($data as &$d){$d['total']=round($d['total']+$d['lubes'],2);foreach($d['fuel'] as &$f)$f['price']=$f['net']>0?round($f['amount']/$f['net'],3):null;unset($f);}unset($d);
    $db->commit();json_success('Report loaded.',['rows'=>array_values($data),'fuels'=>array_values(array_unique($fuels)),'payments'=>array_values(array_unique($payments)),'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Fuel Sales: '.$e->getMessage());json_error('Unable to load Fuel Sales.',500);}
