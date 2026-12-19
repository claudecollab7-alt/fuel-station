<?php
/** Read-only gun sales report. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function ssr_fail(string $message,int $code=422): never {throw new RuntimeException($message,$code);}
function ssr_date(mixed $value,string $label): string {
    if(!is_string($value)) ssr_fail('Select a valid '.$label.'.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$d || $d->format('Y-m-d')!==$value || $value<'2000-01-01') ssr_fail('Select a valid '.$label.'.');
    return $value;
}
function gs_start_rate(PDO $db,int $branch,int $fuel,string $start,array $events): ?array {
    $date=substr($start,0,10);
    $q=$db->prepare('SELECT id,rate,effective_at FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at<=? ORDER BY effective_at DESC,id DESC LIMIT 1');
    $q->execute([$branch,$fuel,$start]);$prior=$q->fetch(PDO::FETCH_ASSOC);
    if ($prior && substr($prior['effective_at'],0,10)===$date) return $prior;
    // Daily rate entered later on the selected date may be used as the initial rate.
    // If a real rate-change meter event exists, retain the actual earlier rate.
    $q=$db->prepare('SELECT id,rate,effective_at FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at>=? AND effective_at<DATE_ADD(?, INTERVAL 1 DAY) ORDER BY effective_at,id LIMIT 1');
    $q->execute([$branch,$fuel,$date,$date]);$first=$q->fetch(PDO::FETCH_ASSOC);
    if ($first && $prior && in_array((int)$first['id'],array_map(static fn($e)=>(int)($e['fuel_price_id']??0),$events),true)) return $prior;
    return $first?:($prior?:null);
}
try{
    if(request_method()!=='POST')ssr_fail('Use POST with JSON report filters. This report is read-only.',405);
    $access=require_permission('report-guns-sales.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ssr_fail('Gun Sales is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-guns-sales.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $rows=function($sql,$args)use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $options=['gun'=>$rows('SELECT g.id, CONCAT(g.gun_code, " - ", f.name) name FROM fuel_guns g JOIN fuel_types f ON f.id=g.fuel_type_id WHERE g.branch_id=? AND f.company_id=? ORDER BY g.gun_code',[$branch,$company])];
    $selected=$input['guns']??[];if(!is_array($selected))ssr_fail('Invalid gun selection.');
    $ids=[];$valid=array_map('intval',array_column($options['gun'],'id'));
    foreach($selected as $v){$id=filter_var($v,FILTER_VALIDATE_INT);if(!$id||!in_array($id,$valid,true))ssr_fail('Invalid gun selection.');$ids[]=$id;}
    $consider=$input['consider_testing']??false;if(!is_bool($consider))ssr_fail('Invalid testing option.');
    $where='od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2';$args=[$branch,$from,$to];
    $db->beginTransaction();
    $snap=$rows("SELECT es.id,e.name cashier,od.business_date,c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id WHERE $where ORDER BY od.business_date,es.started_at,es.id",$args);
    $assign=$rows("SELECT ga.id,ga.employee_shift_id,ga.gun_id,ga.started_at,g.gun_code,g.fuel_type_id FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN cashier_shift_closings c ON c.shift_id=es.id JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=od.branch_id WHERE $where",$args);
    $map=array_column($assign,null,'id');$out=[];$seen=[];
    foreach($snap as $s){$j=json_decode($s['closing_json'],true,512,JSON_THROW_ON_ERROR);$fuel=$j['summary']['fuel']['rows']??null;if(!is_array($fuel))ssr_fail('A finalized duty has missing sales details.');
      foreach($fuel as $r){$id=$r['assignment_id']??0;$g=$map[$id]??null;if(!$g||(int)$g['employee_shift_id']!==(int)$s['id']||isset($seen[$id]))ssr_fail('Inconsistent gun assignment.');$seen[$id]=true;
        if($ids&&!in_array((int)$g['gun_id'],$ids,true))continue;
        foreach(['opening','closing','testing','litres','amount'] as $k)if(!is_numeric($r[$k]??null))ssr_fail('Incomplete finalized meter values.');
        $open=(float)$r['opening'];$close=(float)$r['closing'];$test=(float)$r['testing'];$net=(float)$r['litres'];$amount=(float)$r['amount'];$qty=$net;
        $events=$rows('SELECT gr.meter_value meter,gr.fuel_price_id,fp.rate FROM gun_readings gr LEFT JOIN fuel_prices fp ON fp.id=gr.fuel_price_id AND fp.branch_id=? WHERE gr.assignment_id=? AND gr.reading_type=4 ORDER BY gr.read_at,gr.id',[$branch,$id]);
        $initial=gs_start_rate($db,$branch,(int)$g['fuel_type_id'],$g['started_at'],$events);$rate=$initial?(float)$initial['rate']:null;
        if(!$consider&&$test>0){$check=erp_calc_fuel_segments($open,$close,$rate,$events,$test,$r['testing_allocations']??[]);if(abs($check['amount']-$amount)>0.011)ssr_fail('Historical rate differs from finalized sales. Review duty history.');$gross=erp_calc_fuel_segments($open,$close,$rate,$events,0,[]);$amount=$gross['amount'];$qty=round($close-$open,3);}
        $out[]=['gun_id'=>(int)$g['gun_id'],'gun'=>$g['gun_code'].' - '.($r['fuel']??''),'product'=>$r['fuel']??'','date'=>$s['business_date'],'cashier'=>$s['cashier'],'opening'=>$open,'closing'=>$close,'testing'=>$test,'quantity'=>$qty,'amount'=>$amount,'price'=>$qty>0?round($amount/$qty,3):$rate];
      }
    }
    $db->commit();json_success('Gun Sales loaded.',['rows'=>$out,'options'=>$options,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Gun Sales: '.$e->getMessage());json_error('Unable to load Gun Sales.',500);}
