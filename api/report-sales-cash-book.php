<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function cl_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function cl_scope(PDO $db,array $user): int {
    if ((int)($user['role_type']??0)===2) cl_fail('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1) cl_fail('Your login is not assigned to a branch.',403);
    $q=$db->prepare('SELECT 1 FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1 LIMIT 1');
    $q->execute([$branch]);if(!$q->fetchColumn())cl_fail('Branch or business is inactive.',403);
    return $branch;
}
function cl_has(PDO $db,string $table): bool {
    $q=$db->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1');
    $q->execute([$table]);return (bool)$q->fetchColumn();
}
function cl_date(mixed $value,string $label): string {
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))cl_fail('Invalid '.$label.'.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$date||$date->format('Y-m-d')!==$value||$value<'2000-01-01')cl_fail('Invalid '.$label.'.');
    return $value;
}
/** Sum DECIMAL amounts per business date in integer paise (no float money). */
function cl_sum(PDO $db,string $sql,array $params): array {
    $q=$db->prepare($sql);$q->execute($params);$out=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$out[$r['d']]=(int)round((float)$r['amt']*100);
    return $out;
}
function cl_money(int $paise): string { return number_format($paise/100,2,'.',''); }

try {
 if(request_method()!=='GET') cl_fail('Read-only report.',405);
 $route='report-sales-cash-book.php'; $access=require_permission($route,ACTION_VIEW); $db=db(); $branch=cl_scope($db,$access['user']);
 if(isset($_GET['export_action'])){ $a=filter_var($_GET['export_action'],FILTER_VALIDATE_INT); if(!in_array($a,[5,6,7,8,9],true))cl_fail('Invalid export.'); require_permission($route,$a); json_success('Export verified.');exit; }
 $view=$_GET['view']??'setup';
 if($view==='setup') { json_success('Options loaded.',['allowed_actions'=>array_values(array_map('intval',$access['actions']))]); exit; }
 if($view!=='rows')cl_fail('Unsupported view.',404);
 $from=cl_date($_GET['from']??null,'Start Date'); $to=cl_date($_GET['to']??null,'End Date'); if($from>$to)cl_fail('Invalid date range.');
 if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)cl_fail('Select a date range of up to 366 days.');

 $db->beginTransaction();
 // Opening cash baseline (Set Opening Balance > Cash Balance): cash on hand at the END of balance_date.
 $base=null;
 if(cl_has($db,'cash_opening_balances')){
    $q=$db->prepare('SELECT balance_date,amount FROM cash_opening_balances WHERE branch_id=? LIMIT 1');$q->execute([$branch]);$base=$q->fetch(PDO::FETCH_ASSOC)?:null;
 }
 // The running balance starts the day after the baseline; with no baseline it starts at zero on the first day with any activity.
 if($base){ $start=(new DateTimeImmutable($base['balance_date']))->modify('+1 day')->format('Y-m-d'); $balance=(int)round((float)$base['amount']*100); }
 else { $start=null; $balance=0; }
 $note=null;
 if($start===null){
    $q=$db->prepare('SELECT MIN(business_date) FROM operational_days WHERE branch_id=?');$q->execute([$branch]);$first=(string)$q->fetchColumn();
    $start=($first!==''&&$first<$from)?$first:$from;
    $note='No cash opening balance is saved (Set Opening Balance > Cash Balance); the ledger starts at 0.00.';
 } elseif($from<$start) $note='Dates on or before the cash opening balance date ('.$base['balance_date'].') show zeros; the ledger starts on '.$start.'.';
 // Running balance is computed from $start to $to; every date from $from to $to is always returned.
 $p=[$branch,$start,$to];
 if($to<$start)$p=[$branch,$to,$to];

 // 1) Cash handed over by cashiers at shift closing (closed duties only: shift closing status 2).
 $duty=cl_sum($db,'SELECT od.business_date AS d,SUM(ec.amount) AS amt FROM employee_cash_entries ec JOIN employee_shifts es ON es.id=ec.employee_shift_id JOIN cashier_shift_closings csc ON csc.shift_id=es.id AND csc.status=2 JOIN operational_days od ON od.id=es.operational_day_id WHERE ec.entry_type=2 AND od.branch_id=? AND od.business_date BETWEEN ? AND ? GROUP BY od.business_date',$p);

 // 2) All incomes received in CASH: other income receipts + credit-customer collections taken at the office.
 //    Collections taken by a cashier on duty are excluded: that cash is already inside the duty handover.
 $income=[];
 if(cl_has($db,'other_income_receipts'))$income=cl_sum($db,"SELECT od.business_date AS d,SUM(r.amount) AS amt FROM other_income_receipts r JOIN operational_days od ON od.id=r.operational_day_id AND od.branch_id=r.branch_id JOIN payment_methods pm ON pm.id=r.payment_method_id AND pm.method_code='CASH' WHERE r.branch_id=? AND od.business_date BETWEEN ? AND ? AND r.status=1 GROUP BY od.business_date",$p);
 $coll=cl_sum($db,"SELECT od.business_date AS d,SUM(pa.amount) AS amt FROM collections c JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id JOIN payment_allocations pa ON pa.collection_id=c.id AND pa.clearing_status IN (1,2) JOIN payment_methods pm ON pm.id=pa.payment_method_id AND pm.method_code='CASH' LEFT JOIN employee_shifts es ON es.id=c.employee_shift_id AND es.operational_day_id=od.id WHERE c.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=1 AND es.id IS NULL GROUP BY od.business_date",$p);
 foreach($coll as $d=>$v)$income[$d]=($income[$d]??0)+$v;

 // 3) Office expenses paid in CASH (not cashier expenses, which are already netted in the duty cash).
 $expense=cl_sum($db,"SELECT od.business_date AS d,SUM(pa.amount) AS amt FROM payment_allocations pa JOIN expenses e ON e.id=pa.expense_id JOIN operational_days od ON od.id=e.operational_day_id AND od.branch_id=e.branch_id JOIN payment_methods pm ON pm.id=pa.payment_method_id AND pm.method_code='CASH' WHERE e.branch_id=? AND od.business_date BETWEEN ? AND ? AND e.employee_shift_id IS NULL AND e.status=1 AND pa.clearing_status IN (1,2) GROUP BY od.business_date",$p);

 // 4) Cash deposited to bank from the Day Book (posted, not reversed).
 $deposit=[];
 if(cl_has($db,'day_book_bank_deposits'))$deposit=cl_sum($db,'SELECT od.business_date AS d,SUM(dp.amount) AS amt FROM day_book_bank_deposits dp JOIN operational_days od ON od.id=dp.operational_day_id AND od.branch_id=dp.branch_id WHERE dp.branch_id=? AND od.business_date BETWEEN ? AND ? AND dp.status=1 GROUP BY od.business_date',$p);

 $rows=[];$last=new DateTimeImmutable($to);
 for($day=new DateTimeImmutable($from);$day<=$last;$day=$day->modify('+1 day')){
    $d=$day->format('Y-m-d');
    if($d<$start){$rows[]=['date'=>$d,'opening'=>'0.00','duty_cash'=>'0.00','incomes'=>'0.00','expenses'=>'0.00','bank_deposit'=>'0.00','closing'=>'0.00'];continue;}
    break;
 }
 if($day<=$last){
  // Carry the balance from $start up to $day, then emit each remaining date.
  for($c=new DateTimeImmutable($start);$c<=$last;$c=$c->modify('+1 day')){
    $d=$c->format('Y-m-d');$a=$duty[$d]??0;$b=$income[$d]??0;$x=$expense[$d]??0;$e=$deposit[$d]??0;
    $open=$balance;$balance=$open+$a+$b-$x-$e;
    if($d<$from)continue;
    $rows[]=['date'=>$d,'opening'=>cl_money($open),'duty_cash'=>cl_money($a),'incomes'=>cl_money($b),'expenses'=>cl_money($x),'bank_deposit'=>cl_money($e),'closing'=>cl_money($balance)];
  }
 }
 $cashRows=$rows;
 $sum=static fn($key)=>round(array_sum(array_column($cashRows,$key)),2);
 $opening=$cashRows[0]['opening']??null;$closing=$cashRows[count($cashRows)-1]['closing']??null;
 if($base && $from<$start){$opening=null;if($to<$start)$closing=$to===$base['balance_date']?$base['amount']:null;}
 $cash=[['name'=>'Opening Cash Balance','amount'=>$opening],['name'=>'All Incomes - Cash (including office credit collections)','amount'=>$sum('incomes')],['name'=>'Cash Deposit To Bank','amount'=>$sum('bank_deposit')],['name'=>'Cash Received From Duties','amount'=>$sum('duty_cash')],['name'=>'Office Expenses - Cash','amount'=>$sum('expenses')],['name'=>'Closing Cash Balance','amount'=>$closing]];
 $activity=[];$put=static function($name,$amount)use(&$activity){$activity[]=['name'=>$name,'amount'=>$amount];};
 $scalar=static function($sql,$params)use($db){$q=$db->prepare($sql);$q->execute($params);return (float)$q->fetchColumn();};
 $p=[$branch,$from,$to];$company=(int)$access['user']['company_id'];
 $allIncome=$scalar('SELECT COALESCE(SUM(r.amount),0) FROM other_income_receipts r JOIN operational_days od ON od.id=r.operational_day_id AND od.branch_id=r.branch_id WHERE r.branch_id=? AND od.business_date BETWEEN ? AND ? AND r.status=1',$p)+$scalar('SELECT COALESCE(SUM(c.amount),0) FROM collections c JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id WHERE c.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=1',$p);
 $office=$scalar("SELECT COALESCE(SUM(e.amount),0) FROM expenses e JOIN operational_days od ON od.id=e.operational_day_id AND od.branch_id=e.branch_id WHERE e.branch_id=? AND od.business_date BETWEEN ? AND ? AND e.status=1 AND e.employee_shift_id IS NULL AND e.expense_kind IN ('office','salary')",$p);
 $lube=$scalar('SELECT COALESCE(SUM(grand_total),0) FROM lube_sales WHERE branch_id=? AND sale_date BETWEEN ? AND ?',$p);
 $credit=$scalar('SELECT COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) FROM indent_issues ii JOIN operational_days od ON od.id=ii.operational_day_id JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN indent_groups ig ON ig.id=ic.indent_group_id AND ig.branch_id=od.branch_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND ii.status=1',$p);
 $fetch=static function($sql,$params)use($db){$q=$db->prepare($sql);$q->execute($params);return $q->fetchAll(PDO::FETCH_ASSOC);};
 $methods=array_column($fetch('SELECT id,method_code,method_name FROM payment_methods WHERE company_id=? OR company_id IS NULL',[$company]),null,'id');
 $wallet=array_column($fetch('SELECT id,wallet_name FROM wallet_accounts WHERE branch_id=?',[$branch]),'wallet_name','id');
 $card=array_column($fetch('SELECT id,machine_name FROM swiping_machines WHERE branch_id=?',[$branch]),'machine_name','id');
 $pay=['Cash Sales (declared)'=>0,'Cheque Sale'=>0];$fuel=0;$complete=true;
 foreach($fetch('SELECT c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2',$p) as $r){$j=json_decode($r['closing_json'],true);if(!isset($j['summary']['fuel']['rows'])){$complete=false;continue;}foreach($j['summary']['fuel']['rows'] as $f){if(!isset($f['amount']))$complete=false;else $fuel+=(int)round($f['amount']*100);}foreach($j['tenders']??[] as $id=>$v){$m=$methods[$id]??['method_code'=>'','method_name'=>'Payment '.$id];$code=$m['method_code'];$n=match($code){'CASH'=>'Cash Sales (declared)','CHEQUE'=>'Cheque Sale',default=>$m['method_name']};$remaining=(int)round($v*100);if(in_array($code,['UPI','CARD'],true)){foreach($j['tender_details'][$id]??[] as $d){$a=min(max(0,$remaining),max(0,(int)round(($d['amount']??0)*100)));$map=$code==='UPI'?$wallet:$card;$label=$n.' / '.($map[$d['provider_id']??0]??'Unspecified');$pay[$label]=($pay[$label]??0)+$a;$remaining-=$a;}}$pay[$n]=($pay[$n]??0)+$remaining;}}
 foreach($pay as $n=>$v)$put($n,$v/100);$put('All Incomes',$allIncome);$put('Credit Sale Total',$credit);$put('Lubes Sale',$lube);$put('Office Expenses',$office);$total=$complete?round($fuel/100+$lube,2):null;$put('Total Sale Amount',$total);
 $pending=$scalar('SELECT COUNT(*) FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id LEFT JOIN cashier_shift_closings c ON c.shift_id=es.id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND es.status<>3 AND (c.status IS NULL OR c.status<>2)',$p);
 $notes=array_filter([$note,$pending?"$pending unfinalized duties excluded from finalized sales and duty cash.":null,!$complete?'Incomplete meter snapshots; sales total unavailable.':null,'Cash book follows existing cash ledger scope; tender declarations are not additional sales.']);
 $db->commit();json_success('Loaded',['activity'=>$activity,'cash'=>$cash,'stats'=>[$total,$sum('duty_cash'),$office,$closing],'note'=>implode(' ',$notes),'allowed_actions'=>array_map('intval',$access['actions'])]);
} catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500)json_error($e->getMessage(),$e->getCode());else{error_log('Cash ledger: '.$e->getMessage());json_error('Unable to load cash ledger report.',500);}}
