<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
if(request_method()!=='POST') json_error('Method not allowed.',405);
$access=require_permission('report-staffs-attendance.php',ACTION_VIEW);
$user=$access['user'];$branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
if($branch<=0||$company<=0||(int)($user['role_type']??0)===2)json_error('Business branch required.',403);
try{
$pdo=db();$q=$pdo->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');$q->execute([$branch,$company]);if(!$q->fetchColumn())json_error('Invalid branch.',403);
$input=request_data();if(isset($input['export_action'])){$action=filter_var($input['export_action'],FILTER_VALIDATE_INT);if(!in_array($action,[5,6,7,8,9],true))json_error('Invalid export action.',422);require_permission('report-staffs-attendance.php',$action);json_success('Export permission verified.');exit;}
$dates=[];foreach(['from','to'] as $key){$v=$input[$key]??'';$d=is_string($v)?DateTimeImmutable::createFromFormat('!Y-m-d',$v):false;if(!$d||$d->format('Y-m-d')!==$v||$v<'2000-01-01'||$v>date('Y-m-d'))json_error('Invalid date range.',422);$dates[$key]=$d;}
if($dates['from']>$dates['to']||$dates['from']->diff($dates['to'])->days>92)json_error('Select a date range of up to 93 days.',422);
$from=$dates['from']->format('Y-m-d');$to=$dates['to']->format('Y-m-d');$days=[];for($d=$dates['from'];$d<=$dates['to'];$d=$d->modify('+1 day'))$days[]=$d->format('Y-m-d');
$types=[1=>'Manager',2=>'Supervisor',3=>'Cashier',4=>'Attender',5=>'Other Staff',6=>'Auditor'];$staff=filter_var($input['staff']??0,FILTER_VALIDATE_INT);if($staff===false||($staff!==0&&!isset($types[$staff])))json_error('Invalid staff type.',422);
$sql='SELECT e.id,e.name,e.staff_type,e.joining_date,e.status FROM employees e WHERE e.branch_id=? AND (e.joining_date IS NULL OR e.joining_date<=?) AND (e.status=1 OR EXISTS (SELECT 1 FROM employee_attendance a WHERE a.employee_id=e.id AND a.branch_id=e.branch_id AND a.record_kind=2 AND a.attendance_date BETWEEN ? AND ?))';$args=[$branch,$to,$from,$to];if($staff){$sql.=' AND e.staff_type=?';$args[]=$staff;}$sql.=' ORDER BY e.name,e.id';$q=$pdo->prepare($sql);$q->execute($args);$employees=$q->fetchAll(PDO::FETCH_ASSOC);
$q=$pdo->prepare('SELECT employee_id,attendance_date,attendance_status,day_fraction FROM employee_attendance WHERE branch_id=? AND record_kind=2 AND attendance_date BETWEEN ? AND ?');$q->execute([$branch,$from,$to]);$records=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$records[$r['employee_id']][$r['attendance_date']]=$r;
$rows=[];foreach($employees as $e){$cells=[];$present=0;$absent=0;$marked=0;$eligible=0;foreach($days as $day){if($e['joining_date']&&$day<$e['joining_date']){$cells[]='N/A';continue;}$eligible++;$r=$records[$e['id']][$day]??null;if(!$r||$r['attendance_status']===null){$cells[]='—';continue;}$marked++;if((int)$r['attendance_status']===1){$half=(int)$r['day_fraction']===2;$present+=$half?0.5:1;$cells[]=$half?'H':'P';}else{$absent++;$cells[]='A';}}$rows[]=['staff'=>$e['name'].' - '.($types[$e['staff_type']]??'Other Staff'),'attendance'=>$present.'/'.$eligible,'present'=>$present,'absent'=>$absent,'marked'=>$marked,'days'=>$cells];}
$manage=false;$menu=menu_by_path('attendance.php');if($menu)$manage=in_array(ACTION_VIEW,array_map('intval',effective_actions_for_menu($user,$menu)),true);
json_success('Attendance report loaded.',['rows'=>$rows,'dates'=>$days,'allowed_actions'=>array_map('intval',$access['actions']),'can_manage'=>$manage]);
}catch(Throwable $e){error_log('Staff attendance report: '.$e->getMessage());json_error('Unable to load attendance report.',500);}
