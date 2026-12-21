<?php
/** PetroCard sales by saved transaction reference; finalized card tenders only. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
require_once __DIR__.'/edc-ledger-service.php';
const PCS_ROUTE='report-petro-card-sales.php';
function pcs_fail(string $m,int $status=422): never {throw new RuntimeException($m,$status);}
function pcs_date(mixed $v,string $label): string {
    $d=is_string($v)?DateTimeImmutable::createFromFormat('!Y-m-d',$v):false;
    if(!$d||$d->format('Y-m-d')!==$v||$v<'2000-01-01'||$v>date('Y-m-d'))pcs_fail('Select a valid '.$label.'.');
    return $v;
}
try{
    if(request_method()!=='GET')pcs_fail('Read-only report.',405);
    $access=require_permission(PCS_ROUTE,ACTION_VIEW);$u=$access['user'];$db=db();
    $branch=(int)($u['branch_id']??0);
    if((int)($u['role_type']??0)===2||!$branch)pcs_fail('Use an active branch login.',403);
    $b=bl_rows($db,'SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1',[$branch]);
    if(!$b)pcs_fail('Branch or business inactive.',403);
    $company=(int)$b[0]['company_id'];
    if(isset($_GET['export_action'])){
        $a=filter_var($_GET['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($a,[5,6,7,8,9],true))pcs_fail('Invalid export action.');
        require_permission(PCS_ROUTE,$a);json_success('Export permission verified.');exit;
    }
    $actions=array_map('intval',$access['actions']);$view=$_GET['view']??'setup';
    if($view==='setup'){json_success('Options loaded.',['allowed_actions'=>$actions]);exit;}
    if($view!=='rows')pcs_fail('Unsupported report view.',404);
    $from=pcs_date($_GET['from']??null,'Start Date');$to=pcs_date($_GET['to']??null,'End Date');
    if($from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)pcs_fail('Select a valid date range of up to 366 days.');
    $db->beginTransaction();
    // Same source/provider recognition as the existing Petro Card Collection report.
    $methods=array_column(bl_rows($db,"SELECT id FROM payment_methods WHERE method_code='CARD' AND (company_id=? OR company_id IS NULL)",[$company]),'id');
    $providers=[];$petro=[];
    foreach(bl_rows($db,'SELECT id,machine_name,provider_name FROM swiping_machines WHERE branch_id=?',[$branch]) as $p){
        $id=(int)$p['id'];$providers[$id]=true;
        foreach(['machine_name','provider_name'] as $key){
            $name=preg_replace('/[^a-z0-9]/','',strtolower($p[$key]??''));
            if(in_array($name,['drivetrackplus','petrocard'],true))$petro[$id]=true;
        }
    }
    $snap=bl_rows($db,'SELECT es.id,od.business_date AS d,c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2 ORDER BY od.business_date,es.id LIMIT 10001',[$branch,$from,$to]);
    if(count($snap)>10000)pcs_fail('Narrow the date range.',409);
    $out=[];$unclassified=0;$invalidDuties=0;
    foreach($snap as $s){
        $j=json_decode($s['closing_json'],true,512,JSON_THROW_ON_ERROR);
        if(!is_array($j)||!is_array($j['tenders']??null)){$invalidDuties++;continue;}
        $incomplete=false;
        foreach($methods as $method){
            $declared=el_saved_cents($j['tenders'][$method]??0);
            $sum=0;$details=$j['tender_details'][$method]??[];
            if(!is_array($details)){$incomplete=true;continue;}
            foreach($details as $r){
                if(!is_array($r)||!isset($r['amount'])){$incomplete=true;continue;}
                $cents=el_saved_cents($r['amount']);
                if($cents<0)pcs_fail('Negative saved card tender. Review Duty History.',409);
                $sum=bl_add($sum,$cents);
                if($cents===0)continue;
                $pid=(int)($r['provider_id']??0);
                if(!isset($providers[$pid])){$unclassified++;continue;}
                if(!isset($petro[$pid]))continue;
                $slips=filter_var($r['slips']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $slips=$slips===false?null:$slips;
                // A single saved reference plus a single slip may be a transaction number.
                // Never duplicate a provider amount across multiple slips or infer IDs from notes.
                $ref=is_string($r['reference']??null)||is_int($r['reference']??null)?trim((string)$r['reference']):'';
                $status=$slips===1&&$ref!==''?'referenced':($slips!==null&&$slips>1?'batch':'missing');
                $out[]=['sl'=>count($out)+1,'date'=>$s['d'],'reference'=>$ref,'ref_status'=>$status,'slips'=>$slips,'amount'=>bl_decimal($cents)];
            }
            if($sum!==$declared)$incomplete=true;
        }
        if($incomplete)$invalidDuties++;
    }
    $pending=bl_rows($db,'SELECT COUNT(*) n FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id LEFT JOIN cashier_shift_closings c ON c.shift_id=es.id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND (c.status IS NULL OR c.status<>2 OR es.status<>2)',[$branch,$from,$to]);
    $db->commit();
    json_success('Petrocard sales loaded.',['rows'=>$out,'provider_count'=>count($petro),'unclassified'=>$unclassified,'incomplete_duties'=>$invalidDuties,'pending_duties'=>(int)($pending[0]['n']??0),'allowed_actions'=>$actions]);
}catch(Throwable $e){
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());
    error_log('Petrocard sales: '.$e->getMessage());json_error('Unable to load Petrocard Sales Report. Check PHP error log.',500);
}
