<?php
/** Actual cashier cash handovers, classified by recorded denominations. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
const CC_ROUTE='report-coins-collection.php';
const CC_COIN_VALUES=[1,2,5,10,20];
function cc_fail(string $m,int $status=422): never {throw new RuntimeException($m,$status);}
function cc_rows(PDO $db,string $sql,array $args): array {$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);}
function cc_date(mixed $v,string $label): string {
    $d=is_string($v)?DateTimeImmutable::createFromFormat('!Y-m-d',$v):false;
    if(!$d||$d->format('Y-m-d')!==$v||$v<'2000-01-01'||$v>date('Y-m-d'))cc_fail('Select a valid '.$label.'.');
    return $v;
}
try{
    if(request_method()!=='GET')cc_fail('Read-only report.',405);
    $access=require_permission(CC_ROUTE,ACTION_VIEW);$u=$access['user'];$db=db();
    $branch=(int)($u['branch_id']??0);
    if((int)($u['role_type']??0)===2||!$branch)cc_fail('Use an active branch login.',403);
    if(!cc_rows($db,'SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1',[$branch]))
        cc_fail('Branch or business is inactive.',403);
    if(isset($_GET['export_action'])){
        $a=filter_var($_GET['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($a,[5,6,7,8,9],true))cc_fail('Invalid export action.');
        require_permission(CC_ROUTE,$a);json_success('Export permission verified.');exit;
    }
    $actions=array_map('intval',$access['actions']);
    $view=$_GET['view']??'setup';
    if($view==='setup'){json_success('Options loaded.',['allowed_actions'=>$actions]);exit;}
    if($view!=='rows')cc_fail('Unsupported report view.',404);
    $from=cc_date($_GET['from']??null,'Start Date');$to=cc_date($_GET['to']??null,'End Date');
    if($from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)cc_fail('Select a valid date range of up to 366 days.');
    $end=(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
    // entry_type=2 is a persisted cash handover. Never double-count closing JSON copies.
    // recorded_at is anchored to the chosen adjustment transaction date, including backdated entries.
    $receipts=cc_rows($db,'SELECT ec.id,DATE(ec.recorded_at) AS d,ec.amount,ec.denominations_json FROM employee_cash_entries ec JOIN employee_shifts es ON es.id=ec.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND ec.entry_type=2 AND ec.recorded_at>=? AND ec.recorded_at<? ORDER BY ec.recorded_at,ec.id LIMIT 50001',[$branch,$from.' 00:00:00',$end.' 00:00:00']);
    if(count($receipts)>50000)cc_fail('Narrow the date range: too many receipts.',409);
    $daily=[];
    foreach($receipts as $r){
        $d=$r['d'];
        if(!isset($daily[$d]))$daily[$d]=['date'=>$d,'amount'=>0,'counted'=>0,'missing'=>0,'invalid'=>0];
        // Reuse the existing strict validator, including exact agreement with the saved cash amount.
        $raw=$r['denominations_json'];
        if($raw===null||trim((string)$raw)===''){$daily[$d]['missing']++;continue;}
        try{
            $counts=json_decode((string)$raw,true,512,JSON_THROW_ON_ERROR);
            $counts=erp_calc_cash_denominations($counts,(string)$r['amount']);
            if($counts===null){$daily[$d]['missing']++;continue;}
        }catch(JsonException|RuntimeException $e){$daily[$d]['invalid']++;continue;}
        $value=0;
        foreach(CC_COIN_VALUES as $denom)$value+=$denom*($counts[$denom]??0);
        $daily[$d]['amount']+=$value;
        $daily[$d]['counted']++;
    }
    $rows=[];
    foreach($daily as $r){
        // A genuinely recorded note-only receipt can yield 0. Missing counts cannot.
        if(!$r['counted'])$r['amount']=null;
        $r['sl']=count($rows)+1;$rows[]=$r;
    }
    json_success('Coins collection loaded.',['rows'=>$rows,'allowed_actions'=>$actions]);
}catch(Throwable $e){
    if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());
    error_log('Coins collection report: '.$e->getMessage());json_error('Unable to load Coins Collection Report. Check PHP error log.',500);
}
