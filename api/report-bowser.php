<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
function bow_fail(string $message,int $code=422): never {throw new RuntimeException($message,$code);}
function bow_date(mixed $v): string {if(!is_string($v)||!($d=DateTimeImmutable::createFromFormat('!Y-m-d',$v))||$d->format('Y-m-d')!==$v)bow_fail('Select a valid date.');return $v;}
try {
 if(request_method()!=='POST')bow_fail('Use POST.',405);
 $access=require_permission('report-bowser.php',ACTION_VIEW);$u=$access['user'];$db=db();$branch=(int)($u['branch_id']??0);$company=(int)($u['company_id']??0);
 $rows=static function(string $sql,array $args)use($db):array{$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
 if(!$rows('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1',[$branch,$company]))bow_fail('Active branch required.',403);
 $input=request_data();
 if(isset($input['export_action'])){$a=filter_var($input['export_action'],FILTER_VALIDATE_INT);if(!in_array($a,[5,6,7,8,9],true))bow_fail('Invalid export action.');require_permission('report-bowser.php',$a);json_success('Export permission verified.');exit;}
 $from=bow_date($input['from']??null);$to=bow_date($input['to']??null);if($from>$to)bow_fail('Invalid date range.');
 $setting=$rows("SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='bunk_tank_options_v1'",[$branch]);$types=json_decode($setting[0]['setting_value']??'{}',true,512,JSON_THROW_ON_ERROR);
 $tanks=$rows('SELECT id,tank_code name FROM fuel_tanks WHERE branch_id=? ORDER BY tank_code',[$branch]);
 $options=['bowser'=>array_values(array_filter($tanks,static fn($r)=>strtoupper((string)($types[$r['id']]['tank_type']??''))==='BOWSER')),'gun'=>$rows('SELECT id,gun_code name FROM fuel_guns WHERE branch_id=? ORDER BY gun_code',[$branch]),'cashier'=>$rows('SELECT id,name FROM employees WHERE branch_id=? AND (staff_type=3 OR EXISTS(SELECT 1 FROM employee_shifts es WHERE es.employee_id=employees.id)) ORDER BY name',[$branch])];
 foreach($options as $key=>$list){$v=$input[$key]??'';if($v!==''&&(!is_scalar($v)||!in_array((string)$v,array_map('strval',array_column($list,'id')),true)))bow_fail('Invalid '.$key.' selection.');}
 $where='f.branch_id=? AND od.business_date BETWEEN ? AND ? AND es.status IN (1,2)';$args=[$branch,$from,$to];
 foreach(['bowser'=>'f.bowser_tank_id','gun'=>'ga.gun_id','cashier'=>'es.employee_id'] as $key=>$col){if(($input[$key]??'')!==''){$where.=" AND $col=?";$args[]=(int)$input[$key];}}
 $result=$rows("SELECT f.bowser_tank_id AS bowser_id,es.employee_id AS cashier_id,od.business_date AS date,t.tank_code AS bowser,g.gun_code AS gun,e.name AS cashier,f.quantity_litres AS quantity FROM bowser_filling_entries f JOIN gun_assignments ga ON ga.id=f.gun_assignment_id JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=f.branch_id JOIN fuel_tanks t ON t.id=f.bowser_tank_id AND t.branch_id=f.branch_id JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=f.branch_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=f.branch_id WHERE $where ORDER BY od.business_date,f.id",$args);
 json_success('Bowser report loaded.',['rows'=>$result,'options'=>$options,'allowed_actions'=>array_map('intval',$access['actions']),'source_ready'=>true]);
} catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());error_log('Bowser report: '.$e->getMessage());json_error('Unable to load Bowser Filling Report.',500);}
