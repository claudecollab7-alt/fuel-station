<?php
/** Fuel Station ERP | Cashiers On Duty. Existing operational_days / employee_shifts / gun_assignments are authoritative. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
/** Local duty-period helpers using the existing working date and shift master. */
function duty_period_end(string $date,string $start,string $endDate,string $endTime): string {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$endDate);
    if(!$d || $d->format('Y-m-d')!==$endDate || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D',$endTime)) throw new RuntimeException('Choose a valid shift closing date and time.',422);
    $end=$endDate.' '.$endTime.(strlen($endTime)===5?':00':'');
    if($end<=$start || $endDate<$date || $endDate>(new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d') || (new DateTimeImmutable($end))->getTimestamp()-(new DateTimeImmutable($start))->getTimestamp()>86400) throw new RuntimeException('Planned closing must be after opening, within 24 hours. Select the next date for night shift.',422);
    return $end;
}

function duty_period_default(string $date,string $configuredStart,string $configuredEnd): string {
    $day=new DateTimeImmutable($date);
    if($configuredEnd<=$configuredStart)$day=$day->modify('+1 day');
    return $day->format('Y-m-d').' '.(strlen($configuredEnd)===5?$configuredEnd.':00':$configuredEnd);
}

function duty_period_overlap(string $start,string $end,string $otherStart,?string $otherEnd): bool {
    return $otherStart<$end && ($otherEnd===null || $otherEnd>$start);
}

function duty_meter_compare(string $a,string $b): int {
    // Readings are DECIMAL with 3 places; avoid float precision loss.
    $norm=static function(string $v):string{[$n,$f]=array_pad(explode('.',$v,2),2,'');return str_pad(ltrim($n,'0'),18,'0',STR_PAD_LEFT).str_pad(substr($f,0,3),3,'0');};
    return strcmp($norm($a),$norm($b));
}

function duty_shift_end_sql(string $alias='es'): string {
    if(!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D',$alias)) throw new InvalidArgumentException('Invalid SQL alias');
    $end='TIMESTAMP(DATE_ADD(dp_od.business_date, INTERVAL (dp_ws.end_time <= dp_ws.start_time) DAY), dp_ws.end_time)';
    return '(SELECT '.$end.' FROM operational_days dp_od JOIN work_shifts dp_ws ON dp_ws.id='.$alias.'.work_shift_id AND dp_ws.branch_id=dp_od.branch_id WHERE dp_od.id='.$alias.'.operational_day_id AND dp_ws.start_time IS NOT NULL AND dp_ws.end_time IS NOT NULL AND dp_ws.end_time<>dp_ws.start_time AND '.$end.' > '.$alias.'.started_at AND DATE('.$alias.'.started_at)=dp_od.business_date)';
}

/** Local cashier duty date and fuel rate rules. */
function duty_now(): string { return (new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s'); }
function duty_stamp(string $date,mixed $time,bool $closing=false): string {
    $now=duty_now();
    if ($time===null || $time==='') $stamp=$date===substr($now,0,10)?$now:$date.($closing?' 23:59:59':' 00:00:00');
    else {
        if (!is_string($time)||!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D',$time)) throw new RuntimeException('Enter a valid actual duty time.',422);
        $stamp=$date.' '.$time.(strlen($time)===5?':00':'');
    }
    if ($stamp>$now) throw new RuntimeException('Duty date/time cannot be in the future.',422);
    return $stamp;
}
function duty_day_rate(PDO $db,int $branch,int $fuel,string $date): ?array {
    $q=$db->prepare('SELECT id,rate,effective_at FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at < DATE_ADD(?, INTERVAL 1 DAY) ORDER BY effective_at DESC,id DESC LIMIT 1');
    $q->execute([$branch,$fuel,$date]);$row=$q->fetch(PDO::FETCH_ASSOC);
    return $row && (float)$row['rate']>0?$row:null;
}

function cod_fail(string $message, int $http=422): never { throw new RuntimeException($message,$http); }
function cod_error(Throwable $e): never {
    if ($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<600) json_error($e->getMessage(),(int)$e->getCode());
    $ticket=bin2hex(random_bytes(6));
    error_log('[Duty '.$ticket.'] '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
    json_error('Cashier duty server error (api/cashiers-on-duty.php). Reference: '.$ticket.'. Contact support with this reference.',500);
}
function cod_day(): string { return (new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d'); }
function cod_scope(PDO $db,array $user,bool $lock=false): array {
    if ((int)($user['role_type']??0)===2) cod_fail('Use a branch login for cashier duty.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1)cod_fail('No branch assigned.',403);
    $s=$db->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1 LIMIT 1'.($lock?' FOR UPDATE':''));
    $s->execute([$branch]);$r=$s->fetch(PDO::FETCH_ASSOC);
    if(!$r)cod_fail('This branch or business is inactive.',403);
    return [(int)$r['id'],(int)$r['company_id']];
}
function cod_reading(mixed $value): string {
    if(!is_string($value)&&!is_int($value)&&!is_float($value))cod_fail('Enter a valid meter reading.');
    $str=trim((string)$value);
    if(!preg_match('/^(?:0|[1-9][0-9]{0,14})(?:\.[0-9]{1,3})?$/D',$str))cod_fail('Meter readings must be nonnegative with up to 3 decimal places.');
    [$integer,$fraction]=array_pad(explode('.',$str,2),2,'');
    return $integer.'.'.str_pad($fraction,3,'0');
}
function cod_date(mixed $value): string {
    if(!is_string($value))cod_fail('Select a date.');
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$dt||$dt->format('Y-m-d')!==$value||$value<'2000-01-01'||$value>cod_day())cod_fail('Choose a valid date not later than today.');
    return $value;
}
/** Require a saved Present attendance record for the same business date as the gun duty. */
function cod_require_present(PDO $db,int $employeeId,int $branch,string $date): void {
    // Lock the saved attendance row so it cannot be changed concurrently while
    // this assignment is committed. Never mark attendance automatically here.
    $s=$db->prepare('SELECT a.id FROM employee_attendance a
        JOIN employees e ON e.id=a.employee_id AND e.branch_id=a.branch_id
        WHERE a.employee_id=? AND a.branch_id=? AND a.record_kind=2
          AND a.attendance_date=? AND a.attendance_status=1 AND e.status=1
        LIMIT 1 FOR UPDATE');
    $s->execute([$employeeId,$branch,$date]);
    if(!$s->fetchColumn())cod_fail('Employee must be marked Present in Attendance Management for '.$date.' before assigning guns.',409);
}
function cod_order(PDO $db,int $branch,array &$guns): void {
    $s=$db->prepare("SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='gun_settings_order_v1' LIMIT 1");
    $s->execute([$branch]);$j=json_decode((string)$s->fetchColumn(),true);$sort=is_array($j)&&is_array($j['guns']??null)?$j['guns']:[];
    $pos=[];foreach($sort as $v){ if(ctype_digit((string)$v)&&!isset($pos[(int)$v]))$pos[(int)$v]=count($pos); }
    usort($guns,static fn(array $a,array $b)=>($pos[$a['id']]??PHP_INT_MAX)<=>($pos[$b['id']]??PHP_INT_MAX) ?: ($a['id']<=>$b['id']));
}
function cod_avatar(mixed $json): ?string {
    $files=json_decode((string)($json??'[]'),true);
    if(!is_array($files))return null;
    foreach($files as $item){$path=is_array($item)?(string)($item['path']??''):'';
       if(preg_match('~^uploads/employees/[a-f0-9]{32}\.(?:jpg|jpeg|png|webp|gif)$~iD',$path))return $path;
    }
    return null;
}
function cod_existing_duty(array $employee,string $date,int $shiftId,string $start,string $end): ?int {
        $employeeShiftId=null;
        foreach($employee['history'] as $row){
            // Matched by working date and shift only; clock times are not compared.
            $same=(string)$row['business_date']===$date && (int)$row['work_shift_id']===$shiftId;
            $open=(int)$row['status']===1 && $row['ended_at']===null;
            if($same && $open){
                if($employeeShiftId!==null)cod_fail('Multiple active duties for '.$employee['name'].' on '.$date.'. Review Duty History.',409);
                $employeeShiftId=(int)$row['id'];continue;
            }
            if($open)cod_fail($employee['name'].': duty #'.$row['id'].' (working date '.$row['business_date'].') is still open. Close it in Cashier Shift Closing before giving a new duty.',409);
            // A closed duty on the same working date and shift does not block a new duty for the same cashier.
        }
    return $employeeShiftId;
}
function cod_existing_gun(array $gun,?int $employeeShiftId,string $start,string $end): ?array {
            $own=null;
            foreach($gun['history'] as $h){
                if($employeeShiftId!==null && (int)$h['employee_shift_id']===$employeeShiftId){
                    if($own!==null || (int)$h['assignment_status']!==1 || $h['ended_at']!==null)cod_fail($gun['name'].': assignment in duty #'.$employeeShiftId.' is not a single active assignment. Review Duty History.',409);
                    $own=$h;continue;
                }
                if((int)$h['assignment_status']===1 && $h['ended_at']===null)cod_fail($gun['name'].' - '.$gun['fuel_name'].': still on open duty #'.$h['employee_shift_id'].' ('.$h['cashier'].', working date '.$h['business_date'].'). Close that duty in Cashier Shift Closing first.',409);
            }
    return $own;
}
function cod_data(PDO $db,int $branch,int $company,bool $lock=false,?string $date=null): array {
    $date=$date??cod_day();
    $employees=$db->prepare('SELECT e.id,e.name,e.employee_code,e.media_files,a.attendance_status,a.day_fraction
        FROM employees e LEFT JOIN employee_attendance a
            ON a.employee_id=e.id AND a.branch_id=e.branch_id
           AND a.record_kind=2 AND a.attendance_date=?
        WHERE e.branch_id=? AND e.status=1 ORDER BY e.name,e.id');
    $employees->execute([$date,$branch]);$staff=[];
    foreach($employees->fetchAll(PDO::FETCH_ASSOC) as $r)$staff[]=[
        'id'=>(int)$r['id'],'ref'=>encryptReference('employee',(int)$r['id']),
        'name'=>(string)$r['name'],'code'=>(string)$r['employee_code'],'avatar'=>cod_avatar($r['media_files']??null),
        // Only a saved manual Present (1) qualifies; absent/null never qualifies.
        'attendance_status'=>$r['attendance_status']===null?null:(int)$r['attendance_status'],
        'day_fraction'=>$r['day_fraction']===null?null:(int)$r['day_fraction']
    ];
    $shifts=$db->prepare('SELECT id,shift_name,start_time,end_time FROM work_shifts WHERE branch_id=? AND status=1 ORDER BY id');
    $shifts->execute([$branch]);$shiftList=[];
    foreach($shifts->fetchAll(PDO::FETCH_ASSOC) as $r)$shiftList[]=['id'=>(int)$r['id'],'name'=>(string)$r['shift_name'],'start_time'=>(string)$r['start_time'],'end_time'=>(string)$r['end_time']];
    $sql='SELECT g.id,g.gun_code,g.fuel_type_id,f.name AS fuel_name,g.opening_meter_value,g.opening_meter_date
        FROM fuel_guns g JOIN fuel_types f ON f.id=g.fuel_type_id AND f.company_id=?
        WHERE g.branch_id=? AND g.status=1 ORDER BY g.id'.($lock?' FOR UPDATE':'');
    $s=$db->prepare($sql);$s->execute([$company,$branch]);$guns=[];
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r)$guns[]=['id'=>(int)$r['id'],'ref'=>encryptReference('fuel-gun',(int)$r['id']),
        'name'=>(string)$r['gun_code'],'fuel_type_id'=>(int)$r['fuel_type_id'],'fuel_name'=>(string)$r['fuel_name'],
        'initial_reading'=>$r['opening_meter_value']===null?null:(string)$r['opening_meter_value'],
        'initial_date'=>$r['opening_meter_date']===null?null:(string)$r['opening_meter_date']];
    cod_order($db,$branch,$guns);
    $s=$db->prepare('SELECT t.id,t.tank_code,t.fuel_type_id FROM fuel_tanks t WHERE t.branch_id=? AND t.status=1 ORDER BY t.tank_code,t.id');
    $s->execute([$branch]);$tanks=[];
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r)$tanks[]=['id'=>(int)$r['id'],'name'=>(string)$r['tank_code'],'fuel_type_id'=>(int)$r['fuel_type_id']];
    $mapq=$db->prepare('SELECT m.id,m.gun_id,m.tank_id,m.started_at FROM fuel_gun_tank_mapping m JOIN fuel_guns g ON g.id=m.gun_id WHERE g.branch_id=? AND m.ended_at IS NULL ORDER BY m.id'.($lock?' FOR UPDATE':''));
    $mapq->execute([$branch]);$maps=[];
    foreach($mapq->fetchAll(PDO::FETCH_ASSOC) as $m){$id=(int)$m['gun_id'];if(isset($maps[$id]))cod_fail('A gun has two active tank mappings. Correct Tank to Guns Mapping.',409);$maps[$id]=['id'=>(int)$m['id'],'tank_id'=>(int)$m['tank_id'],'started_at'=>(string)$m['started_at']];}
    $historyq=$db->prepare('SELECT ga.id,ga.gun_id,ga.employee_shift_id,ga.started_at,ga.ended_at,COALESCE(ga.ended_at,'.duty_shift_end_sql('es').') AS period_end,ga.opening_meter_value,ga.closing_meter_value,ga.status AS assignment_status,es.status AS duty_status,e.name AS cashier,od.business_date,es.employee_id,es.work_shift_id
       FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=?
       JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=g.branch_id
       JOIN employees e ON e.id=es.employee_id AND e.branch_id=g.branch_id WHERE es.status<>3
       ORDER BY ga.started_at,ga.id');
    $historyq->execute([$branch]);$history=[];
    foreach($historyq->fetchAll(PDO::FETCH_ASSOC) as $a)$history[(int)$a['gun_id']][]=$a;
    foreach($guns as &$gun){$id=$gun['id'];$gun['tank_id']=$maps[$id]['tank_id']??null;
      $rows=$history[$id]??[];$gun['history']=$rows;$gun['last_duty']=$rows?end($rows):null;
      $gun['active_assignment']=null;$gun['suggested_reading']=($gun['initial_date']===null||$gun['initial_date']<=$date)?$gun['initial_reading']:null;
      foreach($rows as $a){if($a['ended_at']===null)$gun['active_assignment']=['assignment_id'=>(int)$a['id'],'employee_shift_id'=>(int)$a['employee_shift_id']];
        if($a['closing_meter_value']!==null&&(string)$a['business_date']<$date)$gun['suggested_reading']=$a['closing_meter_value'];}
    }unset($gun);
    $staffq=$db->prepare('SELECT es.id,es.employee_id,es.work_shift_id,es.status,es.started_at,es.ended_at,COALESCE(es.ended_at,'.duty_shift_end_sql('es').') AS period_end,od.business_date FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND es.status<>3 ORDER BY es.started_at,es.id');
    $staffq->execute([$branch]);$staffHistory=[];
    foreach($staffq->fetchAll(PDO::FETCH_ASSOC) as $row)$staffHistory[(int)$row['employee_id']][]=$row;
    foreach($staff as &$emp){
      $rows=$staffHistory[$emp['id']]??[];$emp['history']=$rows;$emp['on_duty']=false;$emp['last_duty']=$rows?end($rows):null;
      foreach($rows as $row)if((int)$row['status']===1 && $row['ended_at']===null && (string)$row['business_date']===$date){$emp['on_duty']=true;break;}
    }unset($emp);
    // A pending duty is defined by its saved status, not whether the shift is in the past.
    // Do not hide a duty because of missing/changed gun or shift master metadata.
    $actq=$db->prepare('SELECT es.id,es.employee_id,es.work_shift_id,e.name AS employee_name,ws.shift_name,es.started_at,od.business_date,'.duty_shift_end_sql('es').' AS shift_end_at
       FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id
       JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id
       LEFT JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=od.branch_id
       WHERE od.branch_id=? AND od.business_date=? AND es.status=1 AND es.ended_at IS NULL
       ORDER BY es.started_at DESC,es.id DESC');
    $actq->execute([$branch,$date]);$duties=[];
    $gunNames=$db->prepare('SELECT g.gun_code,ft.name AS fuel_name FROM gun_assignments ga
        JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=?
        LEFT JOIN fuel_types ft ON ft.id=g.fuel_type_id AND ft.company_id=?
        WHERE ga.employee_shift_id=? AND ga.status=1 AND ga.ended_at IS NULL ORDER BY g.gun_code,ga.id');
    foreach($actq->fetchAll(PDO::FETCH_ASSOC) as $r){
       $gunNames->execute([$branch,$company,(int)$r['id']]);$labels=[];
       foreach($gunNames->fetchAll(PDO::FETCH_ASSOC) as $g)$labels[]=$g['gun_code'].($g['fuel_name']!==null?' - '.$g['fuel_name']:'');
       $duties[]=['id'=>(int)$r['id'],'ref'=>encryptReference('employee-shift',(int)$r['id']),
       'employee_id'=>(int)$r['employee_id'],'work_shift_id'=>(int)$r['work_shift_id'],'name'=>(string)$r['employee_name'],'shift'=>(string)($r['shift_name']??'Unknown shift'),
       'started_at'=>(string)$r['started_at'],'business_date'=>(string)$r['business_date'],'shift_end_at'=>$r['shift_end_at'],'guns'=>implode(', ',$labels),
       'avatar'=>(static function(array $staff,int $id): ?string {foreach($staff as $employee)if($employee['id']===$id)return $employee['avatar'];return null;})($staff,(int)$r['employee_id'])];
    }
    return ['employees'=>$staff,'shifts'=>$shiftList,'guns'=>$guns,'tanks'=>$tanks,'active_duties'=>$duties,'today'=>cod_day(),'duty_date'=>$date];
}
function cod_revision(array $snapshot): string {
    // References from encryptReference() use a fresh random IV on every request.
    // Never hash those tokens: identical database state must yield the same revision.
    $guns=array_map(static fn(array $g): array => [
        $g['id'],$g['name'],$g['fuel_type_id'],$g['tank_id'],
        $g['active_assignment']['assignment_id']??null,
        $g['active_assignment']['employee_shift_id']??null,
        $g['suggested_reading'],$g['initial_reading'],$g['initial_date'],$g['history']
    ],$snapshot['guns']);
    $employees=array_map(static fn(array $e): array => [
        $e['id'],$e['name'],$e['code'],$e['on_duty'],$e['attendance_status'],$e['day_fraction'],$e['history']
    ],$snapshot['employees']);
    $shifts=array_map(static fn(array $s): array => [
        $s['id'],$s['name'],$s['start_time'],$s['end_time']
    ],$snapshot['shifts']);
    return hash('sha256',json_encode([$snapshot['duty_date'],$guns,$employees,$shifts],JSON_THROW_ON_ERROR));
}
/** Read-only closing snapshot from real active assignments, never guessed from UI IDs. */
function cod_close_preview(PDO $db,int $branch,int $sessionId): array {
    $s=$db->prepare('SELECT es.id,e.name AS employee_name,ws.shift_name FROM employee_shifts es
        JOIN operational_days od ON od.id=es.operational_day_id
        JOIN employees e ON e.id=es.employee_id
        JOIN work_shifts ws ON ws.id=es.work_shift_id
        WHERE es.id=? AND od.branch_id=? AND es.status=1 AND es.ended_at IS NULL LIMIT 1');
    $s->execute([$sessionId,$branch]);
    $duty=$s->fetch(PDO::FETCH_ASSOC);
    if(!$duty)cod_fail('Duty was already closed or is not in your branch. Refresh the page.',409);
    $s=$db->prepare('SELECT ga.id AS assignment_id,ga.gun_id,ga.opening_meter_value,
           g.gun_code,ft.name AS fuel_name
        FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=?
        JOIN fuel_types ft ON ft.id=g.fuel_type_id
        WHERE ga.employee_shift_id=? AND ga.status=1 AND ga.ended_at IS NULL
        ORDER BY g.gun_code,ga.id');
    $s->execute([$branch,$sessionId]);
    $rows=$s->fetchAll(PDO::FETCH_ASSOC);
    if(!$rows)cod_fail('No active guns are assigned to this duty. Refresh the page.',409);
    $last=$db->prepare('SELECT meter_value FROM gun_readings
        WHERE assignment_id=? AND reading_type=4 ORDER BY read_at DESC,id DESC LIMIT 1');
    $guns=[];
    foreach($rows as $g){
        $last->execute([(int)$g['assignment_id']]);
        $v=$last->fetchColumn();
        $guns[]=['ref'=>encryptReference('fuel-gun',(int)$g['gun_id']),
            'name'=>(string)$g['gun_code'],'fuel_name'=>(string)$g['fuel_name'],
            'opening'=>(string)$g['opening_meter_value'],
            'last_rate_reading'=>$v===false?null:(string)$v];
    }
    return ['cashier'=>(string)$duty['employee_name'],'shift'=>(string)$duty['shift_name'],'guns'=>$guns];
}
function cod_history(PDO $db,int $branch,string $date): array {
    $s=$db->prepare('SELECT es.id,es.employee_id,e.name AS employee_name,ws.shift_name,od.business_date,es.started_at,es.ended_at,es.status
      FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id
      JOIN employees e ON e.id=es.employee_id JOIN work_shifts ws ON ws.id=es.work_shift_id
      WHERE od.branch_id=? AND od.business_date=? ORDER BY es.id DESC LIMIT 100');
    $s->execute([$branch,$date]);$list=[];
    $guns=$db->prepare('SELECT ga.gun_id,g.gun_code,ft.name AS fuel_name,ga.opening_meter_value,ga.closing_meter_value,ga.started_at AS assigned_at,ga.ended_at
      FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id JOIN fuel_types ft ON ft.id=g.fuel_type_id
      WHERE ga.employee_shift_id=? ORDER BY ga.id');
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r){$guns->execute([(int)$r['id']]);$rows=$guns->fetchAll(PDO::FETCH_ASSOC);
      $list[]=['ref'=>encryptReference('employee-shift',(int)$r['id']),'employee'=>(string)$r['employee_name'],'shift'=>(string)$r['shift_name'],
        'date'=>(string)$r['business_date'],'started_at'=>(string)$r['started_at'],'ended_at'=>$r['ended_at'],
        'status'=>(int)$r['status'],'guns'=>array_map(static fn($g)=>['name'=>(string)$g['gun_code'],'fuel'=>(string)$g['fuel_name'],
        'opening'=>$g['opening_meter_value'],'closing'=>$g['closing_meter_value'],'assigned_at'=>$g['assigned_at'],'ended_at'=>$g['ended_at']],$rows)];
    }
    return $list;
}
function cod_check_revision(array $data,array $snapshot): void {
    if(!is_string($data['revision']??null)||!hash_equals(cod_revision($snapshot),$data['revision']))cod_fail('Duty, attendance or gun readings changed. Refresh the page and try again.',409);
}
function cod_audit(array $access,int $branch,int $company,int $action,array $new): void {
    audit_log((int)$access['user']['id'],$action,['company_id'=>$company,'branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],'new_data'=>$new]);
}

$method=request_method();
if($method==='GET'){
    header('Cache-Control: private, no-store, max-age=0');
    $op=(string)($_GET['operation']??'list');
    $perm=match($op){'history'=>ACTION_VIEW_HISTORY,'close_preview'=>ACTION_FINALIZE,default=>ACTION_VIEW};
    $access=require_permission('cashiers-on-duty.php',$perm);
    try{$db=db();[$branch,$company]=cod_scope($db,$access['user']);
      if($op==='history') { $date=cod_date((string)($_GET['date']??cod_day()));json_success('Duty history loaded.',['records'=>cod_history($db,$branch,$date)]); }
      if($op==='close_preview') {
          $id=decryptReference((string)($_GET['shift_ref']??''),'employee-shift');
          $preview=cod_close_preview($db,$branch,$id);
          $preview['revision']=cod_revision(cod_data($db,$branch,$company));
          json_success('Closing readings loaded.',$preview);
      }
      if($op!=='list')cod_fail('Unknown operation.');
      $date=cod_date($_GET['duty_date']??cod_day());
      $snapshot=cod_data($db,$branch,$company,false,$date);$snapshot['revision']=cod_revision($snapshot);
      $snapshot['allowed_actions']=array_map('intval',$access['actions']);
      // Other duty pages are separate menus: show their links only when the user may open them.
      $snapshot['closing_allowed']=in_array(ACTION_VIEW,user_menu_actions($access['user'],DUTY_MENU_HEADER),true);
      $snapshot['history_allowed']=in_array(ACTION_VIEW,user_menu_actions($access['user'],DUTY_MENU_HISTORY),true);
      json_success('Cashier duty loaded.',$snapshot);
    }catch(Throwable $e){cod_error($e);}
}
if($method!=='POST')json_error('Method not allowed.',405);
$data=request_data();$op=(string)($data['operation']??'');
$permission=match($op){'give_duty'=>ACTION_ASSIGN,'close_duty'=>ACTION_FINALIZE,'save_openings'=>ACTION_UPDATE,default=>0};
if(!$permission)json_error('Unknown duty action.',422);
$access=require_permission('cashiers-on-duty.php',$permission);$db=db();
try {
    $db->beginTransaction();[$branch,$company]=cod_scope($db,$access['user'],true);
    $date=cod_date($data['duty_date']??cod_day());
    $snapshot=cod_data($db,$branch,$company,true,$date);cod_check_revision($data,$snapshot);
    $availableGuns=[];foreach($snapshot['guns'] as $g)$availableGuns[$g['id']]=$g;
    if($op==='give_duty') {
        $employeeId=decryptReference((string)($data['employee_ref']??''),'employee');
        $staff=array_column($snapshot['employees'],null,'id');if(!isset($staff[$employeeId]))cod_fail('Select an active cashier in your branch.',409);
        // Do not trust browser selection/status. Enforce today's saved attendance
        // inside the transaction before any employee shift or gun is created.
        cod_require_present($db,$employeeId,$branch,$date);

        $dayCheck=$db->prepare("SELECT business_date FROM operational_days WHERE branch_id=? AND business_date=? AND status<>1 LIMIT 1 FOR UPDATE");
        $dayCheck->execute([$branch,$date]);
        if($dayCheck->fetchColumn())cod_fail("The selected business day is locked. Reopen it before assigning.",409);
        $shiftId=filter_var($data['shift_id']??null,FILTER_VALIDATE_INT);
        if(!$shiftId||!in_array($shiftId,array_column($snapshot['shifts'],'id'),true))cod_fail('Select a configured work shift.');
        $shift=array_column($snapshot['shifts'],null,'id')[$shiftId];
        // The selected Working Date and configured shift are authoritative.
        // Manual historical time changes belong to the authorized correction workflow.
        $start=$date.' '.(strlen($shift['start_time'])===5?$shift['start_time'].':00':$shift['start_time']);
        $defaultEnd=duty_period_default($date,$shift['start_time'],$shift['end_time']);
        $end=duty_period_end($date,$start,substr($defaultEnd,0,10),substr($defaultEnd,11,8));
        $lockDays=$db->prepare('SELECT business_date FROM operational_days WHERE branch_id=? AND business_date BETWEEN ? AND ? AND status<>1 LIMIT 1 FOR UPDATE');
        $lockDays->execute([$branch,$date,substr($end,0,10)]);if($locked=$lockDays->fetchColumn())cod_fail('Business day '.$locked.' is locked. Reopen it before assigning.',409);
        // Resolve existing duty before examining gun conflicts. Never reopen a completed duty here.
        $employeeShiftId=cod_existing_duty($staff[$employeeId],$date,$shiftId,$start,$end);
        $rows=$data['guns']??null;if(!is_array($rows)||count($rows)<1||count($rows)>200)cod_fail('Select at least one gun.');
        $selected=[];$retained=[];$seen=[];
        foreach($rows as $item){if(!is_array($item))cod_fail('Invalid gun selection.');
            $id=decryptReference((string)($item['ref']??''),'fuel-gun');
            if(!isset($availableGuns[$id])||isset($seen[$id]))cod_fail('A gun is invalid or duplicated in this request.',409);
            $seen[$id]=true;$gun=$availableGuns[$id];
            // An identical active assignment is an idempotent request, not another sale or duty.
            $own=cod_existing_gun($gun,$employeeShiftId,$start,$end);
            if($own!==null){$retained[]=$id;continue;}
            if(!$gun['tank_id'])cod_fail($gun['name'].' has no tank mapping. Configure Tank to Guns Mapping first.',409);
            if(!duty_day_rate($db,$branch,$gun['fuel_type_id'],$date))cod_fail('Fuel rate is not configured for '.$gun['fuel_name'].' on or before '.$date.'. Configure Fuel Rate before assigning '.$gun['name'].'.',409);
            // Tank mapping is master configuration: use the current active mapping,
            // irrespective of its creation date or the selected business date.
            $map=$db->prepare('SELECT m.id,t.id AS valid_tank_id FROM fuel_gun_tank_mapping m JOIN fuel_guns g ON g.id=m.gun_id AND g.branch_id=? AND g.status=1 LEFT JOIN fuel_tanks t ON t.id=m.tank_id AND t.branch_id=g.branch_id AND t.fuel_type_id=g.fuel_type_id AND t.status=1 WHERE m.gun_id=? AND m.ended_at IS NULL');
            $map->execute([$branch,$id]);$currentMaps=$map->fetchAll(PDO::FETCH_ASSOC);
            if(count($currentMaps)!==1 || $currentMaps[0]['valid_tank_id']===null)cod_fail($gun['name'].' must have exactly one active tank mapping with matching fuel type in this branch. Configure Tank to Guns Mapping first.',409);
            // Order this gun's duties by working date and shift (started_at holds date + shift start).
            $previous=null;$next=null;
            foreach($gun['history'] as $h){
                $hOpen=(int)($h['assignment_status']??$h['status']??0)===1&&($h['ended_at']??null)===null;
                if($hOpen&&$h['started_at']===$start)cod_fail($gun['name'].' - '.$gun['fuel_name'].': still on open duty #'.$h['employee_shift_id'].' ('.$h['cashier'].') for working date '.$date.' and this shift.',409);
                // A closed duty in the same working date and shift is the previous duty: opening must equal its closing.
                if(!$hOpen&&$h['started_at']<=$start && ($previous===null||$h['started_at']>$previous['started_at']||($h['started_at']===$previous['started_at']&&(int)$h['employee_shift_id']>(int)$previous['employee_shift_id'])))$previous=$h;
                if($h['started_at']>$start && ($next===null||$h['started_at']<$next['started_at']))$next=$h;
            }
            $baseline=$previous['closing_meter_value']??$previous['opening_meter_value']??(($gun['initial_date']===null||$gun['initial_date']<=$date)?$gun['initial_reading']:null);
            try{$reading=cod_reading($item['opening']??null);}catch(RuntimeException $e){cod_fail($gun['name'].': '.$e->getMessage(),422);}
            if($previous && $previous['closing_meter_value']!==null){
                if(duty_meter_compare($reading,(string)$previous['closing_meter_value'])!==0)cod_fail($gun['name'].': opening '.$reading.' must equal the last closing reading '.$previous['closing_meter_value'].' (duty #'.$previous['employee_shift_id'].', working date '.$previous['business_date'].').',409);
            }elseif($baseline!==null && duty_meter_compare($reading,(string)$baseline)<0)cod_fail($gun['name'].' opening '.$reading.' is below previous meter '.$baseline.'.',422);
            if($next && $next['opening_meter_value']!==null && duty_meter_compare($reading,(string)$next['opening_meter_value'])>0)cod_fail($gun['name'].': opening '.$reading.' exceeds next duty #'.$next['employee_shift_id'].' opening '.$next['opening_meter_value'].' ('.$next['started_at'].').',409);
            $selected[$id]=$reading;
        }
        if($employeeShiftId!==null && $selected){
          $s=$db->prepare('SELECT status FROM cashier_shift_closings WHERE shift_id=? FOR UPDATE');$s->execute([$employeeShiftId]);$closingStatus=$s->fetchColumn();
          if($closingStatus!==false && (int)$closingStatus!==1)cod_fail('Duty #'.$employeeShiftId.' is finalized. Review Duty History before changing its guns.',409);
          $s=$db->prepare('SELECT id FROM gun_assignments WHERE employee_shift_id=? AND (status<>1 OR ended_at IS NOT NULL) LIMIT 1 FOR UPDATE');$s->execute([$employeeShiftId]);
          if($s->fetchColumn())cod_fail('Duty #'.$employeeShiftId.' has handed-over guns. Complete or correct the duty before adding more guns.',409);
        }
        if($employeeShiftId!==null && !$selected){
          $db->commit();json_success('Duty #'.$employeeShiftId.' already exists. Existing guns retained.',['employee_shift_id'=>$employeeShiftId,'shift_ref'=>encryptReference('employee-shift',$employeeShiftId),'added_count'=>0,'retained_count'=>count($retained)]);
        }
        if($employeeShiftId===null){
          $s=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? LIMIT 1 FOR UPDATE');$s->execute([$branch,$date]);$day=$s->fetch(PDO::FETCH_ASSOC);
          if($day && (int)$day['status']!==1)cod_fail('The business day is not open for new duty assignments.',409);
          if(!$day){$s=$db->prepare('INSERT INTO operational_days(branch_id,business_date,status) VALUES(?,?,1)');$s->execute([$branch,$date]);$dayId=(int)$db->lastInsertId();}
          else $dayId=(int)$day['id'];
          $s=$db->prepare('INSERT INTO employee_shifts(operational_day_id,employee_id,work_shift_id,started_at,ended_at,status) VALUES(?,?,?,?,NULL,1)');
          $s->execute([$dayId,$employeeId,$shiftId,$start]);$employeeShiftId=(int)$db->lastInsertId();
        }
        $insert=$db->prepare('INSERT INTO gun_assignments(employee_shift_id,gun_id,started_at,ended_at,status,opening_meter_value,closing_meter_value)
          VALUES(?,?,?,NULL,1,?,NULL)');
        foreach($selected as $id=>$reading)$insert->execute([$employeeShiftId,$id,$start,$reading]);
        cod_audit($access,$branch,$company,ACTION_ASSIGN,['operation'=>'give_duty','employee_id'=>$employeeId,'employee_shift_id'=>$employeeShiftId,
          'gun_openings'=>$selected,'retained_guns'=>$retained,'duty_date'=>$date,'actual_started_at'=>$start,'shift_end_at'=>$end,'entered_at'=>duty_now()]);
        $db->commit();json_success(count($selected).' gun(s) assigned to '.$staff[$employeeId]['name'].' (Duty #'.$employeeShiftId.').',['employee_shift_id'=>$employeeShiftId,'shift_ref'=>encryptReference('employee-shift',$employeeShiftId),'added_count'=>count($selected),'retained_count'=>count($retained)]);
    }
    if($op==='close_duty') cod_fail('Open Cashier Shift Closing from the active cashier list to reconcile and End Duty.',409);
    if($op==='save_openings') {
        $date=cod_date($data['date']??null);
        $clear=$data['clear_all']??false;if(!is_bool($clear))cod_fail('Invalid clear request.');
        if($clear && ($data['confirmation']??'')!=='DELETE OPENING READINGS')cod_fail('Type DELETE OPENING READINGS to confirm.',422);
        $rows=$data['guns']??null;if(!is_array($rows)||count($rows)!==count($snapshot['guns']))cod_fail('The gun list has changed. Refresh first.',409);
        $changes=[];$maps=[];
        $allowedTanks=array_column($snapshot['tanks'],null,'id');
        foreach($rows as $row){if(!is_array($row))cod_fail('Invalid opening readings row.');
          $id=decryptReference((string)($row['ref']??''),'fuel-gun');
          if(!isset($availableGuns[$id])||isset($maps[$id]))cod_fail('Invalid or duplicated gun.',409);
          $gun=$availableGuns[$id];
          $tankValue=$row['tank_id']??null;
          $tankId=$tankValue===''||$tankValue===null?null:filter_var($tankValue,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
          if($tankId===false||($tankId!==null&&!isset($allowedTanks[$tankId])))cod_fail('Select a valid tank.');
          if($tankId!==null && (int)$gun['fuel_type_id']!==(int)$allowedTanks[$tankId]['fuel_type_id'])cod_fail('Gun and tank fuel types must match.');
          $maps[$id]=$tankId;
          $value=$row['reading']??'';
          $blank=trim((string)$value)==='';
          $new=$clear?null:($blank?$gun['initial_reading']:cod_reading($value));
          $newDate=$clear?null:($blank?$gun['initial_date']:$date);
          if($new!==$gun['initial_reading']||$newDate!==$gun['initial_date'])$changes[$id]=[$new,$newDate];
        }
        if($changes){
          $ids=array_keys($changes);$place=implode(',',array_fill(0,count($ids),'?'));
          $s=$db->prepare('SELECT 1 FROM gun_assignments WHERE gun_id IN ('.$place.') LIMIT 1');$s->execute($ids);
          if($s->fetchColumn())cod_fail('A selected gun already has duty history. Its initial baseline cannot be changed.',409);
          $s=$db->prepare('SELECT 1 FROM gun_readings gr JOIN gun_assignments ga ON ga.id=gr.assignment_id WHERE ga.gun_id IN ('.$place.') LIMIT 1');$s->execute($ids);
          if($s->fetchColumn())cod_fail('A selected gun has actual readings. Do not change its initial baseline.',409);
        }
        $save=$db->prepare('UPDATE fuel_guns SET opening_meter_value=?,opening_meter_date=? WHERE branch_id=? AND id=? AND status=1');
        foreach($changes as $id=>$entry)$save->execute([$entry[0],$entry[1],$branch,$id]);
        // Current tank mapping is time-effective and is never changed while a gun is on duty.
        $tq=$db->prepare('SELECT id,tank_id,started_at FROM fuel_gun_tank_mapping WHERE gun_id=? AND ended_at IS NULL FOR UPDATE');
        $close=$db->prepare('UPDATE fuel_gun_tank_mapping SET ended_at=NOW() WHERE id=? AND ended_at IS NULL');
        $add=$db->prepare('INSERT INTO fuel_gun_tank_mapping(gun_id,tank_id,started_at,ended_at) VALUES(?,?,NOW(),NULL)');
        $updatedMaps=[];
        foreach($snapshot['guns'] as $gun){$id=$gun['id'];$old=$gun['tank_id'];$after=$maps[$id];if($old===$after)continue;
          if($gun['active_assignment']!==null)cod_fail('Close duty for '.$gun['name'].' before changing its tank.',409);
          $tq->execute([$id]);$existing=$tq->fetchAll(PDO::FETCH_ASSOC);
          if(count($existing)>1)cod_fail('Duplicate current tank mapping for '.$gun['name'].'.',409);
          if($existing){$e=$existing[0];$stamp=(string)$db->query('SELECT NOW()')->fetchColumn();
            if((string)$e['started_at'] >= $stamp)cod_fail('Mapping is too recent to change in the same second. Try again.',409);
            $close->execute([(int)$e['id']]);
          }
          if($after!==null)$add->execute([$id,$after]);
          $updatedMaps[$id]=['before'=>$old,'after'=>$after];
        }
        cod_audit($access,$branch,$company,ACTION_UPDATE,['operation'=>'save_openings','changed_baselines'=>array_keys($changes),'changed_tanks'=>$updatedMaps,'clear_all'=>$clear]);
        $db->commit();json_success('Opening readings and tank selections saved.',['readings'=>count($changes),'mappings'=>count($updatedMaps)]);
    }
} catch(Throwable $e){if($db->inTransaction())$db->rollBack();cod_error($e);}
