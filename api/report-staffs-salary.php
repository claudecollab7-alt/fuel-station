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
    $access=require_permission('report-staffs-salary.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ssr_fail('Staff Salary is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ssr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ssr_fail('Invalid report export action.',422);
        require_permission('report-staffs-salary.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ssr_date($input['from']??null,'From Date');$to=ssr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ssr_fail('From Date cannot be later than To Date.');
    if($to>$today)ssr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ssr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $rows=function($sql,$args)use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $staff=$rows('SELECT id,name,staff_type,joining_date,salary_type,salary_amount FROM employees WHERE branch_id=? ORDER BY name,id',[$branch]);
    $types=[1=>'Manager',2=>'Supervisor',3=>'Cashier',4=>'Attender',5=>'Other',6=>'Auditor'];
    $options=['staff'=>array_map(fn($e)=>['id'=>$e['id'],'name'=>$e['name'].' - '.($types[$e['staff_type']]??'Other')],$staff)];
    $employees=array_column($staff,null,'id');
    $selected=$input['staff']??'';
    if($selected!=='' && (!ctype_digit((string)$selected)||!isset($employees[(int)$selected])))ssr_fail('Invalid staff filter.');
    $where='od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2';$args=[$branch,$from,$to];
    if($selected!==''){$where.=' AND es.employee_id=?';$args[]=(int)$selected;}
    $db->beginTransaction();
    $settings=$rows("SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='bunk_gun_incentives_v1'",[$branch]);
    $cfg=$settings?json_decode($settings[0]['setting_value'],true,512,JSON_THROW_ON_ERROR):[];
    $snap=$rows("SELECT es.id,es.employee_id,e.name cashier,e.incentive_status,od.business_date,es.ended_at,c.difference_amount,c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id WHERE $where ORDER BY od.business_date,es.ended_at,es.id",$args);
    $assign=array_column($rows('SELECT ga.id,ga.gun_id,ga.employee_shift_id FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=od.branch_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ?',[$branch,$from,$to]),null,'id');
    $daily=[];
    $get=function($id,$date)use(&$daily,$employees){$key=$date.':'.$id;if(!isset($daily[$key]))$daily[$key]=['date'=>$date,'staff'=>$employees[$id]['name'],'basic'=>0,'incentive'=>0,'difference'=>0,'advance'=>0,'deduction'=>0,'final'=>0];return $key;};
    foreach($rows('SELECT employee_id,attendance_date,attendance_status,day_fraction FROM employee_attendance WHERE branch_id=? AND record_kind=2 AND attendance_date BETWEEN ? AND ?',[$branch,$from,$to]) as $a){$id=(int)$a['employee_id'];if(!isset($employees[$id])||($selected!==''&&$id!=(int)$selected))continue;$e=$employees[$id];$date=$a['attendance_date'];if($e['joining_date']&&$date<$e['joining_date'])continue;$k=$get($id,$date);if((int)$a['attendance_status']===1)$daily[$k]['basic']+=erp_calc_salary_day((float)$e['salary_amount'],(int)$a['day_fraction']===2?0.5:1.0,(int)$e['salary_type'],(int)(new DateTimeImmutable($date))->format('t'));}
    foreach($rows('SELECT employee_id,entry_date,entry_type,amount FROM employee_salary_ledger WHERE branch_id=? AND entry_date BETWEEN ? AND ? AND entry_type IN (2,3,4)',[$branch,$from,$to]) as $a){$id=(int)$a['employee_id'];if(!isset($employees[$id])||($selected!==''&&$id!=(int)$selected))continue;$k=$get($id,$a['entry_date']);if((int)$a['entry_type']===4)$daily[$k]['deduction']+=(float)$a['amount'];else $daily[$k]['advance']+=((int)$a['entry_type']===2?1:-1)*(float)$a['amount'];}

    foreach($snap as $s){
        $j=json_decode($s['closing_json'],true,512,JSON_THROW_ON_ERROR);$fuel=$j['summary']['fuel']['rows']??null;
        if(!is_array($fuel))ssr_fail('A finalized duty has incomplete sales details.');
        $x=['cashier_id'=>(int)$s['employee_id'],'cashier'=>$s['cashier'],'date'=>$j['actual_ended_at']??$s['ended_at']??$s['business_date'],'guns'=>'','amount'=>0,'incentive'=>0];$guns=[];$litres=[];
        foreach($fuel as $r){if(!is_numeric($r['litres']??null)||!is_numeric($r['amount']??null))ssr_fail('Incomplete finalized sales values.');$x['amount']+=(float)$r['amount'];$guns[]=(string)($r['name']??'');$ga=$assign[$r['assignment_id']??0]??null;if(!$ga||(int)$ga['employee_shift_id']!==(int)$s['id'])ssr_fail('Missing historical gun assignment.');$gid=(int)$ga['gun_id'];$litres[$gid]=($litres[$gid]??0)+(float)$r['litres'];}
        if(($cfg['enabled']??false)===true&&(int)$s['incentive_status']===1){foreach($litres as $gid=>$qty){$rule=$cfg['guns'][$gid]??null;if(!$rule)continue;$rate=$rule['rate_per_litre']??null;$target=$rule['min_sales_litres']??null;if(!is_numeric($rate)||!is_numeric($target)||$rate<0||$target<0)ssr_fail('Invalid incentive configuration.');$qty=round($qty,3);if($qty>= (float)$target)$x['incentive']+=max(0,$qty)*(float)$rate;}}
        $x['guns']=implode(', ',array_unique(array_filter($guns)));$x['amount']=round($x['amount'],2);$x['incentive']=round($x['incentive'],2);$k=$get((int)$s['employee_id'],$s['business_date']);$daily[$k]['incentive']+=$x['incentive'];$daily[$k]['difference']+=(float)$s['difference_amount'];
    }
    foreach($daily as &$r){foreach(['basic','incentive','difference','advance','deduction'] as $f)$r[$f]=round($r[$f],2);$r['final']=round($r['basic']+$r['incentive']+$r['difference']-$r['deduction'],2);}unset($r);ksort($daily);$out=array_values($daily);
    $db->commit();json_success('Staff Salary loaded.',['rows'=>$out,'options'=>$options,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Staff Salary: '.$e->getMessage());json_error('Unable to load Staff Salary.',500);}
