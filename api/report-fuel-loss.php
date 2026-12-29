<?php
/** Fuel Station ERP | Tank Dip Status and litre reconciliation.
 * One append-only tank_dip_events table for litre measurements/adjustment receipts.
 * Existing tank_dip_readings.fl_mm remains millimetres; never overload that field.
 * Purchases, meter readings, and stock adjustments are read from their original ledgers.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function fl_fail(string $message,int $status=422): never {throw new RuntimeException($message,$status);}
function fl_date(mixed $value): string {
    if (!is_string($value)) fl_fail('Choose a valid DSR date.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if (!$d || $d->format('Y-m-d')!==$value || $value>'2100-01-01' || $value<'2000-01-01') fl_fail('Invalid DSR date.');
    if ($value>date('Y-m-d')) fl_fail('Future DSR dates cannot be processed.');
    return $value;
}
function fl_scope(PDO $db,array $user,bool $lock=false): array {
    if ((int)($user['role_type']??0)===2) fl_fail('Use a branch login for Dip Reading.',403);
    $branch=(int)($user['branch_id']??0);
    if (!$branch) fl_fail('Your user has no active branch.',403);
    $q=$db->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1'.($lock?' FOR UPDATE':''));
    $q->execute([$branch]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if (!$r) fl_fail('Branch or company is inactive.',403);
    return [(int)$r['id'],(int)$r['company_id']];
}
function fl_day(PDO $db,int $branch,string $date,bool $lock=false): array {
    $q=$db->prepare('SELECT id, status FROM operational_days WHERE branch_id=? AND business_date=? LIMIT 1'.($lock?' FOR UPDATE':''));
    $q->execute([$branch,$date]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if (!$r) return ['id'=>0,'status'=>0];
    return ['id'=>(int)$r['id'],'status'=>(int)$r['status']];
}
function fl_schema(PDO $db): void {
    $q=$db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tank_dip_events'");
    if (!$q->fetchColumn()) fl_fail('Dip Reading needs sql/11_tank_dip_events.sql. Back up your database and import it first.',409);
}
function fl_staff(PDO $db,int $branch): array {
    $q=$db->prepare('SELECT id,name,staff_type FROM employees WHERE branch_id=? AND status=1 ORDER BY name,id');
    $q->execute([$branch]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function fl_tanks(PDO $db,int $branch,int $company): array {
    $q=$db->prepare('SELECT t.id,t.tank_code,t.capacity_litres,t.opening_litres,t.fuel_type_id,f.name AS fuel_name,f.fuel_category FROM fuel_tanks t JOIN fuel_types f ON f.id=t.fuel_type_id AND f.company_id=? WHERE t.branch_id=? AND t.status=1 ORDER BY f.name,t.tank_code,t.id');
    $q->execute([$company,$branch]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function fl_events(PDO $db,int $dayId): array {
    if (!$dayId) return [];
    $q=$db->prepare('SELECT id,tank_id,event_type,quantity,staff_id,recorded_by,movement_id,reason FROM tank_dip_events WHERE operational_day_id=? AND event_type IN(1,2) ORDER BY id DESC');
    $q->execute([$dayId]);$out=[];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $e) {
        $key=(int)$e['tank_id'];$type=(int)$e['event_type'];
        if (!isset($out[$key][$type])) $out[$key][$type]=$e;
    }
    return $out;
}
function fl_purchases(PDO $db,int $branch,string $date): array {
    $q=$db->prepare('SELECT pi.tank_id,COALESCE(SUM(pi.quantity),0) AS litres FROM purchase_items pi JOIN purchases p ON p.id=pi.purchase_id WHERE p.branch_id=? AND p.status=2 AND pi.item_type=1 AND pi.tank_id IS NOT NULL AND COALESCE(DATE(pi.received_at),p.invoice_date)=? GROUP BY pi.tank_id');
    $q->execute([$branch,$date]);$out=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$out[(int)$r['tank_id']]=(float)$r['litres'];
    return $out;
}
function fl_movements(PDO $db,int $dayId): array {
    if (!$dayId)return [];
    $q=$db->prepare('SELECT tank_id,movement_type,SUM(quantity) AS litres FROM fuel_stock_movements WHERE operational_day_id=? GROUP BY tank_id,movement_type');
    $q->execute([$dayId]);$out=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$out[(int)$r['tank_id']][(int)$r['movement_type']]=(float)$r['litres'];
    return $out;
}
/** Cumulative meter net = max(0, closing - opening - testing). Testing is from saved finalized shift JSON.
 * Mapping uses the time of gun assignment, never the current mapping for old shifts.
 */
function fl_guns(PDO $db,int $branch,int $dayId): array {
    if (!$dayId)return ['by_tank'=>[],'unmapped'=>[],'pending'=>0,'invalid'=>[]];
    $q=$db->prepare('SELECT ga.id,ga.gun_id,ga.started_at,ga.opening_meter_value,ga.closing_meter_value,ga.status AS assignment_status,es.status AS duty_status,
        g.gun_code,g.fuel_type_id,csc.status AS closing_status,csc.closing_json
      FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id
      JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=?
      LEFT JOIN cashier_shift_closings csc ON csc.shift_id=es.id
      WHERE es.operational_day_id=? AND es.status<>3 ORDER BY g.gun_code,ga.started_at,ga.id');
    $q->execute([$branch,$dayId]);$by=[];$unmapped=[];$invalid=[];$pending=0;
    $map=$db->prepare('SELECT m.tank_id FROM fuel_gun_tank_mapping m JOIN fuel_tanks t ON t.id=m.tank_id AND t.branch_id=? WHERE m.gun_id=? AND m.started_at<=? AND (m.ended_at IS NULL OR m.ended_at>=?) ORDER BY m.started_at DESC,m.id DESC LIMIT 1');
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $g){
        $aid=(int)$g['id'];$map->execute([$branch,$g['gun_id'],$g['started_at'],$g['started_at']]);$tankId=(int)($map->fetchColumn()?:0);
        $closed=(int)$g['duty_status']===2 && in_array((int)$g['assignment_status'],[2,3],true) && (int)$g['closing_status']===2 && $g['closing_meter_value']!==null && $g['opening_meter_value']!==null;
        $saved=json_decode((string)($g['closing_json']??''),true);
        $test=$closed?max(0.,(float)($saved['readings'][$aid]['testing']??0)):0.;
        $gross=$closed?erp_calc_meter_volume((float)$g['opening_meter_value'],(float)$g['closing_meter_value']):0.;
        $good=$closed && $gross>=0 && $gross+0.00001>=$test;
        $line=['assignment_id'=>$aid,'gun_code'=>$g['gun_code'],'fuel_type_id'=>(int)$g['fuel_type_id'],'tank_id'=>$tankId,'opening'=>$g['opening_meter_value'],'closing'=>$g['closing_meter_value'],'gross'=>round($gross,3),'testing'=>round($test,3),'sold'=>$good?erp_calc_net_litres($gross,$test):0.,'posted'=>$good];
        if(!$tankId){$unmapped[]=$line;continue;}
        if(!isset($by[$tankId]))$by[$tankId]=['gross'=>0.,'testing'=>0.,'sold'=>0.,'rows'=>[],'pending'=>0];
        if(!$good){$by[$tankId]['pending']++;$pending++;if($closed)$invalid[]=$g['gun_code'].' has invalid totaliser/test quantities.';}
        else {foreach(['gross','testing','sold'] as $k)$by[$tankId][$k]+=$line[$k];}
        $by[$tankId]['rows'][]=$line;
    }
    return ['by_tank'=>$by,'unmapped'=>$unmapped,'pending'=>$pending,'invalid'=>$invalid];
}
function fl_previous(PDO $db,int $branch,int $tankId,string $date): ?array {
    $q=$db->prepare('SELECT e.quantity,d.business_date FROM tank_dip_events e JOIN operational_days d ON d.id=e.operational_day_id
     WHERE d.branch_id=? AND e.tank_id=? AND e.event_type=2 AND d.business_date<? ORDER BY d.business_date DESC,e.id DESC LIMIT 1');
    $q->execute([$branch,$tankId,$date]);$r=$q->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}
function fl_report(PDO $db,int $branch,int $company,string $date): array {
    $day=fl_day($db,$branch,$date);$id=$day['id'];$events=fl_events($db,$id);
    $tanks=fl_tanks($db,$branch,$company);$purchases=fl_purchases($db,$branch,$date);
    $moves=fl_movements($db,$id);$guns=fl_guns($db,$branch,$id);
    $rows=[];$groups=[];$warnings=[];
    foreach($tanks as $t){
        $tid=(int)$t['id'];$cap=(float)$t['capacity_litres'];$todayOpen=$events[$tid][1]['quantity']??null;$close=$events[$tid][2]['quantity']??null;
        $prior=fl_previous($db,$branch,$tid,$date);
        // Only auto-carry last calendar day's actual closing; never silently skip unmeasured days.
        $yesterday=(new DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
        $carry=($prior && $prior['business_date']===$yesterday)?$prior['quantity']:null;
        $open=$todayOpen===null?$carry:$todayOpen;
        if($open===null && (float)$t['opening_litres']>0){
            $first=$db->prepare('SELECT MIN(business_date) FROM operational_days WHERE branch_id=?');
            $first->execute([$branch]);if((string)$first->fetchColumn()===$date)$open=$t['opening_litres'];
        }
        $meter=$guns['by_tank'][$tid]??['gross'=>0.,'testing'=>0.,'sold'=>0.,'rows'=>[],'pending'=>0];
        $m=$moves[$tid]??[];
        $net=($m[1]??0)-($m[2]??0)+($m[3]??0)-($m[4]??0)+($m[5]??0)-($m[6]??0);
        $purchase=round($purchases[$tid]??0,3);
        $gross=round($meter['gross'],3);$test=round($meter['testing'],3);$sold=round($meter['sold'],3);
        $expected=$open===null?null:erp_calc_tank_expected((float)$open,$purchase,$net,$gross);
        $physical=$close===null?null:round((float)$close,3);
        $dipSale=$open!==null&&$physical!==null?erp_calc_dip_sales((float)$open,$purchase,$net,$physical,$test):null;
        $variation=$dipSale!==null&&$meter['pending']===0?erp_calc_stock_variance($dipSale,$sold):null;
        $pct=$variation!==null?erp_calc_dip_variation_percent($variation,$sold):null;
        $fuelId=(int)$t['fuel_type_id'];
        $r=['id'=>$tid,'name'=>$t['tank_code'],'fuel_name'=>$t['fuel_name'],'fuel_type_id'=>$fuelId,
            'capacity'=>round($cap,3),'opening'=>$open===null?null:round((float)$open,3),'saved_opening'=>$todayOpen===null?null:(float)$todayOpen,
            'closing'=>$physical,'previous_closing'=>$carry===null?null:(float)$carry,'purchases'=>$purchase,
            'gross_meter'=>$gross,'gun_sales'=>$sold,'testing'=>$test,'testing_return'=>round((float)($m[1]??0),3),
            'testing_consumed'=>round((float)($m[2]??0),3),'transfer_in'=>round((float)($m[3]??0),3),
            'transfer_out'=>round((float)($m[4]??0),3),'adjustment_in'=>round((float)($m[5]??0),3),
            'reduce'=>round((float)($m[6]??0),3),'stock_net'=>round($net,3),'expected_closing'=>$expected,
            'display_stock'=>$physical??$expected,'dip_sales'=>$dipSale,'variation'=>$variation,'variation_pct'=>$pct,
            'gun_rows'=>$meter['rows'],'pending_guns'=>(int)$meter['pending'],'measured'=>$physical!==null,
            'warning'=>($open===null?'Enter opening litres. ':($physical===null?'Closing dip not recorded. ':''))];
        if($cap<=0)$r['warning'].='Set tank capacity in Bunk Tanks. ';
        if($expected!==null&&$expected<0)$r['warning'].='System stock is negative; check readings and opening. ';
        $rows[]=$r;
        if(!isset($groups[$fuelId]))$groups[$fuelId]=['fuel_type_id'=>$fuelId,'name'=>$t['fuel_name'],'opening'=>0.,'purchases'=>0.,'closing'=>0.,'gun_sales'=>0.,'dip_sales'=>0.,'testing'=>0.,'variation'=>0.,'tank_count'=>0,'complete'=>true,'opening_complete'=>true,'closing_complete'=>true];
        $g=&$groups[$fuelId];$g['tank_count']++;if($r['opening']===null)$g['opening_complete']=false;if($r['closing']===null)$g['closing_complete']=false;foreach(['opening','purchases','closing','gun_sales','testing'] as $f)$g[$f]+=(float)($r[$f]??0);
        if($variation===null)$g['complete']=false;else{$g['variation']+=$variation;$g['dip_sales']+=$dipSale;}
        unset($g);
    }
    foreach($groups as &$g){foreach(['opening','purchases','closing','gun_sales','dip_sales','testing','variation'] as $key)$g[$key]=round($g[$key],3);
        if(!$g['complete']){$g['variation']=null;$g['dip_sales']=null;}if(!$g['opening_complete'])$g['opening']=null;if(!$g['closing_complete'])$g['closing']=null;}
    unset($g);
    if($guns['unmapped']){
        foreach($guns['unmapped'] as $missing){$type=(int)$missing['fuel_type_id'];if(isset($groups[$type]))$groups[$type]['complete']=false;}
        foreach($groups as &$group)if(!$group['complete']){$group['variation']=null;$group['dip_sales']=null;}unset($group);
        $warnings[]='Some gun readings are not mapped to a tank at the historical assignment time; they are excluded until mapped.';
    }
    if($guns['pending'])$warnings[]='Some gun shifts are not finalized or have incomplete readings; reconciliation is provisional.';
    foreach($guns['invalid'] as $v)$warnings[]=$v;
    $revision=hash('sha256',json_encode([$date,$id,array_map(static fn($r)=>[$r['id'],$r['saved_opening'],$r['closing']],$rows)],JSON_THROW_ON_ERROR));
    return ['date'=>$date,'day'=>$day,'tanks'=>$rows,'groups'=>array_values($groups),'warnings'=>$warnings,'unmapped_guns'=>$guns['unmapped'],'revision'=>$revision];
}

try {
 if(request_method()!=='POST')fl_fail('Use POST.',405);
 $access=require_permission('report-fuel-loss.php',ACTION_VIEW);$db=db();$u=$access['user'];
 [$branch,$company]=fl_scope($db,$u);if($company!==(int)$u['company_id'])fl_fail('Invalid company scope.',403);
 $input=request_data();
 if(isset($input['export_action'])){$a=filter_var($input['export_action'],FILTER_VALIDATE_INT);if(!in_array($a,[5,6,7,8,9],true))fl_fail('Invalid export action.');require_permission('report-fuel-loss.php',$a);json_success('Export permission verified.');exit;}
 fl_schema($db);$from=fl_date($input['from']??null);$to=fl_date($input['to']??null);if($from>$to)fl_fail('Invalid date range.');
 $fuel=filter_var(($input['fuel']??'')===''?0:$input['fuel'],FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($fuel===false)fl_fail('Invalid fuel type.');
 $options=[];foreach(fl_tanks($db,$branch,$company) as $t)$options[(int)$t['fuel_type_id']]=['id'=>(int)$t['fuel_type_id'],'name'=>$t['fuel_name']];
 if($fuel&&!isset($options[$fuel]))fl_fail('Fuel type not available in this branch.',403);
 $q=$db->prepare('SELECT business_date FROM operational_days WHERE branch_id=? AND business_date BETWEEN ? AND ? ORDER BY business_date');$q->execute([$branch,$from,$to]);$dates=$q->fetchAll(PDO::FETCH_COLUMN);$rows=[];$incomplete=0;
 foreach($dates as $date){$r=fl_report($db,$branch,$company,$date);foreach($r['groups'] as $g){if($fuel&&(int)$g['fuel_type_id']!==$fuel)continue;if($g['variation']===null){$incomplete++;continue;} $loss=round((float)$g['variation'],3);if($loss>0)$rows[]=['date'=>$date,'fuel'=>$g['name'],'quantity'=>$loss];}}
 json_success('Fuel Loss Report loaded.',['rows'=>$rows,'options'=>['fuel'=>array_values($options)],'allowed_actions'=>array_map('intval',$access['actions']),'incomplete'=>$incomplete]);
}catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Fuel Loss Report: '.$e->getMessage());json_error('Unable to load Fuel Loss Report.',500);}
