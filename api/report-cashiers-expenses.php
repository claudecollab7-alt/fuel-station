<?php
/** Fuel Station ERP | Incomes / Expenses > Cashier Expenses.
 * Read only: expenses posted by cashier-shift-closing.php.
 * Expense names are maintained through the EXISTING api/office-expenses.php.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function cae_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function cae_scope(PDO $db,array $user): int {
    if ((int)($user['role_type']??0)===2) cae_fail('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1) cae_fail('Your login is not assigned to a branch.',403);
    $q=$db->prepare('SELECT 1 FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1 LIMIT 1');
    $q->execute([$branch]);if(!$q->fetchColumn())cae_fail('Branch or business is inactive.',403);
    return $branch;
}
function cae_column_exists(PDO $db,string $table,string $column): bool {
    // Fixed identifiers: never interpolate user-controlled values into SQL.
    $check=$db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
    $check->execute([$table,$column]);return (bool)$check->fetchColumn();
}
function cae_date(mixed $value,string $label): string {
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))cae_fail('Invalid '.$label.'.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$date||$date->format('Y-m-d')!==$value||$value<'2000-01-01')cae_fail('Invalid '.$label.'.');
    return $value;
}
function cae_int(mixed $value,string $label): int {
    if($value===null||$value==='')return 0;
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($id===false)cae_fail('Invalid '.$label.'.');
    return (int)$id;
}
function cae_types(PDO $db,int $branch): array {
    $q=$db->prepare("SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='office_expense_types_v1' LIMIT 1");
    $q->execute([$branch]);$raw=$q->fetchColumn();$data=is_string($raw)?json_decode($raw,true):null;
    $types=[];
    if(is_array($data)&&is_array($data['types']??null))foreach($data['types'] as $type){
        if(is_array($type) && (int)($type['id']??0)>0 && trim((string)($type['name']??''))!==''){
            $types[]=['id'=>(int)$type['id'],'name'=>(string)$type['name']];
        }
    }
    return $types;
}
function cae_setup(PDO $db,int $branch,array $access): array {
    $q=$db->prepare('SELECT DISTINCT e.id,e.name FROM employees e JOIN employee_shifts es ON es.employee_id=e.id JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=? WHERE e.branch_id=? ORDER BY e.name,e.id');
    $q->execute([$branch,$branch]);$cashiers=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT ws.id,ws.shift_name AS name FROM work_shifts ws WHERE ws.branch_id=? ORDER BY ws.shift_name,ws.id');
    $q->execute([$branch]);$shifts=$q->fetchAll(PDO::FETCH_ASSOC);
    $masterMenu=menu_by_path('office-expenses.php');
    $masterActions=$masterMenu?effective_actions_for_menu($access['user'],$masterMenu):[];
    return ['cashiers'=>$cashiers,'shifts'=>$shifts,'types'=>cae_types($db,$branch),
        'master_actions'=>array_values(array_map('intval',$masterActions)),
        'allowed_actions'=>array_values(array_map('intval',$access['actions']))];
}
function cae_snapshots(PDO $db,array $shiftIds): array {
    $map=[];
    if(!$shiftIds)return $map;
    $chunks=array_chunk(array_keys($shiftIds),300);
    foreach($chunks as $chunk){
        $marks=implode(',',array_fill(0,count($chunk),'?'));
        $q=$db->prepare('SELECT shift_id,closing_json FROM cashier_shift_closings WHERE status=2 AND shift_id IN ('.$marks.')');
        $q->execute($chunk);
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
            $snapshot=json_decode((string)$r['closing_json'],true);
            if(!is_array($snapshot)||!is_array($snapshot['adjustments']??null))continue;
            foreach($snapshot['adjustments'] as $item){
                if(!is_array($item)||($item['adjustment_kind']??'')!=='cashier_expense')continue;
                $expenseId=(int)($item['entry_id']??0);
                if($expenseId>0)$map[$expenseId]=$item;
            }
        }
    }
    return $map;
}
function cae_rows(PDO $db,int $branch,array $filters): array {
    $cashier=cae_int($filters['cashier_id']??'0','cashier');
    $shift=cae_int($filters['shift_id']??'0','shift');
    $type=trim((string)($filters['expense_type']??''));
    if(mb_strlen($type)>120)cae_fail('Invalid expense type.');
    $from=trim((string)($filters['from']??''));$to=trim((string)($filters['to']??''));
    if(($from==='')!==($to===''))cae_fail('Choose both Start Date and End Date.');
    if($from!==''){
        $from=cae_date($from,'Start Date');$to=cae_date($to,'End Date');
        if($from>$to)cae_fail('Start Date must not be after End Date.');
    }
    $sql='SELECT x.id,x.employee_shift_id,x.description,x.amount,x.expense_date,x.notes,
             od.business_date,e.name AS cashier_name,e.id AS cashier_id,
             ws.id AS work_shift_id,ws.shift_name
          FROM expenses x
          JOIN employee_shifts es ON es.id=x.employee_shift_id
          JOIN operational_days od ON od.id=x.operational_day_id AND od.branch_id=?
          JOIN employees e ON e.id=es.employee_id AND e.branch_id=?
          JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=?
          WHERE x.branch_id=? AND x.status=1 AND x.employee_shift_id IS NOT NULL AND es.status=2';
    $params=[$branch,$branch,$branch,$branch];
    if($cashier>0){$sql.=' AND es.employee_id=?';$params[]=$cashier;}
    if($shift>0){$sql.=' AND es.work_shift_id=?';$params[]=$shift;}
    if($from!==''){$sql.=' AND od.business_date BETWEEN ? AND ?';$params[]=$from;$params[]=$to;}
    $sql.=' ORDER BY od.business_date DESC,x.id DESC LIMIT 5001';
    $q=$db->prepare($sql);$q->execute($params);$raw=$q->fetchAll(PDO::FETCH_ASSOC);
    if(count($raw)>5000)cae_fail('More than 5,000 shift expenses match. Narrow the dates or select a cashier.',409);
    $shiftIds=[];foreach($raw as $r)$shiftIds[(int)$r['employee_shift_id']]=true;
    $details=cae_column_exists($db,'cashier_shift_closings','closing_json')?cae_snapshots($db,$shiftIds):[];
    $rows=[];$totalPaise=0;$types=[];
    foreach($raw as $r){
        $id=(int)$r['id'];$desc=(string)$r['description'];$entry=$details[$id]??null;
        // The shift-closing API saves the category name in the description and
        // the unmodified category + optional notes in its closing JSON.
        $parts=explode(' – ',$desc,2);
        $name=trim((string)($entry['expense_type']??$parts[0]));
        $notes=trim((string)($entry['notes']??$r['notes']??($parts[1]??'')));
        if($name==='')$name='Other Expense';
        if($type!=='' && mb_strtolower($name,'UTF-8')!==mb_strtolower($type,'UTF-8'))continue;
        $amount=(float)$r['amount'];$totalPaise+=erp_calc_cents($amount);
        $types[mb_strtolower($name,'UTF-8')]=$name;
        $rows[]=['id'=>$id,'date'=>(string)$r['business_date'],'cashier_id'=>(int)$r['cashier_id'],
            'cashier_name'=>(string)$r['cashier_name'],'shift_id'=>(int)$r['work_shift_id'],
            'shift_name'=>(string)$r['shift_name'],'expense_type'=>$name,'amount'=>$amount,'notes'=>$notes];
    }
    return ['rows'=>$rows,'total'=>round($totalPaise/100,2),'historical_types'=>array_values($types)];
}
try{
    if(request_method()!=='GET')cae_fail('Cashier expenses are recorded only during Shift Closing. This page is read-only.',405);
    $access=require_permission('report-cashiers-expenses.php',ACTION_VIEW);
    $db=db();$branch=cae_scope($db,$access['user']);
    if(isset($_GET['export_action'])){ $action=cae_int($_GET['export_action'],'export action'); if(!in_array($action,[5,6,7,8,9],true))cae_fail('Invalid export action.'); require_permission('report-cashiers-expenses.php',$action); json_success('Export permission verified.'); exit; }
    $view=trim((string)($_GET['view']??'setup'));
    if($view==='setup')json_success('Cashier expense options loaded.',cae_setup($db,$branch,$access));
    if($view==='rows'){
        if(!cae_column_exists($db,'expenses','employee_shift_id'))cae_fail('Shift expense link is missing. Run sql/06_cashier_shift_one_table.sql first.',409);
        json_success('Cashier expenses loaded.',cae_rows($db,$branch,$_GET));
    }
    cae_fail('Unsupported view.',404);
}catch(Throwable $e){
    if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500)json_error($e->getMessage(),$e->getCode());
    $ref=substr(bin2hex(random_bytes(8)),0,10);
    error_log('Cashier Expenses ['.$ref.'] '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
    json_error('Unable to load cashier expenses. Error reference: '.$ref.'. Check PHP error log.',500);
}
