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
 $route='report-cash-ledger.php'; $access=require_permission($route,ACTION_VIEW); $db=db(); $branch=cl_scope($db,$access['user']);
 $view=$_GET['view']??'setup';
 if($view==='setup') { json_success('Options loaded.',['allowed_actions'=>array_values(array_map('intval',$access['actions']))]); exit; }
 if($view!=='rows')cl_fail('Unsupported view.',404);
 $from=cl_date($_GET['from']??null,'Start Date'); $to=cl_date($_GET['to']??null,'End Date'); if($from>$to)cl_fail('Invalid date range.');
 if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)cl_fail('Select a date range of up to 366 days.');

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
 json_success('Cash ledger loaded.',['rows'=>$rows,'note'=>$note]);
} catch(Throwable $e){if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500)json_error($e->getMessage(),$e->getCode());else{error_log('Cash ledger: '.$e->getMessage());json_error('Unable to load cash ledger report.',500);}}
