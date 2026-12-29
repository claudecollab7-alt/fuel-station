<?php
/** Fuel Station ERP | Tank Dip Status and litre reconciliation.
 * One append-only tank_dip_events table for litre measurements/adjustment receipts.
 * Existing tank_dip_readings.dip_mm remains millimetres; never overload that field.
 * Purchases, meter readings, and stock adjustments are read from their original ledgers.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function dip_fail(string $message,int $status=422): never {throw new RuntimeException($message,$status);}
function dip_date(mixed $value): string {
    if (!is_string($value)) dip_fail('Choose a valid DSR date.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if (!$d || $d->format('Y-m-d')!==$value || $value>'2100-01-01' || $value<'2000-01-01') dip_fail('Invalid DSR date.');
    if ($value>date('Y-m-d')) dip_fail('Future DSR dates cannot be processed.');
    return $value;
}
function dip_scope(PDO $db,array $user,bool $lock=false): array {
    if ((int)($user['role_type']??0)===2) dip_fail('Use a branch login for Dip Reading.',403);
    $branch=(int)($user['branch_id']??0);
    if (!$branch) dip_fail('Your user has no active branch.',403);
    $q=$db->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1'.($lock?' FOR UPDATE':''));
    $q->execute([$branch]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if (!$r) dip_fail('Branch or company is inactive.',403);
    return [(int)$r['id'],(int)$r['company_id']];
}
function dip_day(PDO $db,int $branch,string $date,bool $lock=false): array {
    $q=$db->prepare('SELECT id, status FROM operational_days WHERE branch_id=? AND business_date=? LIMIT 1'.($lock?' FOR UPDATE':''));
    $q->execute([$branch,$date]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if (!$r) return ['id'=>0,'status'=>0];
    return ['id'=>(int)$r['id'],'status'=>(int)$r['status']];
}
function dip_schema(PDO $db): void {
    $q=$db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tank_dip_events'");
    if (!$q->fetchColumn()) dip_fail('Dip Reading needs sql/11_tank_dip_events.sql. Back up your database and import it first.',409);
}
function dip_staff(PDO $db,int $branch): array {
    $q=$db->prepare('SELECT id,name,staff_type FROM employees WHERE branch_id=? AND status=1 ORDER BY name,id');
    $q->execute([$branch]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function dip_tanks(PDO $db,int $branch,int $company): array {
    $q=$db->prepare('SELECT t.id,t.tank_code,t.capacity_litres,t.opening_litres,t.fuel_type_id,f.name AS fuel_name,f.fuel_category FROM fuel_tanks t JOIN fuel_types f ON f.id=t.fuel_type_id AND f.company_id=? WHERE t.branch_id=? AND t.status=1 ORDER BY f.name,t.tank_code,t.id');
    $q->execute([$company,$branch]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function dip_events(PDO $db,int $dayId): array {
    if (!$dayId) return [];
    $q=$db->prepare('SELECT id,tank_id,event_type,quantity,staff_id,recorded_by,movement_id,reason FROM tank_dip_events WHERE operational_day_id=? AND event_type IN(1,2) ORDER BY id DESC');
    $q->execute([$dayId]);$out=[];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $e) {
        $key=(int)$e['tank_id'];$type=(int)$e['event_type'];
        if (!isset($out[$key][$type])) $out[$key][$type]=$e;
    }
    return $out;
}
function dip_purchases(PDO $db,int $branch,string $date): array {
    $q=$db->prepare('SELECT pi.tank_id,COALESCE(SUM(pi.quantity),0) AS litres FROM purchase_items pi JOIN purchases p ON p.id=pi.purchase_id WHERE p.branch_id=? AND p.status=2 AND pi.item_type=1 AND pi.tank_id IS NOT NULL AND COALESCE(DATE(pi.received_at),p.invoice_date)=? GROUP BY pi.tank_id');
    $q->execute([$branch,$date]);$out=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$out[(int)$r['tank_id']]=(float)$r['litres'];
    return $out;
}
function dip_movements(PDO $db,int $dayId): array {
    if (!$dayId)return [];
    $q=$db->prepare('SELECT tank_id,movement_type,SUM(quantity) AS litres FROM fuel_stock_movements WHERE operational_day_id=? GROUP BY tank_id,movement_type');
    $q->execute([$dayId]);$out=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$out[(int)$r['tank_id']][(int)$r['movement_type']]=(float)$r['litres'];
    return $out;
}
/** Cumulative meter net = max(0, closing - opening - testing). Testing is from saved finalized shift JSON.
 * Mapping uses the time of gun assignment, never the current mapping for old shifts.
 */
function dip_guns(PDO $db,int $branch,int $dayId): array {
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
function dip_previous(PDO $db,int $branch,int $tankId,string $date): ?array {
    $q=$db->prepare('SELECT e.quantity,d.business_date FROM tank_dip_events e JOIN operational_days d ON d.id=e.operational_day_id
     WHERE d.branch_id=? AND e.tank_id=? AND e.event_type=2 AND d.business_date<? ORDER BY d.business_date DESC,e.id DESC LIMIT 1');
    $q->execute([$branch,$tankId,$date]);$r=$q->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}
function dip_report(PDO $db,int $branch,int $company,string $date): array {
    $day=dip_day($db,$branch,$date);$id=$day['id'];$events=dip_events($db,$id);
    $tanks=dip_tanks($db,$branch,$company);$purchases=dip_purchases($db,$branch,$date);
    $moves=dip_movements($db,$id);$guns=dip_guns($db,$branch,$id);
    $rows=[];$groups=[];$warnings=[];
    foreach($tanks as $t){
        $tid=(int)$t['id'];$cap=(float)$t['capacity_litres'];$todayOpen=$events[$tid][1]['quantity']??null;$close=$events[$tid][2]['quantity']??null;
        $prior=dip_previous($db,$branch,$tid,$date);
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
/** Date-range Dip Summary. Uses posted operational days and the same audited per-day
 * tank/gun/purchase calculation as the main screen, without duplicating stock postings.
 * A missing measurement results in NULL for dip sale/variation/carry-forward.
 */
function dip_history(PDO $db,int $branch,int $company,string $from,string $to,int $fuelId,int $tankId): array {
    if($from>$to)dip_fail('Start Date must be on or before End Date.');
    $span=(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days;
    if($span>61)dip_fail('Select no more than 62 days for one report.');
    $master=dip_tanks($db,$branch,$company);
    $available=[];
    foreach($master as $t)$available[(int)$t['id']]=$t;
    if($tankId && (!isset($available[$tankId])||($fuelId && (int)$available[$tankId]['fuel_type_id']!==$fuelId)))dip_fail('Tank does not belong to the selected fuel type or branch.',403);
    if($fuelId && !array_filter($available,static fn($t)=>(int)$t['fuel_type_id']===$fuelId))dip_fail('Fuel type not available in this branch.',403);

    $q=$db->prepare('SELECT id,business_date FROM operational_days WHERE branch_id=? AND business_date BETWEEN ? AND ? ORDER BY business_date');
    $q->execute([$branch,$from,$to]);$days=$q->fetchAll(PDO::FETCH_ASSOC);
    $employees=[];
    if($days){
        $q=$db->prepare('SELECT e.operational_day_id,e.tank_id,e.staff_id,emp.name AS staff_name,e.event_type,e.id
          FROM tank_dip_events e JOIN operational_days d ON d.id=e.operational_day_id
          LEFT JOIN employees emp ON emp.id=e.staff_id
          WHERE d.branch_id=? AND d.business_date BETWEEN ? AND ? AND e.event_type IN (1,2)
          ORDER BY e.operational_day_id,e.tank_id,e.event_type DESC,e.id DESC');
        $q->execute([$branch,$from,$to]);
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $event){
            $day=(int)$event['operational_day_id'];$tid=(int)$event['tank_id'];
            // The newest closing-dip staff takes precedence over an opening entry.
            if(!isset($employees[$day][$tid]))$employees[$day][$tid]=(string)($event['staff_name']??'');
        }
    }
    $rows=[];$warnings=[];$running=[];$known=[];
    foreach($days as $d){
        $date=(string)$d['business_date'];$report=dip_report($db,$branch,$company,$date);
        foreach($report['tanks'] as $t){
            $tid=(int)$t['id'];
            if($fuelId && (int)$t['fuel_type_id']!==$fuelId)continue;
            if($tankId && $tid!==$tankId)continue;
            $variance=$t['variation']===null?null:-$t['variation']; // Report convention: gun sales minus dip sales.
            if(array_filter($report['unmapped_guns'],static fn($g)=>(int)$g['fuel_type_id']===(int)$t['fuel_type_id'])){$variance=null;$t['pending_guns']=1;}
            if(!array_key_exists($tid,$known)){$known[$tid]=true;$running[$tid]=0.0;}
            if($variance===null)$known[$tid]=false;
            if($known[$tid])$running[$tid]=round($running[$tid]+(float)$variance,3);
            $rows[]=[
                'date'=>$date,'tank_id'=>$tid,'tank_name'=>$t['name'],
                'fuel_type_id'=>(int)$t['fuel_type_id'],'fuel_name'=>$t['fuel_name'],
                'staff_name'=>$employees[(int)$d['id']][$tid]??'',
                'opening'=>$t['opening'],'purchases'=>$t['purchases'],'closing'=>$t['closing'],
                'dip_sales'=>$t['dip_sales'],'gun_sales'=>$t['pending_guns']?null:$t['gun_sales'],
                'testing'=>$t['pending_guns']?null:$t['testing'],
                'variation'=>$variance,'carry_forward'=>$known[$tid]?$running[$tid]:null,
                'warning'=>trim((string)$t['warning'])
            ];
        }
        foreach($report['warnings'] as $warning){$warnings[$warning]=true;}
    }
    return ['rows'=>$rows,'warnings'=>array_keys($warnings),'from'=>$from,'to'=>$to,'count'=>count($rows)];
}

try{
    if(request_method()!=='POST')dip_fail('Use POST with JSON report filters. This report is read-only.',405);
    $access=require_permission('report-dip-summary.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])dip_fail('Dip Summary Report is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())dip_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))dip_fail('Invalid report export action.',422);
        require_permission('report-dip-summary.php',$action);
        json_success('Export permission verified.');exit;
    }
    dip_schema($db);
    $master=dip_tanks($db,$branch,$company);
    $fuels=[];$tanks=[];
    foreach($master as $t){$fuels[(int)$t['fuel_type_id']]=['value'=>(int)$t['fuel_type_id'],'text'=>$t['fuel_name']];$tanks[]=['value'=>(int)$t['id'],'text'=>$t['tank_code'].' · '.$t['fuel_name'],'fuel_id'=>(int)$t['fuel_type_id']];}
    $from=dip_date($input['from']??null);$to=dip_date($input['to']??null);
    $fuel=filter_var($input['fuel']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    $tank=filter_var($input['tank']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($fuel===false||$tank===false)dip_fail('Invalid fuel or tank filter.');
    $result=dip_history($db,$branch,$company,$from,$to,$fuel,$tank);
    $result['fuels']=array_values($fuels);$result['tanks']=$tanks;$result['allowed_actions']=array_map('intval',$access['actions']);
    json_success('Dip Summary loaded.',$result);
}catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Dip Summary: '.$e->getMessage());json_error('Unable to load Dip Summary Report.',500);}
