<?php
/** Read-only cumulative DSR report. */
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
    $access=require_permission('report-cumulative-dsr.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ssr_fail('Cumulative DSR is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-cumulative-dsr.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $rows=function($sql,$args)use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $options=['fuel'=>$rows('SELECT DISTINCT f.id,f.name FROM fuel_types f JOIN fuel_guns g ON g.fuel_type_id=f.id WHERE g.branch_id=? AND f.company_id=? ORDER BY f.name',[$branch,$company]),'cashier'=>$rows('SELECT id,name FROM employees WHERE branch_id=? AND (staff_type=3 OR EXISTS(SELECT 1 FROM employee_shifts es WHERE es.employee_id=employees.id)) ORDER BY name',[$branch]),'shift'=>$rows('SELECT id,shift_name name FROM work_shifts WHERE branch_id=? ORDER BY shift_name',[$branch])];
    $filters=[];foreach($options as $k=>$opts){$v=$input[$k]??'';if($v==='')continue;$id=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!in_array($id,array_map('intval',array_column($opts,'id')),true))ssr_fail('Invalid '.$k.' filter.');$filters[$k]=$id;}
    $where='od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2';$args=[$branch,$from,$to];foreach(['cashier'=>'es.employee_id','shift'=>'es.work_shift_id'] as $k=>$col){if(isset($filters[$k])){$where.=" AND $col=?";$args[]=$filters[$k];}}
    $db->beginTransaction();
    $snap=$rows("SELECT es.id,c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE $where ORDER BY od.business_date,es.started_at,es.id",$args);
    $assign=$rows("SELECT ga.id,ga.employee_shift_id,ga.gun_id,ga.started_at,ga.ended_at,g.gun_code,g.fuel_type_id FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN cashier_shift_closings c ON c.shift_id=es.id JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=od.branch_id WHERE $where",$args);$map=array_column($assign,null,'id');$out=[];$seen=[];
    foreach($snap as $s){$j=json_decode($s['closing_json'],true);if(!isset($j['summary']['fuel']['rows'])||!is_array($j['summary']['fuel']['rows']))ssr_fail('A finalized duty has missing sales details.');foreach($j['summary']['fuel']['rows'] as $r){$id=$r['assignment_id']??0;$g=$map[$id]??null;if(!$g||(int)$g['employee_shift_id']!==(int)$s['id']||isset($seen[$id]))ssr_fail('A finalized duty has inconsistent gun details.');$seen[$id]=true;if(isset($filters['fuel'])&&(int)$g['fuel_type_id']!==$filters['fuel'])continue;foreach(['opening','closing','testing','litres','amount'] as $k){if(!isset($r[$k])||!is_numeric($r[$k]))ssr_fail('A finalized duty has incomplete meter values.');}$product=(string)($r['fuel']??'');if($product==='')ssr_fail('A finalized duty has missing product details.');$key=$g['gun_id'].'|'.$product;$start=$g['started_at'].'|'.str_pad((string)$id,20,'0',STR_PAD_LEFT);$end=($g['ended_at']??$g['started_at']).'|'.str_pad((string)$id,20,'0',STR_PAD_LEFT);if(!isset($out[$key]))$out[$key]=['gun_id'=>(int)$g['gun_id'],'gun'=>$g['gun_code'],'product'=>$product,'opening'=>(float)$r['opening'],'closing'=>(float)$r['closing'],'first'=>$start,'last'=>$end,'testing'=>0,'quantity'=>0,'amount'=>0];$x=&$out[$key];if($start<$x['first']){$x['first']=$start;$x['opening']=(float)$r['opening'];}if($end>$x['last']){$x['last']=$end;$x['closing']=(float)$r['closing'];}$x['testing']+=(int)round($r['testing']*1000);$x['quantity']+=(int)round($r['litres']*1000);$x['amount']+=(int)round($r['amount']*100);unset($x);}}
    foreach($out as &$x){$x['testing']/=1000;$x['quantity']/=1000;$x['amount']/=100;$x['price']=$x['quantity']?round($x['amount']/$x['quantity'],3):0;unset($x['first'],$x['last']);}unset($x);$db->commit();json_success('Cumulative DSR loaded.',['rows'=>array_values($out),'options'=>$options,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Cumulative DSR: '.$e->getMessage());json_error('Unable to load Cumulative DSR.',500);}
