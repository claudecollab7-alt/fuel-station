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

/** Latest fuel purchase cost per litre per fuel type on/before $date (fallback: earliest later purchase). */
function rp_fuel_cost(PDO $db,int $branch,int $fuel,string $date): ?float {
    $line='COALESCE(pi.line_amount,ROUND(pi.quantity*pi.rate*(1+pi.tax_rate/100),2))/pi.quantity';
    $base='SELECT '.$line.' FROM purchase_items pi JOIN purchases p ON p.id=pi.purchase_id JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id WHERE p.branch_id=? AND p.status=2 AND pi.item_type=1 AND pi.quantity>0 AND t.fuel_type_id=?';
    $q=$db->prepare($base.' AND p.invoice_date<=? ORDER BY p.invoice_date DESC,p.id DESC,pi.id DESC LIMIT 1');$q->execute([$branch,$fuel,$date]);$v=$q->fetchColumn();
    return $v===false?null:(float)$v;
}
function dp_rows(PDO $db,string $sql,array $args): array {$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);}
function dp_stock(PDO $db,int $branch,int $fuel,string $date,bool $start): ?float {
 $t=dp_rows($db,'SELECT id FROM fuel_tanks WHERE branch_id=? AND fuel_type_id=?',[$branch,$fuel]);$sum=0;
 foreach($t as $r){$sql='SELECT e.quantity FROM tank_dip_events e JOIN operational_days d ON d.id=e.operational_day_id WHERE d.branch_id=? AND e.tank_id=? AND d.business_date=? AND e.event_type=? ORDER BY e.id DESC LIMIT 1';$v=dp_rows($db,$sql,[$branch,$r['id'],$date,$start?1:2]);if(!$v)return null;$sum+=(float)$v[0]['quantity'];}return $sum;
}
function dp_section($name,$oq,$op,$pq,$pa,$sq,$sa,$cq,$cp): array {
 $ov=$oq===null||($oq!=0&&$op===null)?null:round($oq*($op??0),2);$cv=$cq===null||($cq!=0&&$cp===null)?null:round($cq*($cp??0),2);$cost=$ov===null?null:$ov+$pa;$income=$cv===null?null:$sa+$cv;$profit=$cost===null||$income===null?null:round($income-$cost,2);
 return ['name'=>$name,'profit'=>$profit,'rows'=>[['Opening Stock Amount',$ov,$oq,$op],['Purchase Amount',$pa,$pq,$pq?($pa/$pq):null],['Total Cost',$cost,null,null],['Sale Amount',$sa,$sq,$sq?($sa/$sq):null],['Closing Stock Amount',$cv,$cq,$cp],['Total Income',$income,null,null],['Gross Profit / Loss',$profit,null,null]]];
}
try {
 if(request_method()!=='GET')rp_fail('Read-only report.',405);$route='report-daily-profit.php';$access=require_permission($route,ACTION_VIEW);$db=db();[$branch,$company]=rp_scope($db,$access['user']);
 if(isset($_GET['export_action'])){$a=filter_var($_GET['export_action'],FILTER_VALIDATE_INT);if(!in_array($a,[5,6,7,8,9],true))rp_fail('Invalid export action.');require_permission($route,$a);json_success('Export verified.');exit;}
 $from=rp_date($_GET['from']??null,'Start Date');$to=rp_date($_GET['to']??null,'End Date');if($from>$to)rp_fail('Invalid date range.');$mode=$_GET['mode']??'cost';if(!in_array($mode,['cost','sale'],true))rp_fail('Invalid valuation.');$p=[$branch,$from,$to];$db->beginTransaction();
 $pending=dp_rows($db,'SELECT COUNT(*) n FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND es.status<>3 AND (es.status<>2 OR NOT EXISTS (SELECT 1 FROM cashier_shift_closings c WHERE c.shift_id=es.id AND c.status=2))',$p);
 if((int)$pending[0]['n']>0)rp_fail('Daily profit is incomplete: finalize all cashier duties in the selected period first.',409);
 $fuels=dp_rows($db,'SELECT DISTINCT f.id,f.name FROM fuel_types f JOIN fuel_tanks t ON t.fuel_type_id=f.id WHERE f.company_id=? AND t.branch_id=? ORDER BY f.name',[$company,$branch]);$sales=[];
 foreach(dp_rows($db,'SELECT c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2',$p) as $r){$j=json_decode($r['closing_json'],true);$rows=$j['summary']['fuel']['rows']??null;if(!is_array($rows))rp_fail('Incomplete finalized fuel snapshot.',409);foreach($rows as $x){if(!isset($x['fuel'])||!is_numeric($x['litres']??null)||!is_numeric($x['amount']??null))rp_fail('Incomplete finalized fuel reading.',409);$n=$x['fuel'];$sales[$n][0]=($sales[$n][0]??0)+(float)$x['litres'];$sales[$n][1]=($sales[$n][1]??0)+rp_paise($x['amount']);}}
 $sections=[];$fuelProfit=0;foreach($fuels as $f){$id=(int)$f['id'];$n=$f['name'];$r=dp_rows($db,'SELECT COALESCE(SUM(pi.quantity),0) qty,COALESCE(SUM(COALESCE(pi.line_amount,ROUND(pi.quantity*pi.rate*(1+pi.tax_rate/100),2))),0) amount FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.id AND pi.item_type=1 JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id WHERE p.branch_id=? AND p.status=2 AND p.invoice_date BETWEEN ? AND ? AND t.fuel_type_id=?',[$branch,$from,$to,$id])[0];$op=rp_fuel_cost($db,$branch,$id,(new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d'));$cp=rp_fuel_cost($db,$branch,$id,$to);if($mode==='sale'){$rate=dp_rows($db,'SELECT rate FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at<? ORDER BY effective_at DESC,id DESC LIMIT 1',[$branch,$id,(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d')]);$cp=isset($rate[0])?(float)$rate[0]['rate']:null;}$s=dp_section($n,dp_stock($db,$branch,$id,$from,true),$op,(float)$r['qty'],(float)$r['amount'],$sales[$n][0]??0,($sales[$n][1]??0)/100,dp_stock($db,$branch,$id,$to,false),$cp);unset($sales[$n]);$sections[]=$s;$fuelProfit=$fuelProfit===null||$s['profit']===null?null:$fuelProfit+$s['profit'];}if($sales)rp_fail('Some finalized fuel names do not match the tank master.',409);
 $stock=lsv_report($db,$branch,$company,$from,$to,0);$o=(float)$stock['summary']['opening_value'];$c=(float)$stock['summary']['closing_value'];$lp=rp_one($db,'SELECT SUM(taxable) FROM lube_purchases WHERE branch_id=? AND purchase_date BETWEEN ? AND ?',$p)/100;$ls=rp_one($db,'SELECT SUM(taxable) FROM lube_sales WHERE branch_id=? AND sale_date BETWEEN ? AND ?',$p)/100;$lg=round($ls+$c-$o-$lp,2);$sections[]=['name'=>'Packaged Lubes','profit'=>$lg,'rows'=>[['Opening Stock Amount',$o,null,null],['Purchase Amount',$lp,null,null],['Total Cost',$o+$lp,null,null],['Sale Amount',$ls,null,null],['Closing Stock Amount',$c,null,null],['Total Income',$ls+$c,null,null],['Gross Profit / Loss',$lg,null,null]]];
 $expenses=dp_rows($db,"SELECT e.description name,SUM(e.amount) amount FROM expenses e JOIN operational_days od ON od.id=e.operational_day_id AND od.branch_id=e.branch_id WHERE e.branch_id=? AND od.business_date BETWEEN ? AND ? AND e.status=1 AND e.expense_kind<>'salary' AND (e.employee_shift_id IS NULL OR EXISTS(SELECT 1 FROM cashier_shift_closings c WHERE c.shift_id=e.employee_shift_id AND c.status=2)) GROUP BY e.description ORDER BY e.description",$p);$ex=array_sum(array_column($expenses,'amount'));$inc=rp_one($db,'SELECT SUM(r.amount) FROM other_income_receipts r JOIN operational_days od ON od.id=r.operational_day_id AND od.branch_id=r.branch_id WHERE r.branch_id=? AND od.business_date BETWEEN ? AND ? AND r.status=1',$p)/100;$gross=$fuelProfit===null?null:$fuelProfit+$lg;$net=$gross===null?null:$gross+$inc-$ex;$db->commit();json_success('Report loaded.',['sections'=>$sections,'expenses'=>$expenses,'income'=>$inc,'gross'=>$gross,'stats'=>['fuel'=>$fuelProfit,'lubes'=>$lg,'expenses'=>$ex,'net'=>$net],'allowed_actions'=>array_map('intval',$access['actions'])]);
} catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());error_log('Daily profit: '.$e->getMessage());json_error('Unable to load daily profit report.',500);}
