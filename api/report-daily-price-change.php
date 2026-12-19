<?php
/** Read-only fuel price history report. */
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
    $access=require_permission('report-daily-price-change.php',ACTION_VIEW);$user=$access['user'];$db=db();
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-daily-price-change.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $q=$db->prepare('SELECT id,changed_at,updated_by_display,rates_snapshot,changes_snapshot FROM fuel_rate_updates WHERE branch_id=? AND changed_at>=? AND changed_at<DATE_ADD(?,INTERVAL 1 DAY) ORDER BY changed_at DESC,id DESC LIMIT 20001');
    $q->execute([$branch,$from,$to]);
    $columns=[];$out=[];
    while($r=$q->fetch(PDO::FETCH_ASSOC)){
        if(count($out)>=20000)ssr_fail('Too many updates. Select a shorter date range.');
        $snapshot=json_decode($r['rates_snapshot'],true,512,JSON_THROW_ON_ERROR);
        $changes=json_decode($r['changes_snapshot'],true,512,JSON_THROW_ON_ERROR);
        $rates=[];$changed=[];
        foreach($snapshot as $key=>$item){
            if(!preg_match('/^fuel:[0-9]+$/D',(string)$key))continue;
            $columns[$key]??=(string)$item['name'];
            $rates[$key]=isset($item['rate'])&&is_numeric($item['rate'])?(float)$item['rate']:null;
            if(array_key_exists($key,$changes))$changed[]=$key;
        }
        $out[]=['date'=>$r['changed_at'],'updated_by'=>$r['updated_by_display'],'rates'=>$rates,'changed'=>$changed];
    }
    $q=$db->prepare('SELECT id,name FROM fuel_types WHERE company_id=? AND status=1 ORDER BY id');$q->execute([$company]);
    if(!$columns){foreach($q->fetchAll(PDO::FETCH_ASSOC) as $f)$columns['fuel:'.$f['id']]=$f['name'];}
    $items=[];foreach($columns as $key=>$name)$items[]=['key'=>$key,'name'=>$name];
    json_success('Report loaded.',['rows'=>$out,'items'=>$items,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Daily Fuel Price Change: '.$e->getMessage());json_error('Unable to load report.',500);}
