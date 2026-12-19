<?php
/** Fuel Station ERP | Dated Lube Stock Value; report-only opening baselines. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function lsv_fail(string $message,int $status=422):never { json_error($message,$status); }
function lsv_date($value):string {
    $str=trim((string)$value);
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$str);
    if(!$date || $date->format('Y-m-d')!==$str)lsv_fail('Enter a valid date (YYYY-MM-DD).');
    return $str;
}
function lsv_location($value,bool $allowAll=true):int {
    $number=filter_var($value,FILTER_VALIDATE_INT);
    if($number===false || !in_array($number,$allowAll?[0,1,2]:[1,2],true))
        lsv_fail('Select a valid stock location.');
    return $number;
}
function lsv_scope(array $user):array {
    if((int)($user['role_type']??0)===2)lsv_fail('Business login required for stock valuation.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1)lsv_fail('Your account does not have an assigned branch.',403);
    $s=db()->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1 LIMIT 1');
    $s->execute([$branch]);$company=(int)$s->fetchColumn();
    if($company<1)lsv_fail('Your branch or company is inactive.',403);
    return [$branch,$company];
}
function lsv_schema(PDO $db):void {
    $tables=['lube_products','lube_location_stock','lube_stock_movements','lube_report_openings'];
    $s=$db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    foreach($tables as $table){$s->execute([$table]);if(!(int)$s->fetchColumn())lsv_fail('Lube Stock Value tables are missing. Run sql/12_lubes_stock_value.sql after backing up the database.',409);}
    $s=$db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lube_stock_movements'");
    $fields=array_fill_keys($s->fetchAll(PDO::FETCH_COLUMN),true);
    foreach(['branch_id','product_id','location_type','movement_date','quantity_delta','unit_cost'] as $column)
        if(!isset($fields[$column]))lsv_fail('Your stock movement table needs the existing lubes compatibility migration before stock valuation can run.',409);
}
function lsv_products(PDO $db,int $branch,int $company):array {
    $s=$db->prepare('SELECT p.id,p.name,p.sku,p.status,
        COALESCE(g.quantity,0) AS godown_qty,COALESCE(t.quantity,0) AS table_qty,
        CASE WHEN COALESCE(g.average_cost,0)>0 THEN g.average_cost ELSE COALESCE(t.average_cost,0) END AS current_unit_cost
        FROM lube_products p
        LEFT JOIN lube_location_stock g ON g.branch_id=? AND g.product_id=p.id AND g.location_type=1
        LEFT JOIN lube_location_stock t ON t.branch_id=? AND t.product_id=p.id AND t.location_type=2
        WHERE p.company_id=? ORDER BY p.display_order,p.id');
    $s->execute([$branch,$branch,$company]);return $s->fetchAll(PDO::FETCH_ASSOC);
}
/** Reconstruct the moving weighted-average inventory cost at each boundary.
 * Source of truth: dated signed stock movements and their recorded unit costs.
 * Cross-location transfers change custody, not the combined branch cost.
 * Historical gaps are flagged instead of silently calling the result exact.
 */
function lsv_historical_costs(PDO $db,int $branch,string $openingDay,string $closingDay):array {
    $s=$db->prepare('SELECT product_id,movement_type,quantity_delta,unit_cost,movement_date
       FROM lube_stock_movements
       WHERE branch_id=? AND movement_date<=? AND quantity_delta IS NOT NULL
         AND location_type IN (1,2)
       ORDER BY product_id,movement_date,id');
    $s->execute([$branch,$closingDay]);
    $state=[];$opening=[];
    while($m=$s->fetch(PDO::FETCH_ASSOC)){
        $id=(int)$m['product_id'];
        if(!isset($state[$id]))$state[$id]=['quantity'=>0.0,'rate'=>0.0,'known'=>false,'estimated'=>false];
        $r=&$state[$id];$day=(string)$m['movement_date'];
        if($day>$openingDay&&!isset($opening[$id]))$opening[$id]=$r;
        $kind=(int)$m['movement_type'];$delta=(float)$m['quantity_delta'];
        $cost=(float)$m['unit_cost'];
        if($kind===3){unset($r);continue;} // Intra-branch transfers net to zero.
        if($delta>0){
            if($cost>0){
                $prior=max(0.0,$r['quantity']);
                $denominator=$prior+$delta;
                $r['rate']=$prior>0&&$r['known']
                    ? erp_calc_weighted_movement_cost($prior,$r['rate'],$delta,$cost,$denominator)
                    : $cost;
                if($prior>0&&!$r['known'])$r['estimated']=true;
                $r['known']=true;
            }else{
                $r['estimated']=true;
            }
            $r['quantity']+=$delta;
        }elseif($delta<0){
            $r['quantity']+=$delta;
            if($r['quantity']< -0.0005){$r['estimated']=true;$r['quantity']=0.0;}
            if($r['quantity']<=0.0005){$r['quantity']=0.0;$r['rate']=0.0;$r['known']=false;}
        }
        unset($r);
    }
    $out=[];
    foreach($state as $id=>$close){
        $open=$opening[$id]??$close;
        $out[$id]=['opening'=>$open,'closing'=>$close];
    }
    return $out;
}

function lsv_report(PDO $db,int $branch,int $company,string $from,string $to,int $location):array {
    $prior=(new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
    $products=lsv_products($db,$branch,$company);
    // Current quantity minus ALL movements from the requested boundary, including future-dated
    // records already posted. This reconstructs opening/closing without altering live inventory.
    $m=$db->prepare('SELECT product_id,location_type,
        SUM(CASE WHEN movement_date>=? THEN quantity_delta ELSE 0 END) AS since_open,
        SUM(CASE WHEN movement_date BETWEEN ? AND ? THEN quantity_delta ELSE 0 END) AS in_period
        FROM lube_stock_movements
        WHERE branch_id=? AND movement_date>=? AND location_type IN(1,2)
          AND quantity_delta IS NOT NULL
        GROUP BY product_id,location_type');
    $m->execute([$from,$from,$to,$branch,$from]);$movements=[];
    foreach($m->fetchAll(PDO::FETCH_ASSOC) as $r)$movements[(int)$r['product_id']][(int)$r['location_type']]=$r;

    // A dated opening is a snapshot of stock at the END of that day. The latest snapshot
    // before the report is authoritative. Subsequent movements bridge it to report start.
    $s=$db->prepare('SELECT product_id,location_type,opening_date,quantity
        FROM lube_report_openings WHERE branch_id=? AND opening_date<=?
        ORDER BY opening_date DESC,id DESC');
    $s->execute([$branch,$prior]);$baselines=[];
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r){$id=(int)$r['product_id'];$loc=(int)$r['location_type'];if(!isset($baselines[$id][$loc]))$baselines[$id][$loc]=$r;}

    $q=$db->prepare('SELECT b.product_id,b.location_type,COALESCE(SUM(m.quantity_delta),0) AS bridge
        FROM (SELECT product_id,location_type,MAX(opening_date) AS opening_date
              FROM lube_report_openings WHERE branch_id=? AND opening_date<=?
              GROUP BY product_id,location_type) b
        LEFT JOIN lube_stock_movements m ON m.branch_id=? AND m.product_id=b.product_id
          AND m.location_type=b.location_type AND m.movement_date>b.opening_date
          AND m.movement_date<=? AND m.quantity_delta IS NOT NULL
        GROUP BY b.product_id,b.location_type');
    $q->execute([$branch,$prior,$branch,$prior]);$bridges=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$bridges[(int)$r['product_id']][(int)$r['location_type']]=(float)$r['bridge'];

    // Moving weighted-average cost is reconstructed live from dated movement
    // events; the latest purchase price alone is not a stock valuation rate.
    $costHistory=lsv_historical_costs($db,$branch,$prior,$to);

    $rows=[];$total=['opening_qty'=>0,'opening_value'=>0,'closing_qty'=>0,'closing_value'=>0,'changed_qty'=>0,'changed_value'=>0,'products'=>0,'estimated_rates'=>0,'using_baselines'=>0];
    foreach($products as $p){
        $id=(int)$p['id'];$openingQty=0.0;$closingQty=0.0;$hasBaseline=false;
        foreach($location===0?[1,2]:[$location] as $loc){
            $current=(float)($loc===1?$p['godown_qty']:$p['table_qty']);
            $net=(float)($movements[$id][$loc]['since_open']??0);
            $opening=$current-$net;
            if(isset($baselines[$id][$loc])){
                $opening=(float)$baselines[$id][$loc]['quantity']+($bridges[$id][$loc]??0.0);
                $hasBaseline=true;
            }
            $openingQty+=$opening;
            $closingQty+=$opening+(float)($movements[$id][$loc]['in_period']??0);
        }
        $currentRate=(float)$p['current_unit_cost'];
        $openState=$costHistory[$id]['opening']??[];
        $closeState=$costHistory[$id]['closing']??[];
        $openingKnown=(!empty($openState['known'])&&!($openState['estimated']??false));
        $closingKnown=(!empty($closeState['known'])&&!($closeState['estimated']??false));
        $openRate=$openingKnown?(float)$openState['rate']:$currentRate;
        $closeRate=$closingKnown?(float)$closeState['rate']:$currentRate;
        $openingQty=round($openingQty,3);$closingQty=round($closingQty,3);
        $openValue=erp_calc_line_amount($openingQty,$openRate);$closeValue=erp_calc_line_amount($closingQty,$closeRate);
        $estimate=(abs($openingQty)>0.0005 && !$openingKnown) || (abs($closingQty)>0.0005 && !$closingKnown);
        $rows[]=['ref'=>encryptReference('lube-product',$id),'name'=>$p['name'],'sku'=>$p['sku'],
            'opening_rate'=>round($openRate,4),'opening_qty'=>$openingQty,'opening_value'=>$openValue,
            'closing_rate'=>round($closeRate,4),'closing_qty'=>$closingQty,'closing_value'=>$closeValue,
            'change_qty'=>round($closingQty-$openingQty,3),'change_value'=>round($closeValue-$openValue,2),
            'baseline_used'=>$hasBaseline,'estimated_rate'=>$estimate,'status'=>(int)$p['status']];
        $total['opening_qty']+=$openingQty;$total['closing_qty']+=$closingQty;
        $total['opening_value']+=$openValue;$total['closing_value']+=$closeValue;
        $total['using_baselines']+=(int)$hasBaseline;$total['estimated_rates']+=(int)$estimate;
    }
    $total['products']=count($rows);
    foreach(['opening_qty','closing_qty'] as $key)$total[$key]=round($total[$key],3);
    foreach(['opening_value','closing_value'] as $key)$total[$key]=round($total[$key],2);
    $total['changed_qty']=round($total['closing_qty']-$total['opening_qty'],3);
    $total['changed_value']=round($total['closing_value']-$total['opening_value'],2);
    return ['rows'=>$rows,'summary'=>$total,'opening_as_of'=>$prior,
        'rate_note'=>'Rates use movement-derived moving weighted-average cost at each boundary when history is complete. Missing or inconsistent cost history falls back to current average cost and is flagged as estimated. Stock baselines do not change physical inventory.'];
}

// Library mode: report-profit.php defines LSV_LIBRARY to reuse lsv_report() without running this endpoint.
if(defined('LSV_LIBRARY'))return;
$method=request_method();
$reportContext=($_GET['context']??'')==='cumulative_report';
$permissionPage=$reportContext?'report-cumulative-lubes-sales.php':'lubes-stock-report.php';
if($method==='GET'){
    $view=(string)($_GET['view']??'report');
    if(!in_array($view,['report','opening'],true))lsv_fail('Unknown view.');
    $access=require_permission($permissionPage,ACTION_VIEW);
    [$branch,$company]=lsv_scope($access['user']);$db=db();lsv_schema($db);
    if($view==='opening'){
        if($reportContext)lsv_fail('Use the opening stock module.',403);
        $day=lsv_date($_GET['snapshot_date']??'');
        if($day>date('Y-m-d'))lsv_fail('Opening snapshot date cannot be in the future.');
        $location=lsv_location($_GET['location']??2,false);
        $s=$db->prepare('SELECT product_id,quantity FROM lube_report_openings WHERE branch_id=? AND location_type=? AND opening_date=?');
        $s->execute([$branch,$location,$day]);$saved=[];
        foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r)$saved[(int)$r['product_id']]=(float)$r['quantity'];
        $items=[];foreach(lsv_products($db,$branch,$company) as $p){$id=(int)$p['id'];
            $items[]=['ref'=>encryptReference('lube-product',$id),'name'=>$p['name'],'sku'=>$p['sku'],
                'quantity'=>array_key_exists($id,$saved)?$saved[$id]:null];}
        json_success('Opening quantities loaded.',['date'=>$day,'location'=>$location,'items'=>$items,'allowed_actions'=>$access['actions']]);
    }
    $from=lsv_date($_GET['from']??date('Y-m-01'));$to=lsv_date($_GET['to']??date('Y-m-d'));
    if($from>$to)lsv_fail('Start Date cannot be after End Date.');
    if($to>date('Y-m-d'))lsv_fail('End Date cannot be in the future.');
    $location=lsv_location($_GET['location']??0);
    $result=lsv_report($db,$branch,$company,$from,$to,$location);
    json_success('Lube Stock Value report loaded.',array_merge($result,['from'=>$from,'to'=>$to,'location'=>$location,'allowed_actions'=>$access['actions']]));
}
if($method!=='POST')lsv_fail('Method not allowed.',405);
$body=request_data();if(($body['operation']??'')!=='set_opening')lsv_fail('Unsupported operation.');
$access=require_permission('lubes-stock-report.php',ACTION_UPDATE);
[$branch,$company]=lsv_scope($access['user']);$db=db();lsv_schema($db);
$day=lsv_date($body['snapshot_date']??'');
if($day>date('Y-m-d'))lsv_fail('Opening snapshot date cannot be in the future.');
$location=lsv_location($body['location']??2,false);
$input=$body['items']??null;
if(!is_array($input)||count($input)<1||count($input)>500)lsv_fail('Enter between 1 and 500 opening quantities.');
$quantities=[];
foreach($input as $item){
    if(!is_array($item))lsv_fail('Invalid opening quantity row.');
    try{$id=(int)decryptReference((string)($item['ref']??''),'lube-product');}
    catch(Throwable $exception){lsv_fail('Invalid lube product reference.');}
    if($id<1||isset($quantities[$id]))lsv_fail('Duplicate or invalid product.');
    $raw=$item['quantity']??null;
    if(!is_scalar($raw)||!preg_match('/^(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,3})?$/D',trim((string)$raw)))
        lsv_fail('Quantity must be zero or positive with up to three decimal places.');
    $quantities[$id]=round((float)$raw,3);
}
ksort($quantities,SORT_NUMERIC);
$actor=(int)$access['user']['id'];$before=[];
try{
    $db->beginTransaction();
    $check=$db->prepare('SELECT id FROM lube_products WHERE id=? AND company_id=? FOR UPDATE');
    $old=$db->prepare('SELECT quantity FROM lube_report_openings WHERE branch_id=? AND product_id=? AND location_type=? AND opening_date=? FOR UPDATE');
    $save=$db->prepare('INSERT INTO lube_report_openings(branch_id,product_id,location_type,opening_date,quantity,created_by,updated_by)
        VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),updated_by=VALUES(updated_by),updated_at=CURRENT_TIMESTAMP');
    foreach($quantities as $id=>$qty){
        $check->execute([$id,$company]);if(!$check->fetchColumn())throw new DomainException('A selected lube belongs to another company.');
        $old->execute([$branch,$id,$location,$day]);$prior=$old->fetchColumn();
        $before[$id]=$prior===false?null:(float)$prior;
        $save->execute([$branch,$id,$location,$day,$qty,$actor,$actor]);
    }
    $db->commit();
}catch(Throwable $error){if($db->inTransaction())$db->rollBack();if($error instanceof DomainException)lsv_fail($error->getMessage(),403);throw $error;}
audit_log($actor,ACTION_UPDATE,['branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],
    'old_data'=>['date'=>$day,'location'=>$location,'quantities'=>$before],
    'new_data'=>['date'=>$day,'location'=>$location,'quantities'=>$quantities]]);
json_success('Opening stock report baseline saved. Live inventory has not changed.',
    ['snapshot_date'=>$day,'updated'=>count($quantities),'report_only'=>true]);
