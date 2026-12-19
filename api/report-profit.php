<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
define('LSV_LIBRARY',true);
require_once __DIR__.'/lubes-stock-value.php';

function rp_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function rp_scope(PDO $db,array $user): array {
    if((int)($user['role_type']??0)===2) rp_fail('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1) rp_fail('Your login is not assigned to a branch.',403);
    $q=$db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1 LIMIT 1');
    $q->execute([$branch]);$company=(int)$q->fetchColumn();
    if($company<1) rp_fail('Branch or business is inactive.',403);
    return [$branch,$company];
}
function rp_has(PDO $db,string $table): bool {
    $q=$db->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1');
    $q->execute([$table]);return (bool)$q->fetchColumn();
}
function rp_date(mixed $value,string $label): string {
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))rp_fail('Invalid '.$label.'.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$date||$date->format('Y-m-d')!==$value||$value<'2000-01-01')rp_fail('Invalid '.$label.'.');
    return $value;
}
/** Money is summed in integer paise. */
function rp_paise(mixed $v): int { return (int)round((float)$v*100); }
function rp_one(PDO $db,string $sql,array $p): int { $q=$db->prepare($sql);$q->execute($p);return rp_paise($q->fetchColumn()?:0); }
function rp_money(int $paise): string { return number_format($paise/100,2,'.',''); }

/** Fuel sales (litres x rate) from the saved snapshots of CLOSED shift closings. */
function rp_fuel_sales(PDO $db,int $branch,string $from,string $to): int {
    $q=$db->prepare('SELECT c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2');
    $q->execute([$branch,$from,$to]);$sum=0;
    foreach($q->fetchAll(PDO::FETCH_COLUMN) as $json){
        $j=json_decode((string)$json,true);$rows=$j['summary']['fuel']['rows']??null;
        if(!is_array($rows))rp_fail('Incomplete finalized fuel snapshot.',409);
        foreach($rows as $r){if(!is_numeric($r['amount']??null))rp_fail('Incomplete finalized fuel reading.',409);$sum+=rp_paise($r['amount']);}
    }
    return $sum;
}
/** Latest fuel purchase cost per litre per fuel type on/before $date (fallback: earliest later purchase). */
function rp_fuel_cost(PDO $db,int $branch,int $fuel,string $date): ?float {
    $line='COALESCE(pi.line_amount,ROUND(pi.quantity*pi.rate*(1+pi.tax_rate/100),2))/pi.quantity';
    $base='SELECT '.$line.' FROM purchase_items pi JOIN purchases p ON p.id=pi.purchase_id JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id WHERE p.branch_id=? AND p.status=2 AND pi.item_type=1 AND pi.quantity>0 AND t.fuel_type_id=?';
    $q=$db->prepare($base.' AND p.invoice_date<=? ORDER BY p.invoice_date DESC,p.id DESC,pi.id DESC LIMIT 1');$q->execute([$branch,$fuel,$date]);$v=$q->fetchColumn();
    if($v===false){$q=$db->prepare($base.' AND p.invoice_date>? ORDER BY p.invoice_date,p.id,pi.id LIMIT 1');$q->execute([$branch,$fuel,$date]);$v=$q->fetchColumn();}
    return $v===false?null:(float)$v;
}
/** Fuel stock value: tank litres x purchase cost per litre.
 * Litres = the last recorded dip (closing dip preferred, else opening dip) on or before the boundary.
 * $atStart=true gives stock at the START of $date: that day's opening dip, else the last dip before it.
 * With no dip ever recorded for a tank, the tank's opening baseline litres are used.
 */
function rp_fuel_stock(PDO $db,int $branch,int $company,string $date,bool $atStart,array &$notes): int {
    $tanks=$db->prepare('SELECT t.id,t.tank_code,t.fuel_type_id,t.opening_litres,f.name FROM fuel_tanks t JOIN fuel_types f ON f.id=t.fuel_type_id AND f.company_id=? WHERE t.branch_id=? ORDER BY t.id');
    $tanks->execute([$company,$branch]);$total=0;
    $day=$db->prepare('SELECT e.quantity FROM tank_dip_events e JOIN operational_days d ON d.id=e.operational_day_id WHERE d.branch_id=? AND e.tank_id=? AND e.event_type=1 AND d.business_date=? ORDER BY e.id DESC LIMIT 1');
    $last=$db->prepare('SELECT e.quantity,e.event_type FROM tank_dip_events e JOIN operational_days d ON d.id=e.operational_day_id WHERE d.branch_id=? AND e.tank_id=? AND e.event_type IN (1,2) AND d.business_date'.($atStart?'<':'<=').'? ORDER BY d.business_date DESC,e.event_type DESC,e.id DESC LIMIT 1');
    $any=$db->prepare('SELECT 1 FROM tank_dip_events e JOIN operational_days d ON d.id=e.operational_day_id WHERE d.branch_id=? AND e.tank_id=? LIMIT 1');
    $boundary=$atStart?(new DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d'):$date;
    $label=$atStart?'Opening':'Closing';$unmeasured=[];$nocost=[];
    foreach($tanks->fetchAll(PDO::FETCH_ASSOC) as $t){
        $litres=null;
        if($atStart){$day->execute([$branch,$t['id'],$date]);$v=$day->fetchColumn();if($v!==false)$litres=(float)$v;}
        if($litres===null){
            $last->execute([$branch,$t['id'],$date]);$r=$last->fetch(PDO::FETCH_ASSOC);
            if($r){$litres=(float)$r['quantity'];if(!$atStart&&(int)$r['event_type']!==2)$unmeasured[]=$t['tank_code'];}
        }
        if($litres===null){$any->execute([$branch,$t['id']]);if(!$any->fetchColumn())$litres=(float)$t['opening_litres'];}
        if($litres===null||$litres<=0)continue;
        $cost=rp_fuel_cost($db,$branch,(int)$t['fuel_type_id'],$boundary);
        if($cost===null){$nocost[$t['name']]=1;continue;}
        $total+=rp_paise(round($litres*$cost,2));
    }
    if($unmeasured)$notes[]='Closing dip not recorded on or before '.$date.' for '.implode(', ',$unmeasured).'; the last recorded dip was used.';
    if($nocost)$notes[]=$label.' stock of '.implode(', ',array_keys($nocost)).' has no purchase cost on record and is valued at 0.00.';
    return $total;
}

try {
 if(request_method()!=='GET') rp_fail('Read-only report.',405);
 $route='report-profit.php'; $access=require_permission($route,ACTION_VIEW); $db=db(); [$branch,$company]=rp_scope($db,$access['user']);
 if(isset($_GET['export_action'])){$a=filter_var($_GET['export_action'],FILTER_VALIDATE_INT);if(!in_array($a,[5,6,7,8,9],true))rp_fail('Invalid export action.');require_permission($route,$a);json_success('Export permission verified.');exit;}
 $view=$_GET['view']??'setup';
 if($view==='setup'){json_success('Options loaded.',['allowed_actions'=>array_values(array_map('intval',$access['actions']))]);exit;}
 if($view!=='rows')rp_fail('Unsupported view.',404);
 $from=rp_date($_GET['from']??null,'Start Date');$to=rp_date($_GET['to']??null,'End Date');if($from>$to)rp_fail('Invalid date range.');
 if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)rp_fail('Select a date range of up to 366 days.');
 $notes=[];$p=[$branch,$from,$to];

 // Expense side of the Trading Account.
 $fuelPurchase=rp_one($db,'SELECT SUM(COALESCE(pi.line_amount,ROUND(pi.quantity*pi.rate*(1+pi.tax_rate/100),2))) FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.id AND pi.item_type=1 JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id WHERE p.branch_id=? AND p.status=2 AND p.invoice_date BETWEEN ? AND ?',$p);
 $lubePurchase=rp_has($db,'lube_purchases')?rp_one($db,'SELECT SUM(grand_total) FROM lube_purchases WHERE branch_id=? AND purchase_kind=2 AND purchase_date BETWEEN ? AND ?',$p):0;
 $openingFuel=rp_fuel_stock($db,$branch,$company,$from,true,$notes);$closingFuel=rp_fuel_stock($db,$branch,$company,$to,false,$notes);
 $openingLube=0;$closingLube=0;
 if(rp_has($db,'lube_report_openings')&&rp_has($db,'lube_stock_movements')&&rp_has($db,'lube_location_stock')){
    try{
        $lsv=lsv_report($db,$branch,$company,$from,$to,0);
        $openingLube=rp_paise($lsv['summary']['opening_value']);$closingLube=rp_paise($lsv['summary']['closing_value']);
        if((int)$lsv['summary']['estimated_rates']>0)$notes[]='Some lube stock rates are estimated from the current average cost.';
    }catch(Throwable $e){error_log('Profit report lube stock: '.$e->getMessage());$notes[]='Lube stock value could not be calculated; lube stock counted as 0.00.';}
 }
 $openingStock=$openingFuel+$openingLube;$closingStock=$closingFuel+$closingLube;

 // Income side of the Trading Account (closed duties only).
 $fuelSales=rp_fuel_sales($db,$branch,$from,$to);
 $lubeSales=rp_has($db,'lube_sales')?rp_one($db,'SELECT SUM(s.grand_total) FROM lube_sales s LEFT JOIN cashier_shift_closings c ON c.shift_id=s.employee_shift_id WHERE s.branch_id=? AND s.sale_date BETWEEN ? AND ? AND (s.employee_shift_id IS NULL OR c.status=2)',$p):0;
 $expenseTotal=$openingStock+$fuelPurchase+$lubePurchase;$incomeTotal=$fuelSales+$lubeSales+$closingStock;
 $gross=$incomeTotal-$expenseTotal;

 // Profit and Loss Account.
 $cashier=rp_one($db,'SELECT SUM(e.amount) FROM expenses e JOIN operational_days od ON od.id=e.operational_day_id AND od.branch_id=e.branch_id JOIN cashier_shift_closings c ON c.shift_id=e.employee_shift_id AND c.status=2 WHERE e.branch_id=? AND od.business_date BETWEEN ? AND ? AND e.status=1 AND e.employee_shift_id IS NOT NULL',$p);
 $office=rp_one($db,"SELECT SUM(e.amount) FROM expenses e JOIN operational_days od ON od.id=e.operational_day_id AND od.branch_id=e.branch_id WHERE e.branch_id=? AND od.business_date BETWEEN ? AND ? AND e.status=1 AND e.employee_shift_id IS NULL AND e.expense_kind<>'salary'",$p);
 $salary=rp_one($db,"SELECT SUM(e.amount) FROM expenses e JOIN operational_days od ON od.id=e.operational_day_id AND od.branch_id=e.branch_id WHERE e.branch_id=? AND od.business_date BETWEEN ? AND ? AND e.status=1 AND e.employee_shift_id IS NULL AND e.expense_kind='salary'",$p);
 $allIncome=rp_has($db,'other_income_receipts')?rp_one($db,'SELECT SUM(r.amount) FROM other_income_receipts r JOIN operational_days od ON od.id=r.operational_day_id AND od.branch_id=r.branch_id WHERE r.branch_id=? AND od.business_date BETWEEN ? AND ? AND r.status=1',$p):0;
 $pnlExpense=$cashier+$office+$salary;$net=$gross+$allIncome-$pnlExpense;

 $m='rp_money';
 json_success('Profit report loaded.',[
  'from'=>$from,'to'=>$to,
  'trading'=>['opening_stock'=>$m($openingStock),'fuel_purchase'=>$m($fuelPurchase),'lubes_purchase'=>$m($lubePurchase),'expense_total'=>$m($expenseTotal),
   'fuel_sales'=>$m($fuelSales),'lubes_sales'=>$m($lubeSales),'closing_stock'=>$m($closingStock),'income_total'=>$m($incomeTotal),'gross_profit'=>$m($gross)],
  'pnl'=>['cashier_expense'=>$m($cashier),'office_expense'=>$m($office),'staff_salary'=>$m($salary),'expense_total'=>$m($pnlExpense),'all_income'=>$m($allIncome),'income_total'=>$m($allIncome),'net_profit'=>$m($net)],
  'notes'=>array_values(array_unique($notes))]);
} catch(Throwable $e){if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500)json_error($e->getMessage(),$e->getCode());else{error_log('Profit report: '.$e->getMessage());json_error('Unable to load profit report.',500);}}
