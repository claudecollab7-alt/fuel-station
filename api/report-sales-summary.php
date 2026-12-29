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
    $access=require_permission('report-sales-summary.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ssr_fail('Sales Summary is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-sales-summary.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $rows=function($sql,$args)use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $db->beginTransaction();
    $snap=$rows('SELECT c.closing_json,c.difference_amount FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2',[$branch,$from,$to]);
    $fuel=[];$pay=[];$short=0;$excess=0;$warnings=[];$complete=true;
    $methods=array_column($rows('SELECT id,method_code,method_name FROM payment_methods WHERE company_id=? OR company_id IS NULL',[$company]),null,'id');
    $wallet=array_column($rows('SELECT id,wallet_name FROM wallet_accounts WHERE branch_id=?',[$branch]),'wallet_name','id');
    $card=array_column($rows('SELECT id,machine_name FROM swiping_machines WHERE branch_id=?',[$branch]),'machine_name','id');
    $add=function($name,$amount)use(&$pay){$pay[$name]=($pay[$name]??0)+round((float)$amount*100);};
    foreach($snap as $s){$j=json_decode($s['closing_json'],true);if(!is_array($j)||!isset($j['summary']['fuel']['rows'])){$complete=false;continue;}
      foreach($j['summary']['fuel']['rows'] as $r){$n=$r['fuel']??'Unknown fuel';if(!isset($fuel[$n]))$fuel[$n]=['name'=>$n,'quantity'=>0,'amount'=>0];$fuel[$n]['quantity']+=(float)($r['litres']??0);if(!isset($r['amount']))$complete=false;else $fuel[$n]['amount']+=round((float)$r['amount']*100);}
      foreach(($j['tenders']??[]) as $id=>$amount){$m=$methods[$id]??['method_code'=>'','method_name'=>'Payment '.$id];$remaining=(float)$amount;if(in_array($m['method_code'],['UPI','CARD'],true)){foreach(($j['tender_details'][$id]??[]) as $d){$v=min(max(0,$remaining),max(0,(float)($d['amount']??0)));$map=$m['method_code']==='UPI'?$wallet:$card;$add($m['method_name'].' / '.($map[$d['provider_id']??0]??'Unspecified provider'),$v);$remaining-=$v;}}if(abs($remaining)>0.0001)$add($m['method_code']==='CASH'?'Cash (declared)':$m['method_name'],$remaining);}
      $diff=(float)$s['difference_amount'];$short+=max(0,-$diff);$excess+=max(0,$diff);
    }
    $credit=$rows('SELECT COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) amount FROM indent_issues ii JOIN operational_days od ON od.id=ii.operational_day_id JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN indent_groups ig ON ig.id=ic.indent_group_id AND ig.branch_id=od.branch_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND ii.status=1',[$branch,$from,$to])[0]['amount'];
    $expense=$rows('SELECT COALESCE(SUM(amount),0) amount FROM expenses WHERE branch_id=? AND DATE(expense_date) BETWEEN ? AND ? AND employee_shift_id IS NOT NULL AND status=1',[$branch,$from,$to])[0]['amount'];
    $lube=$rows('SELECT COALESCE(SUM(grand_total),0) amount FROM lube_sales WHERE branch_id=? AND sale_date BETWEEN ? AND ?',[$branch,$from,$to])[0]['amount'];
    $pending=$rows('SELECT COUNT(*) n FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id LEFT JOIN cashier_shift_closings c ON c.shift_id=es.id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND es.status<>3 AND (c.status IS NULL OR c.status<>2)',[$branch,$from,$to])[0]['n'];
    $base=$rows('SELECT amount,balance_date FROM cash_opening_balances WHERE branch_id=?',[$branch]);$opening=($base && $base[0]['balance_date']===(new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d'))?(float)$base[0]['amount']:null;
    $sales=[];$margin=[];$total=0;$litres=0;foreach($fuel as $r){$r['amount']/=100;$total+=$r['amount'];$litres+=$r['quantity'];$sales[]=$r;$margin[]=['name'=>$r['name'],'quantity'=>$r['quantity'],'amount'=>null];}
    $sales[]=['name'=>'Lubes Sale (all products)','quantity'=>null,'amount'=>(float)$lube];$margin[]=['name'=>'Lube Profit','quantity'=>null,'amount'=>null,'lube'=>true];
    $payments=[];foreach($pay as $n=>$v)$payments[]=['name'=>$n,'amount'=>$v/100];$payments[]=['name'=>'Credit Sale (posted)','amount'=>(float)$credit];$payments[]=['name'=>'Cashier Expenses','amount'=>(float)$expense];
    if($pending)$warnings[]=$pending.' unfinalized duties excluded from meter sales and tender declarations.';if(!$complete)$warnings[]='Some finalized meter snapshots are incomplete; sales total is unavailable.';
    $warnings[]='Historical fuel margins and lubricant sale cost snapshots are not available; profit is not estimated. Barrel sales are not separately measured in this schema. Closing cash is not reconciled by the existing DSR.';
    $db->commit();json_success('Sales Summary loaded.',['from'=>$from,'to'=>$to,'sales'=>$sales,'payments'=>$payments,'margin'=>$margin,'total'=>$complete?round($total+(float)$lube,2):null,'litres'=>$complete?round($litres,3):null,'credit'=>(float)$credit,'excess'=>round($excess,2),'shortage'=>round($short,2),'opening'=>$opening,'closing'=>null,'warnings'=>$warnings,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Sales Summary: '.$e->getMessage());json_error('Unable to load Sales Summary.',500);}
