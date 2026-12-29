<?php
/** Dutywise book stock report; read only, scoped to the logged-in branch. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
const ST_ROUTE='report-stock.php';
function st_fail(string $m,int $status=422): never {throw new RuntimeException($m,$status);}
function st_rows(PDO $db,string $sql,array $args): array {$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);}
function st_date(mixed $v,string $label): string {
    $d=is_string($v)?DateTimeImmutable::createFromFormat('!Y-m-d',$v):false;
    if(!$d||$d->format('Y-m-d')!==$v||$v<'2000-01-01'||$v>date('Y-m-d')) st_fail('Select a valid '.$label.'.');
    return $v;
}
function st_empty(): array {return ['pqty'=>0.,'pamount'=>0.,'sqty'=>0.,'samount'=>0.,'testing'=>0.,'moves'=>0.,'incomplete'=>0];}
function st_num(mixed $v): bool {return is_numeric($v)&&is_finite((float)$v)&&(float)$v>=0;}
try{
    if(request_method()!=='GET')st_fail('Read-only report.',405);
    $access=require_permission(ST_ROUTE,ACTION_VIEW);$u=$access['user'];$db=db();
    $branch=(int)($u['branch_id']??0);
    if((int)($u['role_type']??0)===2||!$branch)st_fail('Use an active branch login.',403);
    $b=st_rows($db,'SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1',[$branch]);
    if(!$b)st_fail('Branch or company is inactive.',403);
    $company=(int)$b[0]['company_id'];
    if(isset($_GET['export_action'])){
        $a=filter_var($_GET['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($a,[5,6,7,8,9],true))st_fail('Invalid export action.');
        require_permission(ST_ROUTE,$a);json_success('Export permission verified.');exit;
    }
    // Include historically used inactive tanks/guns, not another branch's fuel types.
    $fuels=st_rows($db,'SELECT f.id,f.name FROM fuel_types f WHERE f.company_id=? AND (EXISTS(SELECT 1 FROM fuel_tanks t WHERE t.branch_id=? AND t.fuel_type_id=f.id) OR EXISTS(SELECT 1 FROM fuel_guns g WHERE g.branch_id=? AND g.fuel_type_id=f.id)) ORDER BY f.name,f.id',[$company,$branch,$branch]);
    $actions=array_map('intval',$access['actions']);
    $view=$_GET['view']??'setup';
    if($view==='setup'){json_success('Options loaded.',['fuels'=>$fuels,'allowed_actions'=>$actions]);exit;}
    if($view!=='rows')st_fail('Unsupported report view.',404);
    $fuel=filter_var($_GET['fuel']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $fuelMap=array_column($fuels,null,'id');
    if($fuel===false||!isset($fuelMap[$fuel]))st_fail('Select a fuel product belonging to this branch.',422);
    $from=st_date($_GET['from']??null,'Start Date');$to=st_date($_GET['to']??null,'End Date');
    if($from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)st_fail('Select a valid date range of up to 366 days.');
    $db->beginTransaction();
    $tanks=st_rows($db,'SELECT COUNT(*) n,COALESCE(SUM(opening_litres),0) opening FROM fuel_tanks WHERE branch_id=? AND fuel_type_id=?',[$branch,$fuel])[0];
    $firstDuty=st_rows($db,'SELECT MIN(business_date) first_date FROM operational_days WHERE branch_id=?',[$branch])[0]['first_date'];
    // Receipts follow the physical receipt date (same as DIP), not necessarily the invoice date.
    $firstReceipt=st_rows($db,'SELECT MIN(COALESCE(DATE(pi.received_at),p.invoice_date)) first_date FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.id AND pi.item_type=1 JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id WHERE p.branch_id=? AND p.status=2 AND t.fuel_type_id=?',[$branch,$fuel])[0]['first_date'];
    $dates=array_filter([$firstDuty,$firstReceipt]);$baseline=$dates?min($dates):null;
    $start=$baseline===null?$from:min($baseline,$from);$days=[];
    $get=function(string $d)use(&$days):void{if(!isset($days[$d]))$days[$d]=st_empty();};

    $receipts=st_rows($db,'SELECT COALESCE(DATE(pi.received_at),p.invoice_date) d,SUM(pi.quantity) qty,SUM(COALESCE(pi.line_amount,ROUND(pi.quantity*pi.rate*(1+pi.tax_rate/100),2))) amount FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.id AND pi.item_type=1 JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id WHERE p.branch_id=? AND p.status=2 AND t.fuel_type_id=? AND COALESCE(DATE(pi.received_at),p.invoice_date) BETWEEN ? AND ? GROUP BY d',[$branch,$fuel,$start,$to]);
    foreach($receipts as $r){$d=$r['d'];$get($d);$days[$d]['pqty']=(float)$r['qty'];$days[$d]['pamount']=(float)$r['amount'];}
    // Use stock movements only; DIP event types 3/4 reference the same movements.
    $moves=st_rows($db,'SELECT od.business_date d,SUM(CASE WHEN m.movement_type IN(1,3,5) THEN m.quantity WHEN m.movement_type IN(2,4,6) THEN -m.quantity ELSE 0 END) qty FROM fuel_stock_movements m JOIN operational_days od ON od.id=m.operational_day_id JOIN fuel_tanks t ON t.id=m.tank_id AND t.branch_id=od.branch_id WHERE od.branch_id=? AND t.fuel_type_id=? AND od.business_date BETWEEN ? AND ? GROUP BY od.business_date',[$branch,$fuel,$start,$to]);
    foreach($moves as $r){$d=$r['d'];$get($d);$days[$d]['moves']=(float)$r['qty'];}

    // Fetch all duty snapshots once and map selected product's assignment IDs.
    $shifts=st_rows($db,'SELECT es.id,es.status,od.business_date d,c.status close_status,c.closing_json FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id LEFT JOIN cashier_shift_closings c ON c.shift_id=es.id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND es.status<>3 ORDER BY od.business_date,es.id',[$branch,$start,$to]);
    $as=st_rows($db,'SELECT ga.id,ga.employee_shift_id FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=od.branch_id WHERE od.branch_id=? AND g.fuel_type_id=? AND od.business_date BETWEEN ? AND ? AND es.status<>3',[$branch,$fuel,$start,$to]);
    $expected=[];foreach($as as $a)$expected[(int)$a['employee_shift_id']][(int)$a['id']]=true;
    $fuelName=(string)$fuelMap[$fuel]['name'];
    foreach($shifts as $s){
        $ids=$expected[(int)$s['id']]??[];$d=$s['d'];
        if((int)$s['status']!==2||(int)$s['close_status']!==2){
            if($ids){$get($d);$days[$d]['incomplete']++;}
            continue;
        }
        $j=json_decode((string)$s['closing_json'],true);
        $lines=$j['summary']['fuel']['rows']??null;
        if(!is_array($lines)){if($ids){$get($d);$days[$d]['incomplete']++;}continue;}
        $seen=[];$bad=false;
        foreach($lines as $line){
            if(!is_array($line)){$bad=true;continue;}
            $id=(int)($line['assignment_id']??0);
            $matches=(string)($line['fuel']??'')===$fuelName;
            if(!isset($ids[$id])&&!$matches)continue;
            $get($d);
            // A renamed/reassigned fuel or missing gun cannot be attributed safely.
            if(!isset($ids[$id])||!$matches||isset($seen[$id])){$bad=true;continue;}
            $seen[$id]=true;
            if(!st_num($line['litres']??null)||!st_num($line['testing']??null)||!st_num($line['amount']??null)||!empty($line['warning'])){$bad=true;continue;}
            $days[$d]['sqty']+=round((float)$line['litres'],3);
            $days[$d]['testing']+=round((float)$line['testing'],3);
            $days[$d]['samount']+=round((float)$line['amount'],2);
        }
        if(count($seen)!==count($ids))$bad=true;
        if($bad&&($ids||isset($days[$d]))){$get($d);$days[$d]['incomplete']++;}
    }
    // Opening master quantity is an undated one-time book baseline, not measured daily DIP.
    // Do not pretend to know stock before the first recorded branch duty/receipt.
    $balance=$baseline!==null&&(int)$tanks['n']>0?round((float)$tanks['opening'],3):null;
    $provisional=false;$out=[];$historyIncomplete=0;$negative=0;
    $cursor=new DateTimeImmutable($start);$last=new DateTimeImmutable($to);
    while($cursor<=$last){
        $d=$cursor->format('Y-m-d');$r=$days[$d]??st_empty();
        $active=$baseline!==null&&$d>=$baseline;
        $opening=$active?$balance:null;
        $adj=round($r['moves']-$r['testing'],3);
        $historyIncomplete+=$r['incomplete'];if($r['incomplete'])$provisional=true;
        // Equivalent to shared ERP tank formula: opening + receipts + movements - gross meter.
        $closing=$opening===null?null:round($opening+$r['pqty']-$r['sqty']+$adj,3);
        if($active)$balance=$closing;
        // Output only selected-product activity dates, but still carry balances
        // across all historical days (including days outside the visible range).
        if($d>=$from && isset($days[$d])){
            if($closing!==null&&$closing<0)$negative++;
            $out[]=['sl'=>count($out)+1,'date'=>$d,'opening'=>$opening,'purchase_litres'=>round($r['pqty'],3),'purchase_amount'=>round($r['pamount'],2),
                'sales_litres'=>round($r['sqty'],3),'sales_amount'=>round($r['samount'],2),'adjustment'=>$adj,'closing'=>$closing,'provisional'=>$provisional,'incomplete'=>$r['incomplete']];
        }
        $cursor=$cursor->modify('+1 day');
    }
    $db->commit();
    json_success('Stock report loaded.',['rows'=>$out,'fuel'=>$fuelName,'baseline'=>$baseline,'incomplete_duties'=>$historyIncomplete,'negative_days'=>$negative,'allowed_actions'=>$actions]);
}catch(Throwable $e){
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());
    error_log('Dutywise stock: '.$e->getMessage());json_error('Unable to load Dutywise Stock Report. Check PHP error log.',500);
}
