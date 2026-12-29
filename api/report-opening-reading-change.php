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
try{
    if(request_method()!=='POST')ssr_fail('Use POST with JSON report filters. This report is read-only.',405);
    $access=require_permission('report-opening-reading-change.php',ACTION_VIEW);$user=$access['user'];$db=db();
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-opening-reading-change.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $rows=function($sql,$args)use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $db->beginTransaction();
    $guns=$rows('SELECT g.id, CONCAT(g.gun_code," - ",f.name) name FROM fuel_guns g JOIN fuel_types f ON f.id=g.fuel_type_id WHERE g.branch_id=? AND f.company_id=? ORDER BY g.gun_code',[$branch,$company]);
    $history=$rows('SELECT ga.id,ga.gun_id,ga.opening_meter_value,ga.closing_meter_value,od.business_date FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=od.branch_id WHERE od.branch_id=? AND od.business_date<=? AND es.status=2 AND ga.status IN (2,3) AND ga.ended_at IS NOT NULL AND ga.closing_meter_value IS NOT NULL AND EXISTS (SELECT 1 FROM cashier_shift_closings c WHERE c.shift_id=es.id AND c.status=2) ORDER BY ga.gun_id,od.business_date,ga.started_at,ga.id',[$branch,$to]);
    $dates=[];for($d=new DateTimeImmutable($from);$d<=new DateTimeImmutable($to);$d=$d->modify('+1 day'))$dates[]=$d->format('Y-m-d');
    $prev=[];$cells=[];$counts=[];$absolute=[];
    foreach($history as $r){$id=(int)$r['gun_id'];$day=$r['business_date'];$opening=$r['opening_meter_value'];$prior=$prev[$id]??null;
      if($day>=$from && $opening!==null && $prior!==null){$delta=round((float)$opening-(float)$prior,3);$cells[$id][$day]=round(($cells[$id][$day]??0)+$delta,3);if($delta!=0){$counts[$id][$day]=($counts[$id][$day]??0)+1;$absolute[$id][$day]=round(($absolute[$id][$day]??0)+abs($delta),3);}}
      $prev[$id]=$r['closing_meter_value'];
    }
    $out=[];foreach($guns as $g){$id=(int)$g['id'];$out[]=['gun'=>$g['name'],'values'=>array_map(fn($d)=>$cells[$id][$d]??null,$dates),'counts'=>array_map(fn($d)=>$counts[$id][$d]??0,$dates),'absolute'=>array_map(fn($d)=>$absolute[$id][$d]??0,$dates)];}
    $db->commit();json_success('Report loaded.',['rows'=>$out,'dates'=>$dates,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Opening Reading Variation: '.$e->getMessage());json_error('Unable to load report.',500);}
