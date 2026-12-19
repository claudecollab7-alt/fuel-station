<?php
/** Read-only DSR edit report. */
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
    $access=require_permission('report-dsr-edit.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ssr_fail('DSR Edit Report is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-dsr-edit.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $q=$db->prepare("SELECT a.id,a.user_id,a.created_at,a.old_data,a.new_data,od.business_date,COALESCE(u.name,CONCAT('User #',a.user_id)) name FROM audit_logs a JOIN menus m ON m.id=a.menu_id AND m.menu_path='dsr.php' LEFT JOIN operational_days od ON od.id=a.record_id AND od.branch_id=a.branch_id LEFT JOIN users u ON u.id=a.user_id AND u.company_id=a.company_id WHERE a.company_id=? AND a.branch_id=? AND a.action_id=3 ORDER BY a.created_at DESC,a.id DESC");
    $q->execute([$company,$branch]);$out=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){$old=json_decode($r['old_data']??'',true);$new=json_decode($r['new_data']??'',true);$date=$old['business_date']??$old['date']??$r['business_date']??$new['business_date']??$new['date']??null;if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||$date<$from||$date>$to)continue;$out[]=['dsr'=>$date,'edited'=>$r['created_at'],'user_id'=>(int)$r['user_id'],'name'=>$r['name']];}
    json_success('DSR edits loaded.',['rows'=>$out,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('DSR Edit Report: '.$e->getMessage());json_error('Unable to load DSR Edit Report.',500);}
