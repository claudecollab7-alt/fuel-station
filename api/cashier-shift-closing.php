<?php
/** Fuel Station ERP – branch-scoped cashier duty reconciliation. */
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
header('Cache-Control: no-store, private');

/** Local cashier duty date and fuel rate rules. */
function duty_now(): string { return (new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s'); }
function duty_stamp(string $date,mixed $time,bool $closing=false): string {
    $now=duty_now();
    if ($time===null || $time==='') $stamp=$date===substr($now,0,10)?$now:$date.($closing?' 23:59:59':' 00:00:00');
    else {
        if (!is_string($time)||!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D',$time)) throw new RuntimeException('Enter a valid actual duty time.',422);
        $stamp=$date.' '.$time.(strlen($time)===5?':00':'');
    }
    // Working date + shift decide the duty, not the clock: only block dates beyond tomorrow (night shift end).
    if (substr($stamp,0,10)>(new DateTimeImmutable(substr($now,0,10)))->modify('+1 day')->format('Y-m-d')) throw new RuntimeException('Duty date cannot be in the future.',422);
    return $stamp;
}
function duty_start_rate(PDO $db,int $branch,int $fuel,string $start,array $events): ?array {
    $date=substr($start,0,10);
    $q=$db->prepare('SELECT id,rate,effective_at FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at<=? ORDER BY effective_at DESC,id DESC LIMIT 1');
    $q->execute([$branch,$fuel,$start]);$prior=$q->fetch(PDO::FETCH_ASSOC);
    if ($prior && substr($prior['effective_at'],0,10)===$date) return $prior;
    // Daily rate entered later on the selected date may be used as the initial rate.
    // If a real rate-change meter event exists, retain the actual earlier rate.
    $q=$db->prepare('SELECT id,rate,effective_at FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at>=? AND effective_at<DATE_ADD(?, INTERVAL 1 DAY) ORDER BY effective_at,id LIMIT 1');
    $q->execute([$branch,$fuel,$date,$date]);$first=$q->fetch(PDO::FETCH_ASSOC);
    if ($first && $prior && in_array((int)$first['id'],array_map(static fn($e)=>(int)($e['fuel_price_id']??0),$events),true)) return $prior;
    return $first?:($prior?:null);
}

function csc_bad(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function csc_num(mixed $v,string $label,int $decimal=2,bool $zero=true): string {
    if(!is_string($v)&&!is_int($v)&&!is_float($v))csc_bad('Invalid '.$label.'.');
    $str=trim((string)$v);
    if(!preg_match('/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,'.$decimal.'})?$/D',$str))csc_bad('Enter a valid '.$label.'.');
    if(!$zero && (float)$str<=0)csc_bad($label.' must be greater than zero.');
    return number_format((float)$str,$decimal,'.','');
}
function csc_scope(PDO $db,array $user): array {
    if((int)($user['role_type']??0)===2)csc_bad('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    $q=$db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1');
    $q->execute([$branch]);$company=$q->fetchColumn();if(!$company)csc_bad('Branch not available.',403);
    return [$branch,(int)$company];
}
function csc_shift(PDO $db,int $id,int $branch,bool $lock=false): array {
    $q=$db->prepare('SELECT es.id,es.employee_id,es.work_shift_id,es.started_at,es.ended_at,'.duty_shift_end_sql('es').' AS shift_end_at,es.status,es.operational_day_id,od.business_date,od.status AS day_status,e.name AS cashier,e.mobile,e.employee_code,e.media_files,ws.shift_name
       FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id AND od.branch_id=?
       JOIN employees e ON e.id=es.employee_id AND e.branch_id=? JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=?
       WHERE es.id=? LIMIT 1'.($lock?' FOR UPDATE':''));
    $q->execute([$branch,$branch,$branch,$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row)csc_bad('Cashier duty not found in this branch.',404);
    return $row;
}
function csc_avatar(mixed $json): ?string {
    $files=json_decode((string)($json??'[]'),true);
    if(!is_array($files))return null;
    foreach($files as $f){$path=is_array($f)?(string)($f['path']??''):'';
      if(preg_match('~^uploads/employees/[a-f0-9]{32}\.(?:jpg|jpeg|png|webp|gif)$~iD',$path))return $path;}
    return null;
}
function csc_shift_id(array $data): int {return decryptReference((string)($data['shift_ref']??''),'employee-shift');}
function csc_active(array $s): void {
    if((int)$s['status']!==1||$s['ended_at']!==null)csc_bad('Duty has already ended; changes are locked.',409);
    if((int)$s['day_status']!==1)csc_bad('Business day is not open.',409);
}
/**
 * Identity/date changes are allowed only before posted activity; shift-label correction
 * remains available for an active duty. A draft containing only input data is reset
 * after identity/date correction, so it cannot retain readings from another time.
 */
function csc_require_unposted_duty(PDO $db,int $id): void {
    // Entries no longer block a cashier/date change: they are moved with the duty (csc_move_duty_entries).
    $q=$db->prepare('SELECT COUNT(*) FROM gun_assignments WHERE employee_shift_id=? AND (status<>1 OR ended_at IS NOT NULL OR closing_meter_value IS NOT NULL)');
    $q->execute([$id]);
    if((int)$q->fetchColumn()>0)csc_bad('Cannot transfer duty after a gun has been handed over.',409);
}
function csc_require_present(PDO $db,int $employee,int $branch,string $date): void {
    $q=$db->prepare('SELECT a.id FROM employee_attendance a JOIN employees e ON e.id=a.employee_id AND e.branch_id=a.branch_id AND e.status=1 WHERE a.employee_id=? AND a.branch_id=? AND a.record_kind=2 AND a.attendance_date=? AND a.attendance_status=1 LIMIT 1 FOR UPDATE');
    $q->execute([$employee,$branch,$date]);
    if(!$q->fetchColumn())csc_bad('Mark the selected employee Present in Attendance Management for '.$date.' before assigning the duty.',409);
}
function csc_duty_date(mixed $value,?string $allowUpTo=null): string {
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))csc_bad('Choose a valid duty date.');
    $v=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($allowUpTo!==null&&$allowUpTo>$today)$today=$allowUpTo;
    if(!$v||$v->format('Y-m-d')!==$value||$value>$today||$value<'2000-01-01')csc_bad('Duty date must be today or a valid past date.');
    return $value;
}
/** The selected business date must not precede the actual duty. */
function csc_require_working_date(array $shift,string $date): void {
    $start=max((string)$shift['business_date'],substr((string)$shift['started_at'],0,10));
    if($date<$start)csc_bad('This duty starts on '.$start.' and does not exist on the selected Working Date '.$date.'. Choose an applicable Working Date or open Duty History.',409);
    if((int)$shift['status']===2 && !empty($shift['ended_at']) && $date!==$shift['business_date'] && $date<substr((string)$shift['ended_at'],0,10))csc_bad('This duty was finalized on '.substr((string)$shift['ended_at'],0,10).'. Its full closing totals are not sales for '.$date.'. Select the closing date or use Duty History.',409);
}
/** Restricted retiming: preserve actual cash receipts, refuse all other posted dependencies. */
function csc_retime_allowed(PDO $db,int $id): void {
    // Meter events, credit slips, sales, lube sales, collections, expenses and cash entries follow the duty
    // (see csc_move_duty_entries), so they no longer block a date/shift correction.
    $q=$db->prepare('SELECT COUNT(*) FROM gun_assignments WHERE employee_shift_id=? AND (status<>1 OR ended_at IS NOT NULL OR closing_meter_value IS NOT NULL)');$q->execute([$id]);
    if((int)$q->fetchColumn()>0)csc_bad('Duty #'.$id.' has handed-over guns. Reopen it before correcting.',409);
    // Saved tender details and cash adjustments stay with the duty; adjustment dates are shifted in csc_retime_duty.
}
/** Move every entry of a duty to a corrected working day and/or cashier. $deltaDays shifts timestamps by whole days. */
function csc_move_duty_entries(PDO $db,int $id,int $dayId,int $deltaDays,?int $newEmployee=null): array {
    $n=[];
    $run=function(string $label,string $sql,array $args) use($db,&$n){$q=$db->prepare($sql);$q->execute($args);$n[$label]=$q->rowCount();};
    $has=function(string $table) use($db):bool{$t=$db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');$t->execute([$table]);return (int)$t->fetchColumn()>0;};
    if($deltaDays!==0){
        $run('gun_readings','UPDATE gun_readings gr JOIN gun_assignments ga ON ga.id=gr.assignment_id SET gr.read_at=DATE_ADD(gr.read_at,INTERVAL ? DAY) WHERE ga.employee_shift_id=?',[$deltaDays,$id]);
        $run('credit_slips','UPDATE indent_issues ii JOIN gun_assignments ga ON ga.id=ii.assignment_id SET ii.operational_day_id=?,ii.issued_at=DATE_ADD(ii.issued_at,INTERVAL ? DAY) WHERE ga.employee_shift_id=?',[$dayId,$deltaDays,$id]);
        if($has('credit_cash_given'))$run('credit_cash_given','UPDATE credit_cash_given SET operational_day_id=?,given_at=DATE_ADD(given_at,INTERVAL ? DAY) WHERE employee_shift_id=?',[$dayId,$deltaDays,$id]);
        $run('billing_sales','UPDATE sales SET operational_day_id=?,issued_at=DATE_ADD(issued_at,INTERVAL ? DAY) WHERE employee_shift_id=?',[$dayId,$deltaDays,$id]);
        $run('lube_sales','UPDATE lube_sales SET sale_date=DATE_ADD(sale_date,INTERVAL ? DAY) WHERE employee_shift_id=?',[$deltaDays,$id]);
        $run('lube_movements','UPDATE lube_movements SET operational_day_id=?,occurred_at=DATE_ADD(occurred_at,INTERVAL ? DAY) WHERE employee_shift_id=?',[$dayId,$deltaDays,$id]);
        $run('collections','UPDATE collections SET operational_day_id=?,received_at=DATE_ADD(received_at,INTERVAL ? DAY) WHERE employee_shift_id=?',[$dayId,$deltaDays,$id]);
        $run('expenses','UPDATE expenses SET operational_day_id=?,expense_date=DATE_ADD(expense_date,INTERVAL ? DAY) WHERE employee_shift_id=?',[$dayId,$deltaDays,$id]);
        // Handover receipts are re-dated only after explicit review in the retime flow.
        $run('cash_entries','UPDATE employee_cash_entries SET recorded_at=DATE_ADD(recorded_at,INTERVAL ? DAY) WHERE employee_shift_id=? AND entry_type<>2',[$deltaDays,$id]);
    }
    if($newEmployee!==null){
        $run('collections_cashier','UPDATE collections SET received_by=? WHERE employee_shift_id=?',[$newEmployee,$id]);
        $run('expenses_cashier','UPDATE expenses SET employee_id=? WHERE employee_shift_id=?',[$newEmployee,$id]);
    }
    return array_filter($n);
}
function csc_retime_duty(PDO $db,array $input,array $shift,int $branch,array $access,int $company): array {
    $id=(int)$shift['id'];$currentClosing=csc_closing_row($db,$id,true);if($currentClosing&&(int)$currentClosing['status']!==1)csc_bad('Duty #'.$id.' is still finalized. Reopen it before correcting dates.',409);csc_retime_allowed($db,$id);
    $newEmp=(int)($input['employee_id']??0);$changeEmp=$newEmp!==(int)$shift['employee_id'];
    $q=$db->prepare('SELECT id FROM employees WHERE id=? AND branch_id=? AND status=1 LIMIT 1 FOR UPDATE');$q->execute([$newEmp,$branch]);if(!$q->fetchColumn())csc_bad('Selected employee is not active in your branch.',409);
    $reason=trim((string)($input['reason']??''));if(mb_strlen($reason)<5||mb_strlen($reason)>255)csc_bad('Enter a correction reason (5–255 characters).');
    $date=csc_duty_date($input['business_date']??null);$work=(int)($input['work_shift_id']??0);
    $q=$db->prepare('SELECT shift_name,start_time,end_time FROM work_shifts WHERE branch_id=? AND id=? AND status=1 FOR UPDATE');$q->execute([$branch,$work]);$workRow=$q->fetch(PDO::FETCH_ASSOC);if(!$workRow)csc_bad('Select an active shift in your branch.');
    $start=duty_stamp($date,$workRow['start_time']);$end=duty_period_default($date,$workRow['start_time'],$workRow['end_time']);$end=duty_period_end($date,$start,substr($end,0,10),substr($end,11,8));
    csc_require_present($db,$newEmp,$branch,$date);
    // Check the complete old and new ranges for locked accounting days.
    $oldEnd=substr((string)($shift['shift_end_at']??$shift['started_at']),0,10);
    if($date!==$shift['business_date']){ $q=$db->prepare('SELECT od.business_date FROM operational_days od LEFT JOIN day_closings dc ON dc.operational_day_id=od.id AND dc.status=1 WHERE od.branch_id=? AND od.business_date>=? AND (od.status<>1 OR dc.id IS NOT NULL) ORDER BY od.business_date LIMIT 1 FOR UPDATE');$q->execute([$branch,min($date,$shift['business_date'])]);if($locked=$q->fetchColumn())csc_bad('Duty retiming affects historical stock and accounts before locked business day '.$locked.'. Reconcile and reopen affected days first.',409); }
    csc_correct_guard($db,$branch,$shift,$oldEnd);$newShift=$shift;$newShift['business_date']=$date;csc_correct_guard($db,$branch,$newShift,substr($end,0,10));
    // Historical timestamps may be submission timestamps. Never redate a receipt without explicit review.
    $saved=csc_saved($db,$id);$metadata=[];
    foreach($saved['adjustments'] as $index=>$event){if(($event['adjustment_kind']??'')==='cash_handover'){$key=(int)($event['entry_id']??0);if(!$key||isset($metadata[$key]))csc_bad('Duplicate or invalid cash handover metadata. Review duty #'.$id.'.',409);$metadata[$key]=$index;}}
    $q=$db->prepare('SELECT * FROM employee_cash_entries WHERE employee_shift_id=? AND entry_type=2 ORDER BY id FOR UPDATE');$q->execute([$id]);
    $receiptCorrections=[];$reviewed=$input['confirmed_handover_dates']??[];
    if(!is_array($reviewed))csc_bad('Invalid cash handover confirmation.',422);
    $reviewMap=[];foreach($reviewed as $r){if(!is_array($r)||empty($r['id'])||isset($reviewMap[(int)$r['id']]))csc_bad('Invalid cash handover confirmation.',422);$reviewMap[(int)$r['id']]=$r;}
    $receiptIds=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
        $rid=(int)$r['id'];$receiptIds[$rid]=true;$idx=$metadata[$rid]??null;$old=$idx===null?null:$saved['adjustments'][$idx];
        $oldDate=csc_duty_date($old['transaction_date']??substr($r['recorded_at'],0,10));
        if($oldDate>=$date&&$oldDate<=substr($end,0,10))continue;
        $confirm=$reviewMap[$rid]??null;
        if(($input['confirm_handover_redate']??false)!==true||!$confirm||($confirm['recorded_at']??null)!==$r['recorded_at']||($confirm['transaction_date']??null)!==$oldDate||csc_num($confirm['amount']??null,'reviewed handover amount')!==csc_num($r['amount'],'saved handover amount'))csc_bad('Cash handover #'.$rid.' (₹'.$r['amount'].', saved '.$r['recorded_at'].', working date '.$oldDate.') falls outside '.$start.' to '.$end.'. Review and confirm this receipt belongs to the corrected duty. No records changed.',409);
        csc_correct_day($db,$branch,$oldDate);csc_correct_day($db,$branch,substr($r['recorded_at'],0,10));csc_correct_day($db,$branch,$date);
        $receiptCorrections[]=['id'=>$rid,'before'=>$r,'old_metadata'=>$old,'index'=>$idx,'new_recorded_at'=>$start,'new_transaction_date'=>$date];unset($reviewMap[$rid]);
    }
    foreach($metadata as $rid=>$idx)if(!isset($receiptIds[$rid]))csc_bad('Cash handover #'.$rid.' is missing. Review duty adjustments before correcting.',409);
    if($reviewMap)csc_bad('Cash handover confirmation is stale. Reload and review again.',409);
    $q=$db->prepare('SELECT es.id,es.started_at FROM employee_shifts es WHERE employee_id=? AND id<>? AND status=1 AND ended_at IS NULL LIMIT 1 FOR UPDATE');$q->execute([$newEmp,$id]);if($h=$q->fetch(PDO::FETCH_ASSOC))csc_bad('Cashier still has open duty #'.$h['id'].'. Close it before correcting this duty.',409);
    $q=$db->prepare('SELECT ga.id,ga.gun_id,ga.started_at,ga.opening_meter_value,g.gun_code,g.fuel_type_id FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=? WHERE ga.employee_shift_id=? FOR UPDATE');$q->execute([$branch,$id]);$guns=$q->fetchAll(PDO::FETCH_ASSOC);if(!$guns)csc_bad('No assigned guns found.',409);
    $hquery=$db->prepare('SELECT ga.employee_shift_id,ga.started_at,ga.ended_at,COALESCE(ga.ended_at,'.duty_shift_end_sql('es').') AS period_end,ga.opening_meter_value,ga.closing_meter_value FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id WHERE ga.gun_id=? AND ga.employee_shift_id<>? AND es.status<>3 ORDER BY ga.started_at,ga.id');
    foreach($guns as $g){
        if($g['started_at']!==$shift['started_at'])csc_bad($g['gun_code'].': individual gun timing differs from cashier opening. Manual reconciliation required.',409);
        if(!duty_start_rate($db,$branch,(int)$g['fuel_type_id'],$start,[]))csc_bad($g['gun_code'].': no fuel rate for corrected opening '.$start.'.',409);
        $hquery->execute([$g['gun_id'],$id]);$prev=null;$next=null;foreach($hquery->fetchAll(PDO::FETCH_ASSOC) as $h){if($h['ended_at']===null)csc_bad($g['gun_code'].': still on open duty #'.$h['employee_shift_id'].'. Close it first.',409);if($h['started_at']===$start)csc_bad($g['gun_code'].': already used in duty #'.$h['employee_shift_id'].' for this working date and shift.',409);if($h['started_at']<$start)$prev=$h;if($h['started_at']>$start&&$next===null)$next=$h;}
        $open=(string)$g['opening_meter_value'];$min=$prev['closing_meter_value']??$prev['opening_meter_value']??null;
        if($min!==null&&(duty_meter_compare($open,(string)$min)<0||($prev['closing_meter_value']!==null&&duty_meter_compare($open,(string)$min)!==0)))csc_bad($g['gun_code'].': existing opening '.$open.' must equal the last closing reading '.$min.' (duty #'.$prev['employee_shift_id'].').',409);
        if($next&&$next['opening_meter_value']!==null&&duty_meter_compare($open,(string)$next['opening_meter_value'])>0)csc_bad($g['gun_code'].': existing opening '.$open.' exceeds next duty opening '.$next['opening_meter_value'].'.',409);
    }
    $dayId=csc_adjustment_day_id($db,$branch,$date);
    $q=$db->prepare('UPDATE employee_shifts SET employee_id=?,operational_day_id=?,work_shift_id=?,started_at=? WHERE id=? AND status=1 AND ended_at IS NULL');$q->execute([$newEmp,$dayId,$work,$start,$id]);if($q->rowCount()!==1)csc_bad('Duty was changed by another user. Reload and try again.',409);
    $q=$db->prepare('UPDATE gun_assignments SET started_at=? WHERE employee_shift_id=? AND status=1 AND ended_at IS NULL');$q->execute([$start,$id]);
    $moved=csc_move_duty_entries($db,$id,$dayId,(int)(new DateTimeImmutable((string)$shift['business_date']))->diff(new DateTimeImmutable($date))->format('%r%a'),$changeEmp?$newEmp:null);
    // Operational anchor only; preserve the original submission timestamp in metadata and audit.
    foreach($receiptCorrections as $fix){
        $rid=$fix['id'];$before=$fix['before'];$idx=$fix['index'];
        $db->prepare('UPDATE employee_cash_entries SET recorded_at=? WHERE id=? AND employee_shift_id=? AND entry_type=2')->execute([$start,$rid,$id]);
        $event=$fix['old_metadata']??['adjustment_kind'=>'cash_handover','entry_id'=>$rid,'amount'=>$before['amount'],'created_at'=>$before['recorded_at']];
        $event['legacy_recorded_at']=$event['legacy_recorded_at']??$before['recorded_at'];$event['transaction_date']=$date;$event['updated_by']=(int)$access['user']['id'];$event['updated_at']=duty_now();
        if($idx===null)$saved['adjustments'][]=$event;else $saved['adjustments'][$idx]=$event;
    }
    // Non-handover adjustments (office given, advances, etc.) keep their entries; move their working date with the duty.
    $deltaDays=(int)(new DateTimeImmutable((string)$shift['business_date']))->diff(new DateTimeImmutable($date))->format('%r%a');
    if($deltaDays!==0)foreach($saved['adjustments'] as $i=>$a){if(($a['adjustment_kind']??'')!=='cash_handover'&&!empty($a['transaction_date'])&&preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$a['transaction_date']))$saved['adjustments'][$i]['transaction_date']=(new DateTimeImmutable((string)$a['transaction_date']))->modify(($deltaDays>=0?'+':'').$deltaDays.' days')->format('Y-m-d');}
    // Keep receipt amounts, denominations and draft readings. Recompute totals on finalization.
    $saved['closing_date']=substr($end,0,10);$saved['closing_time']=substr($end,11,8);csc_store_draft($db,$id,$saved,(int)$access['user']['id']);
    // A date/financial correction must never commit without an audit record.
    $audit=$db->prepare('INSERT INTO audit_logs(company_id,branch_id,user_id,menu_id,action_id,record_id,old_data,new_data,ip_address) VALUES(?,?,?,?,?,?,?,?,?)');
    $audit->execute([$company,$branch,(int)$access['user']['id'],(int)$access['menu']['id'],ACTION_UPDATE,$id,json_encode(['shift'=>$shift,'receipts'=>array_map(static fn($r)=>['receipt'=>$r['before'],'metadata'=>$r['old_metadata']],$receiptCorrections)],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),json_encode(['operation'=>'retime_duty','shift_id'=>$id,'after'=>['employee_id'=>$newEmp,'business_date'=>$date,'started_at'=>$start,'shift_end_at'=>$end,'work_shift_id'=>$work],'reason'=>$reason,'entered_at'=>duty_now(),'receipts_preserved'=>true,'entries_moved'=>$moved,'confirmed_receipt_date_corrections'=>array_map(static fn($r)=>['id'=>$r['id'],'new_recorded_at'=>$r['new_recorded_at'],'new_transaction_date'=>$r['new_transaction_date']],$receiptCorrections)],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),request_ip()]);
    return ['unchanged'=>false,'new_working_date'=>$date];
}
function csc_change_duty_details(PDO $db,array $input,array $shift,int $branch,array $access,int $company): array {
    $id=(int)$shift['id'];
    $employee=filter_var($input['employee_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $work=filter_var($input['work_shift_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $date=csc_duty_date($input['business_date']??null);
    $reason=trim((string)($input['reason']??''));
    if(!$employee||!$work)csc_bad('Select an employee and work shift.');
    if(mb_strlen($reason)<5||mb_strlen($reason)>255)csc_bad('Enter a reason (5–255 characters) for the duty correction.');

    $changeEmployee=(int)$employee!==(int)$shift['employee_id'];
    $changeWork=(int)$work!==(int)$shift['work_shift_id'];
    $changeDate=$date!==(string)$shift['business_date'];
    if(!$changeEmployee&&!$changeWork&&!$changeDate)return ['unchanged'=>true];
    // Cashier, date and shift can be corrected together in one save.
    if($changeDate||$changeWork)return csc_retime_duty($db,$input,$shift,$branch,$access,$company);

    $q=$db->prepare('SELECT id,name FROM employees WHERE id=? AND branch_id=? AND status=1 LIMIT 1 FOR UPDATE');
    $q->execute([(int)$employee,$branch]);
    $newEmployee=$q->fetch(PDO::FETCH_ASSOC);
    if(!$newEmployee)csc_bad('Selected employee is not active in your branch.',409);
    $q=$db->prepare('SELECT id,shift_name FROM work_shifts WHERE id=? AND branch_id=? AND status=1 LIMIT 1 FOR UPDATE');
    $q->execute([(int)$work,$branch]);
    $newWork=$q->fetch(PDO::FETCH_ASSOC);
    if(!$newWork)csc_bad('Selected work shift is not active in your branch.',409);

    $oldStart=new DateTimeImmutable((string)$shift['started_at']);
    $delta=(int)(new DateTimeImmutable((string)$shift['business_date']))->diff(new DateTimeImmutable($date))->format('%r%a');
    $targetStart=$oldStart->modify(($delta>=0?'+':'').$delta.' days')->format('Y-m-d H:i:s');
    $targetEnd=$shift['shift_end_at']===null?null:(new DateTimeImmutable($shift['shift_end_at']))->modify(($delta>=0?'+':'').$delta.' days')->format('Y-m-d H:i:s');
    $now=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d H:i:s');
    $dayId=(int)$shift['operational_day_id'];
    $resetDraft=false;

    if($changeEmployee||$changeDate){
        csc_require_unposted_duty($db,$id);
        $draft=csc_closing_row($db,$id,true);
        if($draft){
            if((int)$draft['status']!==1)csc_bad('This duty was already finalized.',409);
            $snapshot=json_decode((string)$draft['closing_json'],true);
            if(!is_array($snapshot))csc_bad('The closing draft is unreadable. Reload and try again.',409);
            // A draft holding adjustments is kept (it links saved cash entries); otherwise it is reset.
            $resetDraft=empty($snapshot['adjustments']);
        }
        if($date>substr($now,0,10))csc_bad('Updated working date would be in the future.',409);
        csc_require_present($db,(int)$employee,$branch,$date);
        // The selected employee must not have another open duty (matched by status, not clock time).
        $q=$db->prepare('SELECT COUNT(*) FROM employee_shifts es WHERE employee_id=? AND id<>? AND status=1 AND ended_at IS NULL');
        $q->execute([(int)$employee,$id]);
        if((int)$q->fetchColumn()>0)csc_bad('Selected employee already has another open duty. Close it first.',409);
    }

    if($changeDate){
        $q=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? LIMIT 1 FOR UPDATE');
        $q->execute([$branch,$date]);$day=$q->fetch(PDO::FETCH_ASSOC);
        if($day && (int)$day['status']!==1)csc_bad('Selected business date is closed or pending closure.',409);
        // Check the shifted start of EACH assigned gun, not only the employee start.
        $q=$db->prepare('SELECT id,gun_id,started_at FROM gun_assignments WHERE employee_shift_id=? FOR UPDATE');
        $q->execute([$id]);
        $gunRows=$q->fetchAll(PDO::FETCH_ASSOC);
        $conflict=$db->prepare('SELECT 1 FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id WHERE ga.gun_id=? AND ga.employee_shift_id<>? AND es.status<>3 AND ((ga.status=1 AND ga.ended_at IS NULL) OR ga.started_at=?) LIMIT 1');
        // Use active master mapping, not its creation date, for duty-date edits.
        $mapping=$db->prepare('SELECT m.id,t.id AS valid_tank_id FROM fuel_gun_tank_mapping m JOIN fuel_guns g ON g.id=m.gun_id AND g.branch_id=? AND g.status=1 LEFT JOIN fuel_tanks t ON t.id=m.tank_id AND t.branch_id=g.branch_id AND t.fuel_type_id=g.fuel_type_id AND t.status=1 WHERE m.gun_id=? AND m.ended_at IS NULL');
        $pricing=$db->prepare('SELECT 1 FROM fuel_guns g JOIN fuel_prices fp ON fp.fuel_type_id=g.fuel_type_id AND fp.branch_id=? AND fp.effective_at<DATE_ADD(?, INTERVAL 1 DAY) AND fp.rate>0 WHERE g.id=? AND g.branch_id=? LIMIT 1');
        foreach($gunRows as $gun){
            $gunStart=(new DateTimeImmutable((string)$gun['started_at']))->modify(($delta>=0?'+':'').$delta.' days')->format('Y-m-d H:i:s');
            if(substr($gunStart,0,10)>substr($now,0,10))csc_bad('Changed date would put a gun assignment in the future.',409);
            $conflict->execute([(int)$gun['gun_id'],$id,$gunStart]);
            if($conflict->fetchColumn())csc_bad('A gun on this duty is still on another open duty, or is already used for the new working date and shift.',409);
            $mapping->execute([$branch,(int)$gun['gun_id']]);$currentMaps=$mapping->fetchAll(PDO::FETCH_ASSOC);
            if(count($currentMaps)!==1 || $currentMaps[0]['valid_tank_id']===null)csc_bad('Each assigned gun must have exactly one active tank mapping with matching fuel type in this branch.',409);
            $pricing->execute([$branch,substr($gunStart,0,10),(int)$gun['gun_id'],$branch]);
            if(!$pricing->fetchColumn())csc_bad('Fuel prices were not configured for the selected duty date.',409);
        }
        if(!$day){
            $q=$db->prepare('INSERT INTO operational_days(branch_id,business_date,status) VALUES(?,?,1)');
            $q->execute([$branch,$date]);$dayId=(int)$db->lastInsertId();
        }else $dayId=(int)$day['id'];
    }

    $before=['employee_id'=>(int)$shift['employee_id'],'employee_name'=>(string)$shift['cashier'],
        'date'=>(string)$shift['business_date'],'work_shift_id'=>(int)$shift['work_shift_id'],
        'shift_name'=>(string)$shift['shift_name'],'started_at'=>(string)$shift['started_at']];
    $after=['employee_id'=>(int)$employee,'employee_name'=>(string)$newEmployee['name'],
        'date'=>$date,'work_shift_id'=>(int)$work,'shift_name'=>(string)$newWork['shift_name'],
        'started_at'=>$targetStart];
    $q=$db->prepare('UPDATE employee_shifts SET employee_id=?,work_shift_id=?,operational_day_id=?,started_at=? WHERE id=? AND status=1 AND ended_at IS NULL');
    $q->execute([(int)$employee,(int)$work,$dayId,$targetStart,$id]);
    if($q->rowCount()!==1)csc_bad('Duty was changed by another user. Reload and try again.',409);
    if($changeDate){
        $q=$db->prepare('UPDATE gun_assignments SET started_at=DATE_ADD(started_at,INTERVAL ? DAY) WHERE employee_shift_id=? AND status=1 AND ended_at IS NULL');
        $q->execute([$delta,$id]);
    }
    $moved=csc_move_duty_entries($db,$id,$dayId,$changeDate?$delta:0,$changeEmployee?(int)$employee:null);
    if($resetDraft){
        $q=$db->prepare('DELETE FROM cashier_shift_closings WHERE shift_id=? AND status=1');
        $q->execute([$id]);
    }
    csc_audit($access,$branch,$company,ACTION_UPDATE,[
        'operation'=>'edit_active_duty_details','shift_id'=>$id,'before'=>$before,'after'=>$after,
        'draft_cleared'=>$resetDraft,'entries_moved'=>$moved,'reason'=>$reason]);
    return ['unchanged'=>false,'before'=>$before,'after'=>$after,'draft_cleared'=>$resetDraft];
}
/** Maintain compatibility with the previous per-field edit action. */
function csc_change_duty(PDO $db,array $input,array $shift,int $branch,array $access,int $company): array {
    $combined=['employee_id'=>$shift['employee_id'],'work_shift_id'=>$shift['work_shift_id'],
        'business_date'=>$shift['business_date'],'reason'=>$input['reason']??''];
    switch((string)($input['field']??'')){
        case 'cashier':$combined['employee_id']=$input['employee_id']??null;break;
        case 'shift':$combined['work_shift_id']=$input['work_shift_id']??null;break;
        case 'date':$combined['business_date']=$input['business_date']??null;break;
        default:csc_bad('Unsupported duty header field.');
    }
    return csc_change_duty_details($db,$combined,$shift,$branch,$access,$company);
}
function csc_guns(PDO $db,int $shiftId,int $branch,?string $end=null): array {
    $q=$db->prepare('SELECT ga.id,ga.gun_id,ga.opening_meter_value,ga.closing_meter_value,ga.status,ga.ended_at,ga.started_at,g.gun_code,ft.name AS fuel_name,ft.id AS fuel_type_id
       FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=? JOIN fuel_types ft ON ft.id=g.fuel_type_id
       WHERE ga.employee_shift_id=? ORDER BY g.gun_code,ga.id');
    $q->execute([$branch,$shiftId]);$out=[];
    $events=$db->prepare('SELECT gr.meter_value,gr.read_at,gr.fuel_price_id,fp.rate FROM gun_readings gr LEFT JOIN fuel_prices fp ON fp.id=gr.fuel_price_id AND fp.branch_id=? WHERE gr.assignment_id=? AND gr.reading_type=4 ORDER BY gr.read_at,gr.id');
    $resetStmt=$db->prepare('SELECT COUNT(*) FROM gun_readings WHERE assignment_id=? AND reading_type=6');
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
       $resetStmt->execute([(int)$r['id']]);$hasReset=(int)$resetStmt->fetchColumn()>0;
       $events->execute([$branch,(int)$r['id']]);$changes=$events->fetchAll(PDO::FETCH_ASSOC);
       $initial=duty_start_rate($db,$branch,(int)$r['fuel_type_id'],(string)$r['started_at'],$changes);
       $startRate=$initial && (float)$initial['rate']>0?(float)$initial['rate']:null;
       if($end!==null){
           if($end<=(string)$r['started_at'])csc_bad($r['gun_code'].': closing cannot be before assignment.',409);
           foreach($changes as $event)if($event['read_at']>$end)csc_bad($r['gun_code'].': a recorded rate-change reading is after the selected closing time. Review the duty history.',409);
           if(!$initial || $startRate===null)csc_bad($r['gun_code'].': no fuel rate is configured for its duty date.',409);
           // A delayed entry cannot silently price all litres at one rate if a historical change was missed.
           $history=$db->prepare('SELECT id,rate,effective_at FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at>? AND effective_at<=? ORDER BY effective_at,id');
           $history->execute([$branch,(int)$r['fuel_type_id'],$initial['effective_at'],$end]);
           $eventIds=array_map(static fn($e)=>(int)$e['fuel_price_id'],$changes);$previousRate=$startRate;
           foreach($history->fetchAll(PDO::FETCH_ASSOC) as $rateRow){
               $newRate=(float)$rateRow['rate'];
               if(abs($newRate-$previousRate)>0.000001 && !in_array((int)$rateRow['id'],$eventIds,true))csc_bad($r['gun_code'].': missing meter reading for historical fuel rate change on '.$rateRow['effective_at'].'. Reconcile the rate-change reading before closing.',409);
               $previousRate=$newRate;
           }
       }
       $out[]=['assignment_id'=>(int)$r['id'],'gun_ref'=>encryptReference('fuel-gun',(int)$r['gun_id']),
           'name'=>$r['gun_code'],'fuel'=>$r['fuel_name'],'fuel_type_id'=>(int)$r['fuel_type_id'],'opening'=>(string)$r['opening_meter_value'],
           'closing'=>$r['closing_meter_value'],'has_reset'=>$hasReset,'active'=>((int)$r['status']===1 && $r['ended_at']===null),
           'starting_rate'=>$startRate,
           'changes'=>array_map(static fn($c)=>['meter'=>(float)$c['meter_value'],'rate'=>$c['rate']===null?null:(float)$c['rate']],$changes)];
    }
    return $out;
}
/** One summary table is a draft (1), later a locked closing (2). */
function csc_closing_row(PDO $db,int $shift,bool $lock=false): ?array {
    $q=$db->prepare('SELECT shift_id,status,closing_json,expected_amount,declared_amount,difference_amount,closed_at,notes FROM cashier_shift_closings WHERE shift_id=?'.($lock?' FOR UPDATE':''));
    $q->execute([$shift]);$v=$q->fetch(PDO::FETCH_ASSOC);return $v?:null;
}
function csc_saved(PDO $db,int $shift): array {
    $row=csc_closing_row($db,$shift);
    $data=$row?json_decode((string)$row['closing_json'],true):null;
    if(!is_array($data))$data=[];
    return ['readings'=>is_array($data['readings']??null)?$data['readings']:[],
      'tenders'=>is_array($data['tenders']??null)?$data['tenders']:[],
      'adjustments'=>is_array($data['adjustments']??null)?$data['adjustments']:[],
      'tender_details'=>is_array($data['tender_details']??null)?$data['tender_details']:[],
      'notes'=>(string)($data['notes']??$row['notes']??''),
      'closing_date'=>$data['closing_date']??null,'closing_time'=>$data['closing_time']??null];
}
function csc_store_draft(PDO $db,int $shift,array $data,int $actor): void {
    $q=$db->prepare('INSERT INTO cashier_shift_closings(shift_id,status,closing_json,updated_by) VALUES(?,1,?,?) ON DUPLICATE KEY UPDATE closing_json=IF(status=1,VALUES(closing_json),closing_json),updated_by=IF(status=1,VALUES(updated_by),updated_by)');
    $q->execute([$shift,json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$actor]);
}

/** Method-specific draft breakdowns live in the existing closing JSON, not new tables.
 * These are shift declarations only, not bank settlement or cheque clearing records.
 */
function csc_tender_details(PDO $db,mixed $raw,array $methods,int $branch,array $tenders): array {
    if(!is_array($raw))csc_bad('Invalid payment entry details.');
    if(count($raw)>32)csc_bad('Too many payment methods in the closing draft.');
    $byId=array_column($methods,null,'id');
    $wallets=$db->prepare('SELECT id FROM wallet_accounts WHERE branch_id=? AND status=1');$wallets->execute([$branch]);
    $walletIds=array_fill_keys(array_map('intval',$wallets->fetchAll(PDO::FETCH_COLUMN)),true);
    $edcs=$db->prepare('SELECT id FROM swiping_machines WHERE branch_id=? AND status=1');$edcs->execute([$branch]);
    $edcIds=array_fill_keys(array_map('intval',$edcs->fetchAll(PDO::FETCH_COLUMN)),true);
    $allowed=['amount'=>1,'slips'=>1,'provider_id'=>1,'notes'=>1,'party'=>1,'bank'=>1,'reference'=>1,'date'=>1];
    $result=[];
    foreach($raw as $key=>$entries){
        $id=filter_var($key,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($id===false||!isset($byId[(int)$id]))csc_bad('Invalid payment method details.');
        if(!is_array($entries)||count($entries)>30)csc_bad('Maximum 30 detail rows per payment method.');
        $code=strtoupper((string)$byId[$id]['code']);$detailRows=[];$sum=0.;$seenProviders=[];
        foreach($entries as $entry){
            if(!is_array($entry))csc_bad('Invalid payment detail row.');
            foreach(array_keys($entry) as $field)if(!isset($allowed[$field]))csc_bad('Unsupported payment detail field.');
            $value=csc_num($entry['amount']??'','payment detail amount',2,false);
            $r=['amount'=>$value];$sum+=(float)$value;
            foreach(['notes'=>255,'party'=>120,'bank'=>120,'reference'=>100] as $field=>$max){
                $str=trim((string)($entry[$field]??''));
                if(mb_strlen($str)>$max)csc_bad('Payment detail is too long.');
                $r[$field]=$str;
            }
            $date=(string)($entry['date']??'');
            if($date!==''){
                if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date) ||
                    !checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))csc_bad('Invalid cheque date.');
            }
            $r['date']=$date;
            if(in_array($code,['UPI','CARD'],true)){
                $provider=filter_var($entry['provider_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $allowedProviders=$code==='UPI'?$walletIds:$edcIds;
                if($provider===false||!isset($allowedProviders[(int)$provider]))csc_bad('Select a configured wallet or card machine.');
                if(isset($seenProviders[(int)$provider]))csc_bad('Duplicate provider in payment details.');
                $seenProviders[(int)$provider]=true;
                $slips=filter_var($entry['slips']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]]);
                if($slips===false)csc_bad('Enter a valid number of charge slips.');
                $r['provider_id']=(int)$provider;$r['slips']=(int)$slips;
            } elseif($code==='CHEQUE'){
                if($r['bank']===''||$r['reference']===''||$date==='')csc_bad('Cheque entries need a bank, cheque number and date.');
            } elseif(in_array($code,['BANK','NEFT','RTGS','IMPS'],true)){
                if($r['reference']==='')csc_bad('Bank transfer entries need a reference number.');
            } else csc_bad('Unsupported detailed payment method.');
            $detailRows[]=$r;
        }
        if(abs($sum-(float)($tenders[$id]??0))>0.01)csc_bad('Payment rows do not match declared amount for '.$byId[$id]['name'].'.');
        $result[$id]=$detailRows;
    }
    return $result;
}

function csc_inputs(mixed $readings,mixed $tenders,mixed $notes,array $guns,array $methods): array {
    if(!is_array($readings)||!is_array($tenders))csc_bad('Invalid readings or payment collection details.');
    $allowed=array_column($guns,null,'assignment_id');$res=[];
    foreach($readings as $k=>$value){$id=filter_var($k,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!isset($allowed[$id]))csc_bad('Invalid assigned gun.');
        if(!is_array($value))csc_bad('Invalid meter details.');
        $closing=($value['closing']??'')==='?'?'':$value['closing']??'';
        $test=csc_num($value['testing']??'0','testing litres',3);
        $allocation=$value['testing_allocations']??[];if(!is_array($allocation)||count($allocation)>500)csc_bad('Invalid testing allocations.');
        $clean=[];foreach($allocation as $key=>$qty){if(!is_string($key)||!preg_match('/^[0-9]{1,17}:[0-9]{1,17}$/D',$key))csc_bad('Invalid testing interval.');$clean[$key]=csc_num($qty,'rate-period testing litres',3);}
        $res[$id]=['closing'=>$closing===''?'':csc_num($closing,'closing meter',3),'testing'=>$test,'testing_allocations'=>$clean];
    }
    $byMethod=array_column($methods,null,'id');$pay=[];
    foreach($tenders as $k=>$v){$id=filter_var($k,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!isset($byMethod[$id]))csc_bad('Invalid payment method.');$pay[$id]=csc_num($v,'declared payment amount');}
    $text=trim((string)$notes);if(mb_strlen($text)>1000)csc_bad('Notes are too long.');
    return [$res,$pay,$text];
}
/** Testing volumes are stored against exact meter intervals in existing closing JSON. */

/** Calculate meter-based fuel revenue by rate segment. Never assign an unverified rate silently. */
function csc_fuel(array $guns,array $readings,bool $strict): array {
    $lines=[];$total=0;$litres=0;$errors=[];
    foreach($guns as $g){$id=$g['assignment_id'];$row=$readings[$id]??null;
        $open=(float)$g['opening'];$end=$row&&$row['closing']!==''?(float)$row['closing']:(float)($g['closing']??$open);
        $test=$row?(float)$row['testing']:0.;$label=$g['name'];$amount=0.;$warning='';$allocation=[];
        if(!empty($g['has_reset']))$warning=$label.': a meter reset needs manual reconciliation.';
        elseif($strict&&(!$row||$row['closing']===''))$warning=$label.': enter the closing reading.';
        elseif($end+0.00001<$open)$warning=$label.': closing must not be below opening.';
        elseif($test>$end-$open+0.00001)$warning=$label.': testing exceeds meter movement.';
        else {
            try{$calc=erp_calc_fuel_segments($open,$end,$g['starting_rate'],$g['changes'],$test,$row['testing_allocations']??[]);$amount=$calc['amount'];$allocation=$calc['allocation'];}
            catch(RuntimeException $e){$warning=$label.': '.$e->getMessage();}
        }
        if($warning!=='')$errors[]=$warning;
        $net=erp_calc_meter_net($open,$end,$test);$amount=max(0.,round($amount,2));
        $lines[]=['assignment_id'=>$id,'name'=>$label,'fuel'=>$g['fuel'],'opening'=>$open,'closing'=>$end,'testing'=>$test,'litres'=>$net,
                  'amount'=>$warning===''?$amount:null,'warning'=>$warning,'testing_allocations'=>$allocation];
        $litres+=$net;if($warning==='')$total+=$amount;
    }
    return ['rows'=>$lines,'total'=>round($total,2),'litres'=>round($litres,3),'errors'=>$errors];
}
function csc_finances(PDO $db,array $shift,array $guns): array {
    $id=(int)$shift['id'];$branch=(int)$shift['branch_id'];
    $saved=csc_saved($db,$id);$events=$saved['adjustments'];
    $adjust=[];$sums=['office_given'=>0.,'cashier_expense'=>0.,'advance_returned'=>0.];$seenCash=[];$seenAdjustment=[];
    $methodQuery=$db->prepare('SELECT method_name FROM payment_methods WHERE id=?');
    $checkExpense=$db->prepare('SELECT amount,expense_date FROM expenses WHERE id=? AND branch_id=? AND employee_shift_id=? AND status=1');
    $checkCash=$db->prepare('SELECT amount,recorded_at FROM employee_cash_entries WHERE id=? AND employee_shift_id=? AND entry_type=?');
    foreach($events as $event){
        if(!is_array($event))continue;
        $kind=(string)($event['adjustment_kind']??'');$entryId=(int)($event['entry_id']??0);
        if($kind==='cashier_expense'){$checkExpense->execute([$entryId,$branch,$id]);$record=$checkExpense->fetch(PDO::FETCH_ASSOC);}
        elseif(in_array($kind,['office_given','advance_returned','cash_handover'],true)){
            $entryType=['office_given'=>6,'advance_returned'=>7,'cash_handover'=>2][$kind];
            $checkCash->execute([$entryId,$id,$entryType]);$record=$checkCash->fetch(PDO::FETCH_ASSOC);
        }else continue;
        if(!$record)continue;$amount=$record['amount'];
        $key=$kind.':'.$entryId;if(isset($seenAdjustment[$key]))continue;$seenAdjustment[$key]=true;
        $amount=(float)$amount;
        if(isset($sums[$kind]))$sums[$kind]+=$amount;
        if($kind==='cash_handover'){if(isset($seenCash[$entryId]))continue;$seenCash[$entryId]=true;}
        $methodName='';if(!empty($event['payment_method_id'])){$methodQuery->execute([(int)$event['payment_method_id']]);$methodName=(string)$methodQuery->fetchColumn();}
        $adjust[]=['id'=>$entryId,'adjustment_kind'=>$kind,'amount'=>$amount,'reference_no'=>$event['reference_no']??null,'notes'=>$event['notes']??null,'method_name'=>$methodName,'created_at'=>$event['created_at']??'', 'transaction_date'=>!empty($event['transaction_date'])?$event['transaction_date']:substr((string)($record['expense_date']??$record['recorded_at']),0,10), 'operational_stamp'=>(string)($record['expense_date']??$record['recorded_at']), 'expense_type'=>$event['expense_type']??null, 'recorded_by'=>$event['created_by']??null];
    }
    // Include legacy cash receipts even if their original draft metadata is missing.
    $q=$db->prepare('SELECT id,amount,recorded_at,denominations_json FROM employee_cash_entries WHERE employee_shift_id=? AND entry_type=2 ORDER BY id');
    $q->execute([$id]);
    $cashDenoms=[]; $denomTotals=[]; $counted=0.;
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $receipt){
        $counts=json_decode((string)$receipt['denominations_json'],true); $cashDenoms[(int)$receipt['id']]=is_array($counts)?$counts:null;
        if($counts){$counted+=(float)$receipt['amount'];foreach($counts as $value=>$count)$denomTotals[$value]=($denomTotals[$value]??0)+(int)$count;}
        if(isset($seenCash[(int)$receipt['id']]))continue;
        $adjust[]=['id'=>(int)$receipt['id'],'adjustment_kind'=>'cash_handover','amount'=>(float)$receipt['amount'],
            'reference_no'=>null,'notes'=>null,'method_name'=>'Cash','created_at'=>$receipt['recorded_at'],
            'transaction_date'=>substr((string)$receipt['recorded_at'],0,10),'operational_stamp'=>$receipt['recorded_at'],'expense_type'=>null,'recorded_by'=>null];
    }
    foreach($adjust as &$item){if($item['adjustment_kind']==='cash_handover')$item['denominations']=$cashDenoms[$item['id']]??null;}unset($item);
    $q=$db->prepare('SELECT COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) AS value,COALESCE(SUM(ii.quantity),0) AS qty FROM indent_issues ii JOIN gun_assignments ga ON ga.id=ii.assignment_id WHERE ga.employee_shift_id=? AND ii.status=1');
    $q->execute([$id]);$credit=$q->fetch(PDO::FETCH_ASSOC);
    $cashReady=credit_cash_given_ready($db);
    $q=$db->prepare('SELECT ii.id,ii.indent_customer_id,ft.id AS fuel_type_id,ii.issue_no,ii.quantity,ii.rate,ROUND(ii.quantity*ii.rate,2) AS amount,ii.issued_at,g.gun_code,ig.name AS customer_name,ic.name AS beneficiary_name,ft.name AS product,ii.vehicle_no,ii.driver_name,'.($cashReady?'COALESCE((SELECT SUM(cg.amount) FROM credit_cash_given cg WHERE cg.indent_issue_id=ii.id AND cg.status=1),0)':'0').' AS cash_given FROM indent_issues ii JOIN gun_assignments ga ON ga.id=ii.assignment_id JOIN fuel_guns g ON g.id=ga.gun_id JOIN fuel_types ft ON ft.id=g.fuel_type_id JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN indent_groups ig ON ig.id=ic.indent_group_id WHERE ga.employee_shift_id=? AND ii.status=1 ORDER BY ii.id');
    $q->execute([$id]);$creditIssues=$q->fetchAll(PDO::FETCH_ASSOC);
    // Cash Given is cash paid out to credit customers from this cashier's drawer (not fuel).
    $cashGiven=0.;
    if($cashReady){
        $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM credit_cash_given WHERE branch_id=? AND employee_shift_id=? AND status=1');
        $q->execute([$branch,$id]);$cashGiven=(float)$q->fetchColumn();
        // Rows that carry only Cash Given (no fuel) are listed with the slips.
        $q=$db->prepare("SELECT cg.id AS cash_given_id,cg.reference_no AS issue_no,0 AS quantity,0 AS rate,0 AS amount,cg.given_at AS issued_at,'' AS gun_code,ig.name AS customer_name,ic.name AS beneficiary_name,NULL AS product,cg.vehicle_no,cg.driver_name,cg.amount AS cash_given FROM credit_cash_given cg JOIN indent_customers ic ON ic.id=cg.indent_customer_id JOIN indent_groups ig ON ig.id=cg.indent_group_id WHERE cg.branch_id=? AND cg.employee_shift_id=? AND cg.indent_issue_id IS NULL AND cg.status=1 ORDER BY cg.id");
        $q->execute([$branch,$id]);$creditIssues=array_merge($creditIssues,$q->fetchAll(PDO::FETCH_ASSOC));
    }
    $q=$db->prepare('SELECT COALESCE(SUM(grand_total),0) FROM lube_sales WHERE branch_id=? AND employee_shift_id=?');
    $q->execute([$branch,$id]);$lube=(float)$q->fetchColumn();
    $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM collections WHERE branch_id=? AND employee_shift_id=? AND status=1');
    $q->execute([$branch,$id]);$collections=(float)$q->fetchColumn();
    $q=$db->prepare('SELECT sl.id,s.id AS sale_id,p.name AS product_name,s.sale_ref,sl.sold_qty,sl.selling_rate,sl.line_total,sl.payment_mode FROM lube_sales s JOIN lube_sale_lines sl ON sl.sale_id=s.id JOIN lube_products p ON p.id=sl.product_id WHERE s.branch_id=? AND s.employee_shift_id=? ORDER BY s.id,sl.id');
    $q->execute([$branch,$id]);$lubeLines=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare("SELECT 'lube_sale' AS source_kind,id AS source_id,sale_ref AS ref,grand_total AS amount FROM lube_sales WHERE branch_id=? AND employee_shift_id=?");
    $q->execute([$branch,$id]);$sources=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare("SELECT 'collection' AS source_kind,id AS source_id,receipt_no AS ref,amount FROM collections WHERE branch_id=? AND employee_shift_id=? AND status=1");
    $q->execute([$branch,$id]);$sources=array_merge($sources,$q->fetchAll(PDO::FETCH_ASSOC));
    return ['credit_issued'=>round((float)$credit['value'],2),'cash_given'=>round($cashGiven,2),'credit_litres'=>round((float)$credit['qty'],3),
        'lube_sales'=>round($lube,2),'credit_collections'=>round($collections,2),'cash_handovers'=>csc_cash_received($db,$id),'credit_cash'=>csc_credit_cash($db,$id),'credit_tenders'=>($creditNc=csc_credit_by_method($db,$id))['tenders'],'credit_detail'=>$creditNc['detail'],
        'cash_denominations'=>$denomTotals,'cash_counted'=>round($counted,2),'adjustments'=>$adjust,'adjustment_sums'=>$sums,'sources'=>$sources,'credit_issues'=>$creditIssues,'lube_lines'=>$lubeLines];
}

/** Saved cash receipts are the authoritative Cash tender for open duties. */
function csc_cash_received(PDO $db,int $shift): float {
    $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM employee_cash_entries WHERE employee_shift_id=? AND entry_type=2');
    $q->execute([$shift]);return round((float)$q->fetchColumn(),2);
}
/** Cash taken for credit collections of this duty (Cash mode); it is part of the Cash row but not an office handover. */
function csc_credit_cash(PDO $db,int $shift): float {
    $q=$db->prepare("SELECT COALESCE(SUM(pa.amount),0) FROM collections c JOIN payment_allocations pa ON pa.collection_id=c.id JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE c.employee_shift_id=? AND c.status=1 AND pm.method_code='CASH' AND pa.clearing_status IN (1,2)");
    $q->execute([$shift]);return round((float)$q->fetchColumn(),2);
}
/** Non-cash credit collections of this duty by payment method (Card, Wallet/UPI, Cheque ...), with a per-machine/wallet breakdown. */
function csc_credit_by_method(PDO $db,int $shift): array {
    $q=$db->prepare("SELECT pa.payment_method_id AS method_id,pa.amount,COALESCE(w.wallet_name,sm.machine_name,CASE WHEN pa.cheque_no IS NULL THEN NULL ELSE CONCAT('Cheque ',pa.cheque_no) END) AS label FROM collections c JOIN payment_allocations pa ON pa.collection_id=c.id JOIN payment_methods pm ON pm.id=pa.payment_method_id LEFT JOIN wallet_accounts w ON w.id=pa.wallet_id LEFT JOIN swiping_machines sm ON sm.id=pa.card_machine_id WHERE c.employee_shift_id=? AND c.status=1 AND pm.method_code<>'CASH' AND pa.clearing_status IN (1,2) ORDER BY pa.id");
    $q->execute([$shift]);$tenders=[];$detail=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){$m=(string)(int)$r['method_id'];
        $tenders[$m]=round(($tenders[$m]??0)+(float)$r['amount'],2);
        $key=(string)($r['label']??'Credit collection');
        $detail[$m][$key]=round(($detail[$m][$key]??0)+(float)$r['amount'],2);}
    $list=[];foreach($detail as $m=>$rows){foreach($rows as $label=>$amount)$list[$m][]=['label'=>(string)$label,'amount'=>$amount];}
    return ['tenders'=>$tenders,'detail'=>$list];
}
/** Adds non-cash credit collections to manually entered tenders (manual entries stay separate until the duty is closed). */
function csc_add_credit(array $tenders,array $financial): array {
    foreach(($financial['credit_tenders']??[]) as $method=>$amount)$tenders[$method]=number_format(round((float)($tenders[$method]??0)+(float)$amount,2),2,'.','');
    return $tenders;
}
/** Total Cash tender: cash handovers plus cash credit collections. */
function csc_cash_total(PDO $db,int $shift): float { return round(csc_cash_received($db,$shift)+csc_credit_cash($db,$shift),2); }
function csc_cash_tenders(array $tenders,array $methods,float $received): array {
    $cashIds=[];
    foreach($methods as $method){
        if(strtoupper((string)$method['code'])!=='CASH')continue;
        $cashIds[]=(int)$method['id'];
    }
    if(!$cashIds){
        if($received>0)csc_bad('Cash payment method is not configured.',409);
        return $tenders;
    }
    // Ignore old/manual Cash tender values. Count receipts exactly once.
    $amount=csc_num(number_format($received,2,'.',''),'cash received');
    foreach($cashIds as $index=>$key)$tenders[$key]=$index===0?$amount:'0.00';
    return $tenders;
}
function csc_detail(PDO $db,array $shift,int $branch,int $company,array $methods,?string $workingDate=null): array {
    $shift['branch_id']=$branch;$id=(int)$shift['id'];
    // A finalized duty is a historical snapshot, not a daily sales estimate.
    $end=null; // A detail request is not a closing: exact price/period validation is done on preview and finalization.
    $guns=csc_guns($db,$id,$branch,$end);$saved=csc_saved($db,$id);
    $q=$db->prepare('SELECT id,name,staff_type FROM employees WHERE branch_id=? AND status=1 AND id<>? AND staff_type IN (1,2,3) ORDER BY name,id');
    $q->execute([$branch,(int)$shift['employee_id']]);$recipients=$q->fetchAll(PDO::FETCH_ASSOC);
    $financial=csc_finances($db,$shift,$guns);$fuel=csc_fuel($guns,$saved['readings'],false);
    if((int)$shift['status']===1)$saved['tenders']=csc_cash_tenders($saved['tenders'],$methods,$financial['cash_handovers']+$financial['credit_cash']);
    $expected=erp_calc_cashier_expected((float)$fuel['total'],$financial);
    $declared=0.;foreach($saved['tenders'] as $v)$declared+=(float)$v;
    $closed=csc_closing_row($db,$id);
    if($closed && (int)$closed['status']!==2)$closed=null;
    if($closed){$frozen=json_decode((string)$closed['closing_json'],true)['summary']??null;if(is_array($frozen)&&isset($frozen['fuel'],$frozen['financial'])){$fuel=$frozen['fuel'];$financial=$frozen['financial'];$expected=(float)$closed['expected_amount'];$declared=(float)$closed['declared_amount'];}}
    $expQ=$db->prepare("SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='office_expense_types_v1' LIMIT 1");
    $expQ->execute([$branch]);$expJson=$expQ->fetchColumn();$expObj=is_string($expJson)?json_decode($expJson,true):null;
    $expenseTypes=is_array($expObj)&&is_array($expObj['types']??null)?$expObj['types']:[];
    $optEmployee=$db->prepare('SELECT e.id,e.name,e.mobile,EXISTS(SELECT 1 FROM employee_attendance a WHERE a.employee_id=e.id AND a.branch_id=e.branch_id AND a.record_kind=2 AND a.attendance_status=1 AND a.attendance_date=?) AS present_today FROM employees e WHERE e.branch_id=? AND e.status=1 ORDER BY e.name,e.id');
    $optEmployee->execute([$shift['business_date'],$branch]);$employeeOptions=$optEmployee->fetchAll(PDO::FETCH_ASSOC);
    $optWork=$db->prepare('SELECT id,shift_name,start_time,end_time FROM work_shifts WHERE branch_id=? AND status=1 ORDER BY id');$optWork->execute([$branch]);$workOptions=$optWork->fetchAll(PDO::FETCH_ASSOC);
    $walletQ=$db->prepare('SELECT id,wallet_name AS name,provider_name FROM wallet_accounts WHERE branch_id=? AND status=1 ORDER BY wallet_name,id');
    $walletQ->execute([$branch]);$walletAccounts=$walletQ->fetchAll(PDO::FETCH_ASSOC);
    $edcQ=$db->prepare('SELECT id,machine_name AS name,provider_name,terminal_id FROM swiping_machines WHERE branch_id=? AND status=1 ORDER BY machine_name,id');
    $edcQ->execute([$branch]);$edcMachines=$edcQ->fetchAll(PDO::FETCH_ASSOC);
    return ['wallet_accounts'=>$walletAccounts,'edc_machines'=>$edcMachines,'expense_types'=>$expenseTypes,'shift'=>['id'=>$id,'ref'=>encryptReference('employee-shift',$id),'name'=>$shift['cashier'],'mobile'=>$shift['mobile'],'code'=>$shift['employee_code'],
        'shift_name'=>$shift['shift_name'],'work_shift_id'=>(int)$shift['work_shift_id'],'date'=>$shift['business_date'],'started_at'=>$shift['started_at'],'ended_at'=>$shift['ended_at'],'shift_end_at'=>$shift['shift_end_at'],
        'today'=>substr(duty_now(),0,10),'status'=>(int)$shift['status'],'employee_id'=>(int)$shift['employee_id'],
        'avatar'=>csc_avatar($shift['media_files']??null)],
        'edit_options'=>['cashiers'=>$employeeOptions,'shifts'=>$workOptions],'guns'=>$guns,'saved'=>$saved,'fuel'=>$fuel,'finances'=>$financial,'methods'=>$methods,'handover_recipients'=>$recipients,
        'expected'=>round($expected,2),'declared'=>round($declared,2),'difference'=>erp_calc_cashier_difference($declared,$expected),
        'closed'=>$closed?:null];
}
function csc_methods(PDO $db,int $company): array {
    $q=$db->prepare('SELECT id,method_code,method_name,requires_reference FROM payment_methods WHERE status=1 AND (company_id=? OR company_id IS NULL) ORDER BY id');$q->execute([$company]);
    return array_map(static fn($r)=>['id'=>(int)$r['id'],'code'=>$r['method_code'],'name'=>$r['method_name'],'requires_reference'=>(int)$r['requires_reference']],$q->fetchAll(PDO::FETCH_ASSOC));
}
function csc_audit(array $access,int $branch,int $company,int $action,array $detail): void {
    audit_log((int)$access['user']['id'],$action,['branch_id'=>$branch,'company_id'=>$company,'menu_id'=>(int)$access['menu']['id'],'new_data'=>$detail]);
}
function csc_correct_day(PDO $db,int $branch,string $date): void {
    $q=$db->prepare('SELECT od.id FROM operational_days od LEFT JOIN day_closings dc ON dc.operational_day_id=od.id AND dc.status=1 WHERE od.branch_id=? AND od.business_date=? AND (od.status<>1 OR dc.id IS NOT NULL) LIMIT 1 FOR UPDATE');
    $q->execute([$branch,$date]);if($q->fetchColumn())csc_bad('The transaction belongs to a locked business day. Reopen it before correction.',409);
}
function csc_correct_guard(PDO $db,int $branch,array $shift,string $workingDate): void {
    $q=$db->prepare('SELECT od.id FROM operational_days od LEFT JOIN day_closings dc ON dc.operational_day_id=od.id AND dc.status=1 WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND (od.status<>1 OR dc.id IS NOT NULL) LIMIT 1 FOR UPDATE');
    $q->execute([$branch,$shift['business_date'],$workingDate]);if($q->fetchColumn())csc_bad('A business day in this duty period is locked. Reopen it before correction.',409);
}
/** Operational dates are independent of the time a user enters the receipt. */
function csc_adjustment_date(array $shift,string $workingDate,mixed $raw): string {
    $date=csc_duty_date($raw===null || $raw===''?$workingDate:$raw);
    $start=max((string)$shift['business_date'],substr((string)$shift['started_at'],0,10));
    if($date<$start || $date>$workingDate)csc_bad('Adjustment date must be between duty start '.$start.' and Working Date '.$workingDate.'.',422);
    return $date;
}
function csc_adjustment_stamp(array $shift,string $date): string {
    // Historical date-only entries use the start of that business day, or actual duty start if later.
    // Date-only entry: use a business-time anchor, never the delayed submission time.
    if($shift['shift_end_at']!==null && $date>substr($shift['shift_end_at'],0,10))csc_bad('Transaction date '.$date.' is after configured shift closing '.$shift['shift_end_at'].'. Correct duty timing first.',409);
    return max((string)$shift['started_at'],$date.' 00:00:00');
}
function csc_adjustment_day_id(PDO $db,int $branch,string $date): int {
    csc_correct_day($db,$branch,$date);
    $q=$db->prepare('SELECT id FROM operational_days WHERE branch_id=? AND business_date=? FOR UPDATE');
    $q->execute([$branch,$date]);$id=$q->fetchColumn();
    if($id!==false)return (int)$id;
    $q=$db->prepare('INSERT INTO operational_days(branch_id,business_date,status) VALUES(?,?,1)');$q->execute([$branch,$date]);return (int)$db->lastInsertId();
}
function csc_check_adjustment_dates(array $financial,array $shift,string $date): void {
    $start=max((string)$shift['business_date'],substr((string)$shift['started_at'],0,10));
    foreach($financial['adjustments'] as $event){
        $actual=(string)($event['transaction_date']??'');
        if($actual==='' || $actual<$start || $actual>$date){
            $label=str_replace('_',' ',(string)$event['adjustment_kind']);
            csc_bad(ucfirst($label).' #'.$event['id'].' is dated '.($actual?:'unknown').', outside the duty period '.$start.' to '.$date.'. Review its actual transaction date using Correct Adjustment Dates.',409);
        }
    }
}
/** Normal closing uses the configured shift end, never the request submission date. */
function csc_header_closing_input(array $shift,string $workingDate,array $input): array {
    if($workingDate!==$shift['business_date'])csc_bad('Select duty #'.$shift['id'].' Working Date '.$shift['business_date'].' in the header before closing.',409);
    $end=(string)($shift['shift_end_at']??'');
    if($end==='')csc_bad('Duty #'.$shift['id'].' ('.$shift['cashier'].') has saved opening '.$shift['started_at'].' outside its configured shift on '.$shift['business_date'].'. Open Edit Duty Details to confirm the correct working date and shift; meter readings and cash amounts will be preserved.',409);
    $date=substr($end,0,10);$time=substr($end,11,8);
    // Stale clients must reload rather than post against a different period.
    if((!empty($input['closing_date']) && $input['closing_date']!==$date) || (!empty($input['closing_time']) && ($input['closing_time']!==$time && $input['closing_time'].':00'!==$time)))csc_bad('Duty #'.$shift['id'].' closing period is '.$end.'. Refresh the page or use Edit Duty Details for a correction.',409);
    $input['closing_date']=$date;$input['closing_time']=$time;return $input;
}
/** Validate closing against actual activity, returning a specific source and timestamp. */
function csc_closing_stamp(string $date,array $input,array $shift): string {
    if(empty($input['closing_time']))csc_bad('Enter the actual closing time for '.$date.' before ending duty.',422);
    $end=duty_stamp($date,$input['closing_time'],true);
    if($end<=(string)$shift['started_at'])csc_bad('Closing '.$end.' must be after duty start '.$shift['started_at'].'.',422);
    if($shift['shift_end_at']!==null && (new DateTimeImmutable($end))->getTimestamp()-(new DateTimeImmutable($shift['started_at']))->getTimestamp()>86400)csc_bad('Actual closing exceeds 24 hours. Correct the duty date/time instead of combining multiple working days.',409);
    return $end;
}
function csc_check_period_and_meters(PDO $db,int $branch,array $shift,string $end,array $readings): void {
    // Duties are linked by working date and shift; only meter continuity is checked here.
    $id=(int)$shift['id'];
    $q=$db->prepare('SELECT ga.id,ga.gun_id,ga.started_at,ga.opening_meter_value,g.gun_code FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=? WHERE ga.employee_shift_id=? AND ga.status=1');$q->execute([$branch,$id]);
    $hquery=$db->prepare('SELECT ga.id,ga.employee_shift_id,ga.started_at,ga.ended_at,ga.status,ga.opening_meter_value,ga.closing_meter_value FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND ga.gun_id=? AND ga.employee_shift_id<>? AND es.status<>3 ORDER BY ga.started_at,ga.id');
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $g){
        $name=$g['gun_code'];$open=(string)$g['opening_meter_value'];$close=(string)$readings[$g['id']]['closing'];$prev=null;$next=null;
        $hquery->execute([$branch,$g['gun_id'],$id]);
        foreach($hquery->fetchAll(PDO::FETCH_ASSOC) as $h){
            if((int)$h['status']===1 && $h['ended_at']===null)csc_bad($name.': also on open duty #'.$h['employee_shift_id'].'. A gun can be on only one open duty.',409);
            // Equal shift timestamps are ordered by gun assignment ID.
            $order=strcmp((string)$h['started_at'],(string)$g['started_at']);
            if($order===0)$order=(int)$h['id']<=>(int)$g['id'];
            if($order<0)$prev=$h;
            if($order>0 && $next===null)$next=$h;
        }
        if($prev && $prev['closing_meter_value']!==null && duty_meter_compare($open,(string)$prev['closing_meter_value'])!==0)csc_bad($name.': opening '.$open.' must equal the last closing reading '.$prev['closing_meter_value'].' (duty #'.$prev['employee_shift_id'].').',409);
        if($next && $next['opening_meter_value']!==null && duty_meter_compare($close,(string)$next['opening_meter_value'])!==0)csc_bad($name.': closing '.$close.' must equal the opening '.$next['opening_meter_value'].' of the next duty #'.$next['employee_shift_id'].'.',409);
    }
}
/** A duty's physical end is not the deadline for recording its settlement.
 * Check time-sensitive fuel events against the end meter period; check posted
 * financial documents against their branch and operational dates, without
 * rewriting their original receipt, expense, or invoice timestamps.
 */
function csc_check_end_activity(PDO $db,int $branch,array $shift,string $end): void {
    $id=(int)$shift['id'];$startDate=(string)$shift['business_date'];$endDate=substr($end,0,10);
    // Gun readings and credit slips belong to this duty through their gun assignment; their clock
    // time is not compared with the shift end.
    // Operational day is authoritative for linked financial documents. A receipt
    // can be entered after shift end (or on a later submission date) without
    // changing the physical fuel period or the saved financial timestamp.
    $dayChecks=[
      'Collection'=> 'SELECT t.id,t.branch_id,t.received_at AS stamp,od.business_date AS working_date FROM collections t LEFT JOIN operational_days od ON od.id=t.operational_day_id AND od.branch_id=t.branch_id WHERE t.employee_shift_id=? AND t.status=1 AND (t.branch_id<>? OR od.id IS NULL OR od.business_date<? OR od.business_date>?) ORDER BY t.id LIMIT 1',
      'Expense'=> 'SELECT t.id,t.branch_id,t.expense_date AS stamp,od.business_date AS working_date FROM expenses t LEFT JOIN operational_days od ON od.id=t.operational_day_id AND od.branch_id=t.branch_id WHERE t.employee_shift_id=? AND t.status=1 AND (t.branch_id<>? OR od.id IS NULL OR od.business_date<? OR od.business_date>?) ORDER BY t.id LIMIT 1',
      'Sale document'=> 'SELECT t.id,t.branch_id,t.issued_at AS stamp,od.business_date AS working_date FROM sales t LEFT JOIN operational_days od ON od.id=t.operational_day_id AND od.branch_id=t.branch_id WHERE t.employee_shift_id=? AND t.status<>3 AND (t.branch_id<>? OR od.id IS NULL OR od.business_date<? OR od.business_date>?) ORDER BY t.id LIMIT 1',
      'Lube sale'=> 'SELECT t.id,t.branch_id,t.sale_date AS stamp,t.sale_date AS working_date FROM lube_sales t WHERE t.employee_shift_id=? AND (t.branch_id<>? OR t.sale_date<? OR t.sale_date>?) ORDER BY t.id LIMIT 1'];
    foreach($dayChecks as $label=>$sql){
        $q=$db->prepare($sql);$q->execute([$id,$branch,$startDate,$endDate]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if($row)csc_bad($label.' #'.$row['id'].' is linked to duty #'.$id.' but has branch #'.$row['branch_id'].' and Working Date '.($row['working_date']??'unknown').' (saved '.$row['stamp'].'). Expected branch #'.$branch.' and Working Date '.$startDate.' to '.$endDate.'. Review the transaction link; the receipt time itself is not a restriction.',409);
    }
    // Cash handovers and adjustments are validated separately against their
    // explicit transaction dates in csc_check_adjustment_dates (including legacy
    // handovers). Do not compare their recorded_at time to the physical shift end.
}
function csc_match_amount(mixed $saved,mixed $expected,int $precision=2): void {
    if(csc_num($saved,'saved value',$precision)!==csc_num($expected,'previous value',$precision))csc_bad('This entry has changed. Reload and retry.',409);
}
function csc_single_allocation(PDO $db,string $column,int $entry,mixed $amount): array {
    // Only one original, unreversed tender may be corrected here. Split or reconciled allocations require source review.
    if(!in_array($column,['expense_id','collection_id'],true))csc_bad('Invalid allocation source.');
    $q=$db->prepare('SELECT * FROM payment_allocations WHERE '.$column.'=? FOR UPDATE');$q->execute([$entry]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
    if(count($rows)!==1 || !in_array((int)$rows[0]['clearing_status'],[1,2],true) || abs((float)$rows[0]['amount']-(float)$amount)>0.005)csc_bad('Payment allocation is incomplete, split or reversed. Review the source transaction first.',409);
    return $rows[0];
}
/** Reopen only a terminal finalized duty with no downstream dependency.
 * Keep actual receipts, expenses and meter inputs. Reverse only the derived tender
 * declarations that the finalizer generated, after matching their exact snapshot.
 */
function csc_reopen_completed(PDO $db,array $access,int $branch,int $company,int $id,array $input,array $methods): array {
    $reason=trim((string)($input['reason']??''));
    if(mb_strlen($reason)<5||mb_strlen($reason)>255)csc_bad('Enter a correction reason (5–255 characters).');
    if(($input['confirm_reopen']??false)!==true)csc_bad('Confirm that the duty will become a draft and must be reconciled again.');
    $shift=csc_shift($db,$id,$branch,true);$closed=csc_closing_row($db,$id,true);
    if((int)$shift['status']!==2||!$shift['ended_at']||!$closed||(int)$closed['status']!==2)csc_bad('Duty #'.$id.' is not a finalized completed duty. Refresh Duty History.',409);
    if(($input['previous_end']??null)!==$shift['ended_at'] || !is_string($input['revision']??null) || !hash_equals(hash('sha256',(string)$closed['closing_json'].'|'.$closed['closed_at']),$input['revision']))csc_bad('Duty #'.$id.' changed since you reviewed it. Reload Duty History.',409);
    $q=$db->prepare('SELECT od.business_date FROM operational_days od LEFT JOIN day_closings dc ON dc.operational_day_id=od.id AND dc.status=1 WHERE od.branch_id=? AND od.business_date>=? AND (od.status<>1 OR dc.id IS NOT NULL) ORDER BY od.business_date LIMIT 1 FOR UPDATE');
    $q->execute([$branch,$shift['business_date']]);$locked=$q->fetchColumn();if($locked)csc_bad('Duty #'.$id.' cannot be reopened: business day '.$locked.' is locked. Review downstream DSR and reopen it using the authorized workflow first.',409);
    // Only open duties block a reopen; later closed duties stay valid (meter continuity is rechecked at closing).
    $q=$db->prepare('SELECT es.id,es.started_at,od.business_date,ws.shift_name FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id JOIN work_shifts ws ON ws.id=es.work_shift_id WHERE es.employee_id=? AND es.id<>? AND es.status=1 AND es.ended_at IS NULL ORDER BY es.started_at LIMIT 1 FOR UPDATE');
    $q->execute([(int)$shift['employee_id'],$id]);$other=$q->fetch(PDO::FETCH_ASSOC);
    if($other)$GLOBALS['csc_err_extra']=['open_duty'=>['id'=>(int)$other['id'],'ref'=>encryptReference('employee-shift',(int)$other['id']),'date'=>(string)$other['business_date'],'shift'=>(string)$other['shift_name'],'started_at'=>(string)$other['started_at']]];
    if($other)csc_bad($shift['cashier'].' still has open duty #'.$other['id'].'. Close it before reopening duty #'.$id.'.',409);
    $q=$db->prepare('SELECT ga.*,g.gun_code FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=? WHERE ga.employee_shift_id=? FOR UPDATE');$q->execute([$branch,$id]);$guns=$q->fetchAll(PDO::FETCH_ASSOC);
    if(!$guns)csc_bad('Duty #'.$id.' has no gun assignments. Manual reconciliation required.',409);
    $snapshot=json_decode((string)$closed['closing_json'],true,512,JSON_THROW_ON_ERROR);
    if(!is_array($snapshot['readings']??null)||!is_array($snapshot['tenders']??null)||!is_array($snapshot['summary']??null))csc_bad('Final closing snapshot is incomplete. Manual reconciliation required.',409);
    foreach($guns as $g){
        if((int)$g['status']!==2||$g['ended_at']!==$shift['ended_at']||$g['closing_meter_value']===null||!isset($snapshot['readings'][$g['id']]['closing'])||csc_num($g['closing_meter_value'],'saved meter',3)!==csc_num($snapshot['readings'][$g['id']]['closing'],'snapshot meter',3))csc_bad($g['gun_code'].': finalized meter records do not match the closing snapshot. Manual reconciliation required.',409);
        $q=$db->prepare('SELECT ga.employee_shift_id,ga.started_at FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id WHERE ga.gun_id=? AND ga.employee_shift_id<>? AND es.status<>3 AND ga.status=1 AND ga.ended_at IS NULL LIMIT 1 FOR UPDATE');
        $q->execute([(int)$g['gun_id'],$id]);$other=$q->fetch(PDO::FETCH_ASSOC);
        if($other)csc_bad($g['gun_code'].' is on open duty #'.$other['employee_shift_id'].'. Close it before reopening duty #'.$id.'.',409);
    }
    $byId=array_column($methods,null,'id');$expected=[];
    foreach($snapshot['tenders'] as $methodId=>$amount){$value=csc_num($amount,'saved tender');if((float)$value<=0)continue;
        if(!isset($byId[$methodId]))csc_bad('A finalized payment method is no longer active. Manual reconciliation required.',409);
        $type=match($byId[$methodId]['code']){'CASH'=>1,'UPI'=>3,'CARD'=>4,default=>5};$expected[]=$type.':'.$value;
    }
    if(abs(erp_calc_cashier_declared($snapshot['tenders'])-(float)$closed['declared_amount'])>0.005)csc_bad('Final tender amounts do not match declared total. Manual reconciliation required.',409);
    $q=$db->prepare('SELECT * FROM employee_cash_entries WHERE employee_shift_id=? AND entry_type IN (1,3,4,5) ORDER BY id FOR UPDATE');$q->execute([$id]);$declarations=$q->fetchAll(PDO::FETCH_ASSOC);$actual=[];
    foreach($declarations as $entry){if($entry['recorded_at']!==$shift['ended_at']||$entry['received_by']!==null||$entry['denominations_json']!==null)csc_bad('Tender declaration #'.$entry['id'].' is not an identifiable original closing entry. Manual reconciliation required.',409);$actual[]=$entry['entry_type'].':'.csc_num($entry['amount'],'declared entry');}
    sort($expected);sort($actual);if($expected!==$actual)csc_bad('Closing tender entries do not exactly match the final snapshot. Manual reconciliation required.',409);
    // The old finalizer only posted these derived declaration rows and set final status.
    // Actual handovers (2), office given (6), advances (7), sales and expenses stay intact.
    $del=$db->prepare('DELETE FROM employee_cash_entries WHERE id=? AND employee_shift_id=? AND entry_type IN (1,3,4,5)');
    foreach($declarations as $entry){$del->execute([(int)$entry['id'],$id]);if($del->rowCount()!==1)csc_bad('Tender declaration changed. Retry.',409);}
    $q=$db->prepare('UPDATE gun_assignments SET status=1,ended_at=NULL,closing_meter_value=NULL WHERE employee_shift_id=? AND status=2 AND ended_at=?');$q->execute([$id,$shift['ended_at']]);if($q->rowCount()!==count($guns))csc_bad('Gun records changed. Retry.',409);
    $q=$db->prepare('UPDATE employee_shifts SET status=1,ended_at=NULL WHERE id=? AND status=2 AND ended_at=?');$q->execute([$id,$shift['ended_at']]);if($q->rowCount()!==1)csc_bad('Duty changed. Retry.',409);
    $draft=$snapshot;unset($draft['summary'],$draft['actual_ended_at'],$draft['closing_date'],$draft['closing_time']);
    $q=$db->prepare('UPDATE cashier_shift_closings SET status=1,closing_json=?,expected_amount=NULL,declared_amount=NULL,difference_amount=NULL,closed_by=NULL,closed_at=NULL,updated_by=? WHERE shift_id=? AND status=2');
    $actor=(int)$access['user']['id'];$q->execute([json_encode($draft,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$actor,$id]);if($q->rowCount()!==1)csc_bad('Final closing changed. Retry.',409);
    // Write a mandatory audit record inside this transaction; audit failure rolls back the reopen.
    $q=$db->prepare('INSERT INTO audit_logs(company_id,branch_id,user_id,menu_id,action_id,record_id,old_data,new_data,ip_address) VALUES(?,?,?,?,?,?,?,?,?)');
    $q->execute([$company,$branch,$actor,(int)$access['menu']['id'],ACTION_UPDATE,$id,json_encode(['shift'=>$shift,'guns'=>$guns,'closing'=>$closed,'reversed_declarations'=>$declarations],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),json_encode(['operation'=>'reopen_finalized_duty','status'=>1,'reason'=>$reason,'entered_at'=>duty_now(),'actual_receipts_preserved'=>true],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),request_ip()]);
    return ['shift_ref'=>encryptReference('employee-shift',$id),'duty_date'=>$shift['business_date']];
}
$method=request_method();$input=$method==='POST'?request_data():$_GET;$op=(string)($input['operation']??'detail');
$action=$method==='GET'?ACTION_VIEW:match($op){'save_draft'=>ACTION_UPDATE,'add_adjustment'=>ACTION_UPDATE,'add_adjustments_batch'=>ACTION_UPDATE,'edit_cash_receipt'=>ACTION_UPDATE,'delete_cash_receipt'=>ACTION_UPDATE,'correct_entry'=>ACTION_UPDATE,'correct_adjustment_date'=>ACTION_UPDATE,'correct_tender'=>ACTION_UPDATE,'link_source'=>ACTION_UPDATE,'edit_duty'=>ACTION_UPDATE,'update_duty_details'=>ACTION_UPDATE,'update_mobile'=>ACTION_UPDATE,'reopen_completed'=>ACTION_FINALIZE,'preview_closing'=>ACTION_FINALIZE,'finalize'=>ACTION_FINALIZE,default=>0};
if(!$action)json_error('Unsupported operation.',422);
$access=require_permission('cashiers-on-duty.php',$action);
try{
    $db=db();[$branch,$company]=csc_scope($db,$access['user']);$actor=(int)$access['user']['id'];
    $id=csc_shift_id($input);$methods=csc_methods($db,$company);
    if($method==='POST'&&$op==='reopen_completed'){
        require_permission('cashiers-on-duty.php',ACTION_UPDATE);
        require_permission('cashiers-on-duty.php',ACTION_VIEW_HISTORY);
        $db->beginTransaction();$lock=$db->prepare('SELECT id FROM branches WHERE id=? FOR UPDATE');$lock->execute([$branch]);$lock->fetchColumn();
        $result=csc_reopen_completed($db,$access,$branch,$company,$id,$input,$methods);
        $db->commit();json_success('Duty reopened for correction. Actual receipts are preserved. Review the actual dates, readings and amounts, then End Duty again.',$result);
    }
    $workingDate=csc_duty_date($input['working_date']??null);
    // Closing date is explicitly selected and can be the next day for overnight work.
    if($method==='GET'){
        $shift=csc_shift($db,$id,$branch);
        if($workingDate!==null)csc_require_working_date($shift,$workingDate);
        $detail=csc_detail($db,$shift,$branch,$company,$methods,$workingDate);
        $detail['working_date']=$workingDate;
        $mayEdit=(int)$shift['status']===1 && $shift['ended_at']===null && (int)$shift['day_status']===1;
        $detail['header_editable']=$mayEdit;
        $identityEditable=$mayEdit;
        if($mayEdit){try{csc_require_unposted_duty($db,$id);}catch(RuntimeException $e){$identityEditable=false;}}
        $detail['identity_editable']=$identityEditable;
        // A finalized duty can be edited by reopening it for correction (same audited workflow as Duty History).
        $closedRow=csc_closing_row($db,$id,false);
        $detail['reopen_revision']=((int)$shift['status']===2&&$shift['ended_at']&&$closedRow&&(int)$closedRow['status']===2)?hash('sha256',(string)$closedRow['closing_json'].'|'.$closedRow['closed_at']):null;
        $detail['retime_editable']=false;if($mayEdit){try{csc_retime_allowed($db,$id);$detail['retime_editable']=true;}catch(RuntimeException $e){$detail['retime_reason']=$e->getMessage();}}
        $formMenu=$db->prepare('SELECT * FROM menus WHERE menu_path=? AND status=1 LIMIT 1');$formMenu->execute(['employee-form.php']);$formRow=$formMenu->fetch(PDO::FETCH_ASSOC);
        $detail['can_edit_mobile']=$formRow && in_array(ACTION_UPDATE,effective_actions_for_menu($access['user'],$formRow),true);
        $detail['allowed_actions']=array_map('intval',$access['actions']);json_success('Shift details loaded.',$detail);
    }
    // Read-only server preview using the same engine as final posting.
    if($op==='preview_closing'){
        $shift=csc_shift($db,$id,$branch);csc_active($shift);
        $input=csc_header_closing_input($shift,$workingDate,$input);
        $date=csc_duty_date($input['closing_date']??substr((string)($shift['shift_end_at']??$shift['started_at']),0,10),substr((string)($shift['shift_end_at']??$shift['business_date']),0,10));
        csc_require_working_date($shift,$date);
        $end=csc_closing_stamp($date,$input,$shift);
        csc_check_end_activity($db,$branch,$shift,$end);
        $guns=csc_guns($db,$id,$branch,$end);if(!$guns)csc_bad('No assigned guns.');
        foreach($guns as $gun)if(!$gun['active'])csc_bad('One gun is already handed over. Refresh.',409);
        [$readings,$tenders,$note]=csc_inputs($input['readings']??[],$input['tenders']??[],$input['notes']??'',$guns,$methods);
        $fuel=csc_fuel($guns,$readings,true);if($fuel['errors'])csc_bad(implode(' ',$fuel['errors']),409);
        csc_check_period_and_meters($db,$branch,$shift,$end,$readings);
        $shift['branch_id']=$branch;$financial=csc_finances($db,$shift,$guns);
        csc_check_adjustment_dates($financial,$shift,$date);
        $expected=erp_calc_cashier_expected((float)$fuel['total'],$financial);
        if($expected<-0.01)csc_bad('Accountable amount is negative. Check transaction links and readings.',409);
        $tenders=csc_add_credit(csc_cash_tenders($tenders,$methods,$financial['cash_handovers']+$financial['credit_cash']),$financial);
        $declared=erp_calc_cashier_declared($tenders);
        json_success('Closing calculation preview.',['expected'=>$expected,'declared'=>$declared,'difference'=>erp_calc_cashier_difference($declared,$expected),'fuel'=>$fuel]);
    }
    if($op==='update_mobile')require_permission('employee-form.php',ACTION_UPDATE);
    $db->beginTransaction();
    // Serialize assignments, rate changes and closings in this branch.
    $branchLock=$db->prepare('SELECT id FROM branches WHERE id=? FOR UPDATE');$branchLock->execute([$branch]);$branchLock->fetchColumn();
    $shift=csc_shift($db,$id,$branch,true);csc_active($shift);
    if($workingDate!==null)csc_require_working_date($shift,$workingDate);
    $closed=csc_closing_row($db,$id,true);
    if($op==='edit_duty' || $op==='update_duty_details'){
        $result=$op==='update_duty_details'?((($input['reset_shift_timing']??false)===true)?csc_retime_duty($db,$input,$shift,$branch,$access,$company):csc_change_duty_details($db,$input,$shift,$branch,$access,$company)):csc_change_duty($db,$input,$shift,$branch,$access,$company);
        $db->commit();json_success(!empty($result['unchanged'])?'No changes needed.':'Duty details updated.',$result);
    }
    if($op==='update_mobile'){
        $phone=trim((string)($input['mobile']??''));
        if($phone!==''&&!preg_match('/^[6-9][0-9]{9}$/D',$phone))csc_bad('Enter a valid 10-digit Indian mobile number.');
        $q=$db->prepare('UPDATE employees SET mobile=?,updated_at=NOW() WHERE id=? AND branch_id=? AND status=1');
        $q->execute([$phone,(int)$shift['employee_id'],$branch]);
        csc_audit($access,$branch,$company,ACTION_UPDATE,['operation'=>'edit_cashier_mobile','employee_id'=>(int)$shift['employee_id'],'old_mobile'=>$shift['mobile'],'new_mobile'=>$phone]);
        $db->commit();json_success('Cashier mobile updated.');
    }
    if($closed && (int)$closed['status']===2)csc_bad('This duty is already finalized.',409);
    if($op==='correct_adjustment_date'){
        csc_correct_guard($db,$branch,$shift,$workingDate);
        $kind=(string)($input['kind']??'');$entry=filter_var($input['entry_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $types=['cash_handover'=>2,'office_given'=>6,'advance_returned'=>7];
        if(!$entry || (!isset($types[$kind]) && $kind!=='cashier_expense'))csc_bad('Invalid adjustment.');
        $reason=trim((string)($input['reason']??''));if(mb_strlen($reason)<5||mb_strlen($reason)>255)csc_bad('Enter a correction reason (5–255 characters).');
        $newDate=csc_adjustment_date($shift,$workingDate,$input['transaction_date']??null);
        $draft=csc_saved($db,$id);$index=null;
        foreach($draft['adjustments'] as $i=>$event){if(($event['adjustment_kind']??'')===$kind&&(int)($event['entry_id']??0)===$entry){$index=$i;break;}}
        if($index===null && $kind!=='cash_handover')csc_bad('Adjustment not found in this duty.',409);
        $old=$index===null?null:$draft['adjustments'][$index];
        if($kind==='cashier_expense'){
            $q=$db->prepare('SELECT e.*,od.business_date FROM expenses e JOIN operational_days od ON od.id=e.operational_day_id AND od.branch_id=e.branch_id WHERE e.id=? AND e.branch_id=? AND e.employee_shift_id=? AND e.status=1 FOR UPDATE');$q->execute([$entry,$branch,$id]);
        }else{
            $q=$db->prepare('SELECT * FROM employee_cash_entries WHERE id=? AND employee_shift_id=? AND entry_type=? FOR UPDATE');$q->execute([$entry,$id,$types[$kind]]);
        }
        $before=$q->fetch(PDO::FETCH_ASSOC);if(!$before)csc_bad('Adjustment no longer exists.',409);
        $oldDate=csc_duty_date(!empty($old['transaction_date'])?$old['transaction_date']:substr((string)($before['expense_date']??$before['recorded_at']),0,10));
        if($oldDate!==($input['previous_date']??null))csc_bad('Adjustment date changed. Reload and review.',409);
        csc_match_amount($before['amount'],$input['previous_amount']??null);
        csc_correct_day($db,$branch,$oldDate);csc_correct_day($db,$branch,$newDate);csc_correct_day($db,$branch,substr((string)($before['expense_date']??$before['recorded_at']),0,10));
        $stamp=csc_adjustment_stamp($shift,$newDate);
        if($kind==='cashier_expense'){
            csc_correct_day($db,$branch,$before['business_date']);csc_correct_day($db,$branch,substr((string)$before['expense_date'],0,10));
            $allocation=csc_single_allocation($db,'expense_id',$entry,$before['amount']);
            $dayId=csc_adjustment_day_id($db,$branch,$newDate);
            $db->prepare('UPDATE expenses SET operational_day_id=?,expense_date=? WHERE id=?')->execute([$dayId,$stamp,$entry]);
            $db->prepare('UPDATE payment_allocations SET reference_date=? WHERE id=?')->execute([$newDate,$allocation['id']]);
        }else{
            $db->prepare('UPDATE employee_cash_entries SET recorded_at=? WHERE id=? AND employee_shift_id=?')->execute([$stamp,$entry,$id]);
        }
        $event=$old??['adjustment_kind'=>$kind,'entry_id'=>$entry,'amount'=>$before['amount'],'created_at'=>$before['recorded_at'],'notes'=>'','reference_no'=>''];
        $event['transaction_date']=$newDate;$event['updated_by']=$actor;$event['updated_at']=duty_now();
        if($index===null)$draft['adjustments'][]=$event;else $draft['adjustments'][$index]=$event;
        csc_store_draft($db,$id,$draft,$actor);
        csc_audit($access,$branch,$company,ACTION_UPDATE,['operation'=>'correct_adjustment_date','shift_id'=>$id,'kind'=>$kind,'entry_id'=>$entry,'old_date'=>$oldDate,'new_date'=>$newDate,'old_record'=>$before,'old_metadata'=>$old,'reason'=>$reason,'entered_at'=>duty_now()]);
        $db->commit();json_success('Adjustment date corrected. Amount and denominations are unchanged.');
    }
    if($op==='edit_cash_receipt' || $op==='delete_cash_receipt'){
        csc_correct_guard($db,$branch,$shift,$workingDate);
        // Both are corrections to an open duty, covered by its existing Update permission.
        // The surrounding branch/duty locks and finalized-status checks apply to both operations.
        $receiptId=filter_var($input['receipt_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$receiptId)csc_bad('Select a valid cash receipt.');
        $q=$db->prepare('SELECT id,amount,recorded_at,received_by,denominations_json FROM employee_cash_entries WHERE id=? AND employee_shift_id=? AND entry_type=2 FOR UPDATE');
        $q->execute([$receiptId,$id]);$receipt=$q->fetch(PDO::FETCH_ASSOC);
        if(!$receipt)csc_bad('Cash receipt no longer exists in this duty. Reload and try again.',409);
        $before=csc_num($receipt['amount'],'saved amount');
        $expected=csc_num($input['previous_amount']??null,'previous amount');
        if($before!==$expected)csc_bad('Cash receipt was changed by another user. Reload and try again.',409);
        $draft=csc_saved($db,$id);$metadata=null;
        foreach($draft['adjustments'] as $event){
            if(is_array($event)&&($event['adjustment_kind']??'')==='cash_handover'&&(int)($event['entry_id']??0)===(int)$receiptId){$metadata=$event;break;}
        }
        $receiptDate=csc_duty_date($metadata['transaction_date']??substr((string)$receipt['recorded_at'],0,10));
        $q=$db->prepare('SELECT od.id FROM operational_days od LEFT JOIN day_closings dc ON dc.operational_day_id=od.id AND dc.status=1 WHERE od.branch_id=? AND od.business_date=? AND (od.status<>1 OR dc.id IS NOT NULL) LIMIT 1 FOR UPDATE');
        $q->execute([$branch,$receiptDate]);if($q->fetchColumn())csc_bad('The cash receipt belongs to a locked business day. Reopen it before making a correction.',409);
        $after=null;
        if($op==='edit_cash_receipt'){
            $after=csc_num($input['amount']??null,'cash amount',2,false);
            $oldCounts=json_decode((string)$receipt['denominations_json'],true);
            if(array_key_exists('denominations',$input)){
                if(($input['previous_denominations']??null)!=$oldCounts)csc_bad('Denominations changed. Reload and try again.',409);
                $counts=erp_calc_cash_denominations($input['denominations'],$after);
            }else{$counts=erp_calc_cash_denominations($oldCounts,$after);}
            $q=$db->prepare('UPDATE employee_cash_entries SET amount=?,denominations_json=? WHERE id=? AND employee_shift_id=? AND entry_type=2');
            $q->execute([$after,$counts===null?null:json_encode($counts,JSON_THROW_ON_ERROR),$receiptId,$id]);
        }else{
            $q=$db->prepare('DELETE FROM employee_cash_entries WHERE id=? AND employee_shift_id=? AND entry_type=2');
            $q->execute([$receiptId,$id]);
            if($q->rowCount()!==1)csc_bad('Cash receipt no longer exists.',409);
        }
        foreach($draft['adjustments'] as &$event){
            if(!is_array($event)||($event['adjustment_kind']??'')!=='cash_handover'||(int)($event['entry_id']??0)!==(int)$receiptId)continue;
            if($after!==null){$event['amount']=$after;$event['updated_by']=$actor;$event['updated_at']=duty_now();}
            else{
                // Keep the original request token so a delayed retry cannot recreate a deleted receipt.
                $event['adjustment_kind']='cash_handover_deleted';$event['deleted_by']=$actor;$event['deleted_at']=duty_now();
            }
        }
        unset($event);
        $received=csc_cash_received($db,$id);
        $draft['tenders']=csc_cash_tenders($draft['tenders'],$methods,$received+csc_credit_cash($db,$id));
        csc_store_draft($db,$id,$draft,$actor);
        csc_audit($access,$branch,$company,ACTION_UPDATE,['operation'=>$op,'shift_id'=>$id,'receipt_id'=>(int)$receiptId,
            'transaction_date'=>$receiptDate,'old_amount'=>$before,'new_amount'=>$after,'old_receipt'=>$receipt,'old_metadata'=>$metadata,'new_denominations'=>$counts??null,'cash_received'=>$received]);
        $db->commit();json_success($after===null?'Cash receipt deleted.':'Cash receipt updated.',['cash_received'=>$received]);
    }
    if($op==='correct_tender'){
        csc_correct_guard($db,$branch,$shift,$workingDate);
        $draft=csc_saved($db,$id);$methodId=filter_var($input['method_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $rowIndex=filter_var($input['row_index']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        $byId=array_column($methods,null,'id');
        if(!$methodId||$rowIndex===false||!isset($byId[$methodId])||$byId[$methodId]['code']==='CASH')csc_bad('Invalid payment entry.');
        $rows=$draft['tender_details'][$methodId]??[];$before=$rows[$rowIndex]??null;
        if(!is_array($before))csc_bad('Payment entry no longer exists. Reload.',409);
        // Compare the complete canonical row to guard against index shifts or concurrent edits.
        $previous=$input['previous']??null;if(!is_array($previous)||$previous!=$before)csc_bad('Payment entry changed. Reload.',409);
        $delete=($input['delete']??false)===true;
        if($delete)array_splice($rows,$rowIndex,1);else $rows[$rowIndex]['amount']=csc_num($input['amount']??null,'payment amount',2,false);
        $draft['tender_details'][$methodId]=$rows;
        $draft['tenders'][$methodId]=number_format(erp_calc_sum_amounts(array_column($rows,'amount')),2,'.','');
        $validated=csc_tender_details($db,[$methodId=>$rows],$methods,$branch,$draft['tenders']);
        $draft['tender_details'][$methodId]=$validated[$methodId];
        $draft['tenders']=csc_cash_tenders($draft['tenders'],$methods,csc_cash_total($db,$id));
        csc_store_draft($db,$id,$draft,$actor);
        csc_audit($access,$branch,$company,ACTION_UPDATE,['operation'=>'correct_tender','shift_id'=>$id,'method_id'=>$methodId,'before'=>$before,'after'=>$delete?null:$rows[$rowIndex]]);
        $db->commit();json_success($delete?'Payment entry deleted.':'Payment entry updated.');
    }
    if($op==='correct_entry'){
        csc_correct_guard($db,$branch,$shift,$workingDate);
        $kind=(string)($input['kind']??'');$entry=filter_var($input['entry_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$entry||!in_array($kind,['office_given','advance_returned','cashier_expense','collection','credit_issue','cash_given','lube_line'],true))csc_bad('Invalid entry.');
        $delete=($input['delete']??false)===true;$draft=csc_saved($db,$id);$metadata=null;$before=null;$after=null;
        if(in_array($kind,['office_given','advance_returned','cashier_expense'],true)){
            foreach($draft['adjustments'] as $event){if(($event['adjustment_kind']??'')===$kind&&(int)($event['entry_id']??0)===$entry){$metadata=$event;break;}}
            if(!$metadata)csc_bad('Adjustment not found in this duty.',409);
            csc_correct_day($db,$branch,csc_duty_date($metadata['transaction_date']??substr((string)$metadata['created_at'],0,10)));
            if($kind==='cashier_expense'){
                $q=$db->prepare('SELECT e.*,od.business_date FROM expenses e JOIN operational_days od ON od.id=e.operational_day_id WHERE e.id=? AND e.branch_id=? AND e.employee_shift_id=? AND e.status=1 FOR UPDATE');$q->execute([$entry,$branch,$id]);$before=$q->fetch(PDO::FETCH_ASSOC);
                if(!$before)csc_bad('Expense not found.',409);csc_correct_day($db,$branch,$before['business_date']);
                $allocation=csc_single_allocation($db,'expense_id',$entry,$before['amount']);
                csc_match_amount($before['amount'],$input['previous_amount']??null);
                if($delete){$db->prepare('UPDATE expenses SET status=2 WHERE id=?')->execute([$entry]);$db->prepare('UPDATE payment_allocations SET clearing_status=4 WHERE id=?')->execute([$allocation['id']]);}
                else{$after=csc_num($input['amount']??null,'expense amount',2,false);$db->prepare('UPDATE expenses SET amount=? WHERE id=?')->execute([$after,$entry]);$db->prepare('UPDATE payment_allocations SET amount=? WHERE id=?')->execute([$after,$allocation['id']]);}
            }else{
                $type=$kind==='office_given'?6:7;$q=$db->prepare('SELECT * FROM employee_cash_entries WHERE id=? AND employee_shift_id=? AND entry_type=? FOR UPDATE');$q->execute([$entry,$id,$type]);$before=$q->fetch(PDO::FETCH_ASSOC);
                if(!$before)csc_bad('Adjustment not found.',409);csc_match_amount($before['amount'],$input['previous_amount']??null);
                if($delete)$db->prepare('DELETE FROM employee_cash_entries WHERE id=?')->execute([$entry]);else{$after=csc_num($input['amount']??null,'amount',2,false);$db->prepare('UPDATE employee_cash_entries SET amount=? WHERE id=?')->execute([$after,$entry]);}
            }
            foreach($draft['adjustments'] as &$event){if(($event['adjustment_kind']??'')!==$kind||(int)($event['entry_id']??0)!==$entry)continue;
                if($delete){$event['adjustment_kind']=$kind.'_deleted';$event['deleted_by']=$actor;$event['deleted_at']=duty_now();}else{$event['amount']=$after;$event['updated_by']=$actor;$event['updated_at']=duty_now();}}
            unset($event);csc_store_draft($db,$id,$draft,$actor);
        }elseif($kind==='collection'){
            require_permission('credit-payments.php',ACTION_RECEIVE_PAYMENT);
            $q=$db->prepare('SELECT c.*,od.business_date FROM collections c JOIN operational_days od ON od.id=c.operational_day_id WHERE c.id=? AND c.branch_id=? AND c.employee_shift_id=? AND c.status=1 FOR UPDATE');$q->execute([$entry,$branch,$id]);$before=$q->fetch(PDO::FETCH_ASSOC);
            if(!$before)csc_bad('Credit receipt not found.',409);csc_correct_day($db,$branch,$before['business_date']);
            if($before['indent_issue_id']!==null||$before['temporary_credit_id']!==null)csc_bad('Receipt belongs to a credit slip or temporary credit. Correct the original transaction first.',409);
            $q=$db->prepare('SELECT id FROM collection_allocations WHERE collection_id=? LIMIT 1 FOR UPDATE');$q->execute([$entry]);if($q->fetchColumn())csc_bad('Receipt is allocated to an invoice. Undo the allocation before correction.',409);
            $q=$db->prepare('SELECT id FROM indent_groups WHERE id=? AND branch_id=? FOR UPDATE');$q->execute([$before['indent_group_id'],$branch]);if(!$q->fetchColumn())csc_bad('Credit customer not found.',409);
            $allocation=csc_single_allocation($db,'collection_id',$entry,$before['amount']);csc_match_amount($before['amount'],$input['previous_amount']??null);
            if($delete){$db->prepare('UPDATE collections SET status=2 WHERE id=?')->execute([$entry]);$db->prepare('UPDATE payment_allocations SET clearing_status=4 WHERE id=?')->execute([$allocation['id']]);}
            else{$after=csc_num($input['amount']??null,'receipt amount',2,false);if(!empty($before['denominations_json'])&&$after!==csc_num($before['amount'],'saved amount'))csc_bad('This receipt has counted denominations. Review the payment in Customer Ledger before changing its amount.',409);$db->prepare('UPDATE collections SET amount=? WHERE id=?')->execute([$after,$entry]);$db->prepare('UPDATE payment_allocations SET amount=? WHERE id=?')->execute([$after,$allocation['id']]);}
        }elseif($kind==='credit_issue'){
            require_permission('credit-slips.php',$delete?ACTION_DELETE:ACTION_UPDATE);
            $q=$db->prepare('SELECT ii.*,od.business_date,ic.indent_group_id FROM indent_issues ii JOIN gun_assignments ga ON ga.id=ii.assignment_id JOIN operational_days od ON od.id=ii.operational_day_id JOIN indent_customers ic ON ic.id=ii.indent_customer_id WHERE ii.id=? AND ga.employee_shift_id=? AND od.branch_id=? AND ii.status=1 FOR UPDATE');$q->execute([$entry,$id,$branch]);$before=$q->fetch(PDO::FETCH_ASSOC);
            if(!$before)csc_bad('Credit slip not found.',409);csc_correct_day($db,$branch,$before['business_date']);csc_match_amount($before['quantity'],$input['previous_amount']??null,3);
            $q=$db->prepare('SELECT id FROM sales_invoice_links WHERE indent_issue_id=? LIMIT 1 FOR UPDATE');$q->execute([$entry]);if($q->fetchColumn())csc_bad('Credit slip is linked to an invoice. Correct the invoice first.',409);
            $q=$db->prepare('SELECT id FROM collections WHERE indent_issue_id=? AND status=1 LIMIT 1 FOR UPDATE');$q->execute([$entry]);if($q->fetchColumn())csc_bad('Credit slip has a linked receipt. Correct that receipt first.',409);
            $q=$db->prepare('SELECT credit_limit FROM indent_groups WHERE id=? AND branch_id=? FOR UPDATE');$q->execute([$before['indent_group_id'],$branch]);$limit=$q->fetchColumn();if($limit===false)csc_bad('Credit customer not found.',409);
            if($delete){
                $db->prepare('UPDATE indent_issues SET status=2 WHERE id=?')->execute([$entry]);
                // Cash Given entered on the same slip row goes with the slip.
                if(credit_cash_given_ready($db))$db->prepare('UPDATE credit_cash_given SET status=2 WHERE indent_issue_id=? AND status=1')->execute([$entry]);
            }elseif(is_array($input['edit']??null)){
                // Full correction of a saved credit slip: customer, product, quantity, cash given, vehicle and driver.
                $e=$input['edit'];
                $q=$db->prepare('SELECT ig.id,ig.name,ig.credit_limit,ig.status,ic.status AS customer_status FROM indent_customers ic JOIN indent_groups ig ON ig.id=ic.indent_group_id WHERE ic.id=? AND ig.branch_id=? FOR UPDATE');
                $q->execute([(int)($e['beneficiary_id']??0),$branch]);$who=$q->fetch(PDO::FETCH_ASSOC);
                if(!$who||(int)$who['status']!==1||(int)$who['customer_status']!==1)csc_bad('Select an active branch credit customer.',422);
                $newGroup=(int)$who['id'];$newCustomer=(int)$e['beneficiary_id'];
                $fuel=(int)($e['fuel_type_id']??0);
                $q=$db->prepare('SELECT g.fuel_type_id FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id WHERE ga.id=?');$q->execute([(int)$before['assignment_id']]);$oldFuel=(int)$q->fetchColumn();
                $assignmentId=(int)$before['assignment_id'];$rate=(string)$before['rate'];
                if($fuel<1)csc_bad('Select a product.',422);
                if($fuel!==$oldFuel){
                    $q=$db->prepare('SELECT ga.id FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id WHERE ga.employee_shift_id=? AND g.fuel_type_id=? ORDER BY ga.started_at,ga.id LIMIT 1');$q->execute([$id,$fuel]);$assignmentId=(int)$q->fetchColumn();
                    if(!$assignmentId)csc_bad('No gun of the selected product is assigned to this duty.',409);
                    $q=$db->prepare('SELECT rate FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at<=? ORDER BY effective_at DESC,id DESC LIMIT 1');$q->execute([$branch,$fuel,$before['issued_at']]);$rate=$q->fetchColumn();
                    if($rate===false||(float)$rate<=0)csc_bad('Fuel rate is not configured for the selected product.',409);
                }
                $qty=trim((string)($e['quantity']??''));if(!preg_match('/^\d{1,5}(?:\.\d{1,3})?$/D',$qty)||(float)$qty<=0)csc_bad('Enter a positive quantity with up to 3 decimal places.');
                $qty=number_format((float)$qty,3,'.','');$newCents=erp_calc_amount_cents((float)$qty,(float)$rate);if($newCents<1)csc_bad('Credit slip amount must be positive.');
                if(isset($e['expected_amount'])&&$e['expected_amount']!==''&&abs((float)$e['expected_amount']*100-$newCents)>50.0001)csc_bad('Amount does not match quantity and fuel rate. Review the amount.',409);
                $cash=trim((string)($e['cash_given']??'0'));if($cash==='')$cash='0';if(!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$cash))csc_bad('Enter a valid Cash Given amount (up to 2 decimals).');
                $cashCents=(int)round((float)$cash*100);
                $vehicle=trim((string)($e['vehicle_no']??''));$driver=trim((string)($e['driver_name']??''));
                if(mb_strlen($vehicle)>30)csc_bad('Vehicle number is too long.');if(mb_strlen($driver)>150)csc_bad('Driver name is too long.');
                $cashReady=credit_cash_given_ready($db);$oldCash=null;
                if($cashReady){$q=$db->prepare('SELECT id,amount FROM credit_cash_given WHERE indent_issue_id=? AND status=1 FOR UPDATE');$q->execute([$entry]);$oldCash=$q->fetch(PDO::FETCH_ASSOC)?:null;}
                elseif($cashCents>0)csc_bad('Cash Given is not available. Import the Cash Given SQL migration first.',409);
                // Credit limit: the customer owes fuel plus any Cash Given paid out.
                $oldOwe=erp_calc_amount_cents((float)$before['quantity'],(float)$before['rate'])+($oldCash?(int)round((float)$oldCash['amount']*100):0);
                $newOwe=$newCents+$cashCents;$limit=$who['credit_limit'];
                if((float)$limit>0&&($newGroup!==(int)$before['indent_group_id']||$newOwe>$oldOwe)){
                    $q=$db->prepare('SELECT opening_date,opening_amount,balance_side FROM credit_account_opening_balances WHERE indent_group_id=?');$q->execute([$newGroup]);$opening=$q->fetch(PDO::FETCH_ASSOC);$base=$opening?$opening['opening_date']:null;
                    $balance=$opening?erp_calc_cents((float)$opening['opening_amount'])*((int)$opening['balance_side']===2?-1:1):0;
                    $q=$db->prepare('SELECT COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) FROM indent_issues ii JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN operational_days od ON od.id=ii.operational_day_id WHERE ic.indent_group_id=? AND od.branch_id=? AND ii.status=1 AND ii.id<>?'.($base?' AND od.business_date>?':''));$q->execute($base?[$newGroup,$branch,$entry,$base]:[$newGroup,$branch,$entry]);$balance+=erp_calc_cents((float)$q->fetchColumn());
                    $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM collections WHERE indent_group_id=? AND branch_id=? AND status=1 AND temporary_credit_id IS NULL'.($base?' AND received_at>?':''));$q->execute($base?[$newGroup,$branch,$base.' 23:59:59']:[$newGroup,$branch]);$balance-=erp_calc_cents((float)$q->fetchColumn());
                    if($cashReady){$q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM credit_cash_given WHERE indent_group_id=? AND branch_id=? AND status=1 AND (indent_issue_id IS NULL OR indent_issue_id<>?)');$q->execute([$newGroup,$branch,$entry]);$balance+=erp_calc_cents((float)$q->fetchColumn());}
                    if($balance+$newOwe>erp_calc_cents((float)$limit))csc_bad('Updated credit slip would exceed the customer credit limit.',409);
                }
                $db->prepare('UPDATE indent_issues SET indent_customer_id=?,assignment_id=?,quantity=?,rate=?,vehicle_no=?,driver_name=? WHERE id=? AND status=1')->execute([$newCustomer,$assignmentId,$qty,$rate,$vehicle?:null,$driver?:null,$entry]);
                if($cashReady){
                    if($cashCents>0&&$oldCash)$db->prepare('UPDATE credit_cash_given SET amount=?,indent_group_id=?,indent_customer_id=?,vehicle_no=?,driver_name=? WHERE id=?')->execute([number_format($cashCents/100,2,'.',''),$newGroup,$newCustomer,$vehicle?:null,$driver?:null,(int)$oldCash['id']]);
                    elseif($cashCents>0)$db->prepare('INSERT INTO credit_cash_given (branch_id,operational_day_id,indent_group_id,indent_customer_id,indent_issue_id,employee_shift_id,given_by,reference_no,amount,given_at,status,vehicle_no,driver_name,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,1,?,?,?,?)')->execute([$branch,(int)$before['operational_day_id'],$newGroup,$newCustomer,$entry,$id,(int)$shift['employee_id'],$before['issue_no'],number_format($cashCents/100,2,'.',''),$before['issued_at'],$vehicle?:null,$driver?:null,null,$actor]);
                    elseif($oldCash)$db->prepare('UPDATE credit_cash_given SET status=2 WHERE id=?')->execute([(int)$oldCash['id']]);
                }
                $after=['customer'=>$newCustomer,'fuel_type_id'=>$fuel,'assignment_id'=>$assignmentId,'quantity'=>$qty,'rate'=>$rate,'amount_cents'=>$newCents,'cash_given'=>number_format($cashCents/100,2,'.',''),'vehicle_no'=>$vehicle,'driver_name'=>$driver,'old_cash'=>$oldCash];
            }else{
                $after=csc_num($input['amount']??null,'credit quantity',3,false);if((float)$after>9999999999999.999)csc_bad('Credit quantity exceeds allowed maximum.');
                if((float)$after>(float)$before['quantity']&&(float)$limit>0){
                    $group=(int)$before['indent_group_id'];$q=$db->prepare('SELECT opening_date,opening_amount,balance_side FROM credit_account_opening_balances WHERE indent_group_id=?');$q->execute([$group]);$opening=$q->fetch(PDO::FETCH_ASSOC);$base=$opening?$opening['opening_date']:null;
                    $balance=$opening?erp_calc_cents((float)$opening['opening_amount'])*((int)$opening['balance_side']===2?-1:1):0;
                    $q=$db->prepare('SELECT COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) FROM indent_issues ii JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN operational_days od ON od.id=ii.operational_day_id WHERE ic.indent_group_id=? AND od.branch_id=? AND ii.status=1'.($base?' AND od.business_date>?':''));$q->execute($base?[$group,$branch,$base]:[$group,$branch]);$balance+=erp_calc_cents((float)$q->fetchColumn());
                    $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM collections WHERE indent_group_id=? AND branch_id=? AND status=1 AND temporary_credit_id IS NULL'.($base?' AND received_at>?':''));$q->execute($base?[$group,$branch,$base.' 23:59:59']:[$group,$branch]);$balance-=erp_calc_cents((float)$q->fetchColumn());
                    if(!$base||$before['business_date']>$base)$balance+=erp_calc_amount_cents((float)$after,(float)$before['rate'])-erp_calc_amount_cents((float)$before['quantity'],(float)$before['rate']);
                    if($balance>erp_calc_cents((float)$limit))csc_bad('Updated credit slip would exceed the customer credit limit.',409);
                }
                if(erp_calc_amount_cents((float)$after,(float)$before['rate'])<1)csc_bad('Credit slip amount must be positive.');
                $db->prepare('UPDATE indent_issues SET quantity=? WHERE id=?')->execute([$after,$entry]);
            }
        }elseif($kind==='cash_given'){
            // A row that carried only Cash Given (cash paid out to the customer, no fuel).
            require_permission('credit-slips.php',$delete?ACTION_DELETE:ACTION_UPDATE);
            if(!credit_cash_given_ready($db))csc_bad('Cash Given entry not found.',409);
            $q=$db->prepare('SELECT cg.*,od.business_date FROM credit_cash_given cg JOIN operational_days od ON od.id=cg.operational_day_id WHERE cg.id=? AND cg.branch_id=? AND cg.employee_shift_id=? AND cg.status=1 FOR UPDATE');$q->execute([$entry,$branch,$id]);$before=$q->fetch(PDO::FETCH_ASSOC);
            if(!$before)csc_bad('Cash Given entry not found.',409);csc_correct_day($db,$branch,$before['business_date']);csc_match_amount($before['amount'],$input['previous_amount']??null);
            if($delete)$db->prepare('UPDATE credit_cash_given SET status=2 WHERE id=?')->execute([$entry]);
            else{$after=csc_num($input['amount']??null,'Cash Given amount',2,false);if((float)$after>9999999999.99)csc_bad('Cash Given exceeds allowed maximum.');$db->prepare('UPDATE credit_cash_given SET amount=? WHERE id=?')->execute([$after,$entry]);}
        }else{
            require_permission('lubes-sales.php',ACTION_UPDATE);
            $q=$db->prepare('SELECT sl.*,s.sale_ref,s.sale_date,s.branch_id FROM lube_sale_lines sl JOIN lube_sales s ON s.id=sl.sale_id WHERE sl.id=? AND s.branch_id=? AND s.employee_shift_id=? FOR UPDATE');$q->execute([$entry,$branch,$id]);$before=$q->fetch(PDO::FETCH_ASSOC);
            if(!$before)csc_bad('Lube sale line not found.',409);csc_correct_day($db,$branch,$before['sale_date']);csc_match_amount($before['selling_rate'],$input['previous_amount']??null);
            if($delete){
                // Restore exactly the original stock quantity; protect subsequent stock movements/cost valuation.
                $q=$db->prepare('SELECT quantity,average_cost FROM lube_location_stock WHERE branch_id=? AND product_id=? AND location_type=2 FOR UPDATE');$q->execute([$branch,$before['product_id']]);$stock=$q->fetch(PDO::FETCH_ASSOC);
                $q=$db->prepare('SELECT * FROM lube_stock_movements WHERE branch_id=? AND product_id=? AND location_type=2 AND movement_type=5 AND reference_no=? FOR UPDATE');$q->execute([$branch,$before['product_id'],$before['sale_ref']]);$movements=$q->fetchAll(PDO::FETCH_ASSOC);
                if(!$stock||count($movements)!==1||abs((float)$movements[0]['quantity_delta']+(float)$before['sold_qty'])>0.0001)csc_bad('Original stock movement cannot be verified. Review inventory first.',409);
                $movement=$movements[0];$q=$db->prepare('SELECT id FROM lube_stock_movements WHERE branch_id=? AND product_id=? AND location_type=2 AND id>? LIMIT 1 FOR UPDATE');$q->execute([$branch,$before['product_id'],$movement['id']]);if($q->fetchColumn()||abs((float)$stock['quantity']-(float)$movement['quantity_after'])>0.0001||abs((float)$stock['average_cost']-(float)$movement['unit_cost'])>0.00005)csc_bad('Later stock movement exists. Correct this sale through an inventory review.',409);
                $qty=erp_calc_stock_after((float)$stock['quantity'],(float)$before['sold_qty']);
                $db->prepare('UPDATE lube_location_stock SET quantity=? WHERE branch_id=? AND product_id=? AND location_type=2')->execute([$qty,$branch,$before['product_id']]);
                $db->prepare('INSERT INTO lube_stock_movements(branch_id,product_id,location_type,movement_date,movement_type,reference_no,quantity_delta,quantity_after,unit_cost,notes,created_by) VALUES(?,?,2,?,5,?,?,?,?,?,?)')->execute([$branch,$before['product_id'],$before['sale_date'],$before['sale_ref'].'-REV-'.$entry,$before['sold_qty'],$qty,$movement['unit_cost'],'Cashier sale line reversal',$actor]);
                $db->prepare('DELETE FROM lube_sale_lines WHERE id=?')->execute([$entry]);
            }else{
                $after=csc_num($input['amount']??null,'selling rate',2,false);if((float)$after>9999999)csc_bad('Selling rate exceeds allowed maximum.');$total=erp_calc_amount_cents((float)$before['sold_qty'],(float)$after)/100;if($total>999999999999.99)csc_bad('Sale amount exceeds allowed maximum.');$taxable=erp_calc_inclusive_taxable($total,(float)$before['gst_rate']);
                $db->prepare('UPDATE lube_sale_lines SET selling_rate=?,taxable=?,gst_amount=?,line_total=? WHERE id=?')->execute([$after,$taxable,round($total-$taxable,2),$total,$entry]);
            }
            // Retain empty headers for idempotency/audit; their financial value is zero.
            $q=$db->prepare('SELECT COALESCE(SUM(taxable),0),COALESCE(SUM(gst_amount),0),COALESCE(SUM(line_total),0) FROM lube_sale_lines WHERE sale_id=?');$q->execute([$before['sale_id']]);$totals=$q->fetch(PDO::FETCH_NUM);
            $db->prepare('UPDATE lube_sales SET taxable=?,gst_amount=?,grand_total=? WHERE id=?')->execute([...$totals,$before['sale_id']]);
        }
        csc_audit($access,$branch,$company,ACTION_UPDATE,['operation'=>'correct_entry','kind'=>$kind,'shift_id'=>$id,'entry_id'=>$entry,'before'=>$before,'metadata'=>$metadata,'after_value'=>$after,'deleted'=>$delete]);
        $db->commit();json_success($delete?'Entry deleted/reversed.':'Entry updated.');
    }
    if($op==='save_draft'){
        $input=csc_header_closing_input($shift,$workingDate,$input);
        $draftDate=$input['closing_date'];csc_require_working_date($shift,$draftDate);
        $draftEnd=$draftDate.' '.$input['closing_time'];
        // Draft readings can be saved before scheduled closing; final posting cannot.
        $guns=csc_guns($db,$id,$branch,$draftEnd<=duty_now()?$draftEnd:null);[$readings,$tenders,$note]=csc_inputs($input['readings']??[],$input['tenders']??[],$input['notes']??'',$guns,$methods);
        $tenders=csc_cash_tenders($tenders,$methods,csc_cash_total($db,$id));
        $draft=csc_saved($db,$id);$draft['readings']=$readings;$draft['tenders']=$tenders;$draft['notes']=$note;
        if(!empty($input['closing_date'])){$draft['closing_date']=$draftDate;$draft['closing_time']=$input['closing_time']??'';if($draft['closing_date']<$shift['business_date'])csc_bad('Closing date cannot be before duty date.');/* canonical period already validated above; future end is allowed for drafts only */;}
        $draft['tender_details']=csc_tender_details($db,$input['tender_details']??$draft['tender_details']??[],$methods,$branch,$tenders);
        csc_store_draft($db,$id,$draft,$actor);$db->commit();json_success('Closing draft saved.');
    }
    if($op==='add_adjustment' || $op==='add_adjustments_batch'){
        // This uses existing financial tables. Each group is atomic and idempotent.
        $entries=$op==='add_adjustment'?[$input]:($input['entries']??null);
        if(!is_array($entries)||count($entries)<1||count($entries)>20)csc_bad('Submit 1 to 20 entries at a time.');
        $methodsById=array_column($methods,null,'id');
        $draft=csc_saved($db,$id);
        $existing=[];
        foreach($draft['adjustments'] as $old)if(is_array($old)&&isset($old['token']))$existing[(string)$old['token']]=true;
        $used=[];$prepared=[];
        $typesStmt=$db->prepare("SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='office_expense_types_v1' LIMIT 1");
        $typesStmt->execute([$branch]);$typesJson=$typesStmt->fetchColumn();
        $typesData=is_string($typesJson)?json_decode($typesJson,true):null;$types=[];
        if(is_array($typesData)&&is_array($typesData['types']??null))foreach($typesData['types'] as $type){
            if(is_array($type)&&isset($type['id'],$type['name']))$types[(int)$type['id']]=trim((string)$type['name']);
        }
        foreach($entries as $entry){
            if(!is_array($entry))csc_bad('Invalid transaction row.');
            $kind=(string)($entry['kind']??'');
            if(!in_array($kind,['office_given','cashier_expense','advance_returned','cash_handover'],true))csc_bad('Invalid entry type.');
            $amount=csc_num($entry['amount']??'','amount',2,false);
            $token=(string)($entry['request_token']??'');
            if(!preg_match('/^[a-f0-9]{32}$/D',$token))csc_bad('Invalid transaction token.');
            if(isset($used[$token]))csc_bad('Duplicate transaction token in this request.');$used[$token]=true;
            if(isset($existing[$token]))continue; // original entry already committed
            $note=trim((string)($entry['notes']??''));if(mb_strlen($note)>255)csc_bad('Notes must be 255 characters or less.');
            $ref=trim((string)($entry['reference_no']??''));if(mb_strlen($ref)>100)csc_bad('Reference must be 100 characters or less.');
            $pm=(int)($entry['payment_method_id']??0);
            if(!isset($methodsById[$pm]))csc_bad('Select a configured payment method.');
            if($methodsById[$pm]['requires_reference'] && $ref==='')csc_bad('Payment reference is required.');
            $receiver=null;
            if($kind==='cash_handover'){
                if($methodsById[$pm]['code']!=='CASH')csc_bad('Cash received by office requires the Cash payment method.');
                // Receiver is no longer mandatory; legacy clients may still supply a valid receiver.
                if(isset($entry['received_by']) && $entry['received_by']!==''){
                    $receiver=(int)$entry['received_by'];
                    $q=$db->prepare('SELECT id FROM employees WHERE id=? AND branch_id=? AND status=1 AND staff_type IN (1,2,3) AND id<>?');
                    $q->execute([$receiver,$branch,(int)$shift['employee_id']]);
                    if(!$q->fetchColumn())csc_bad('Select a valid receiving employee.');
                }
            }
            $transactionDate=csc_adjustment_date($shift,$workingDate,$entry['transaction_date']??null);
            csc_correct_guard($db,$branch,$shift,$workingDate);
            csc_correct_day($db,$branch,$transactionDate);
            $typeName=null;
            if($kind==='cashier_expense'){
                $typeId=filter_var($entry['expense_type_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if($typeId===false || !isset($types[(int)$typeId]))csc_bad('Select a valid expense type from the Office Expenses master.');
                $typeName=$types[(int)$typeId];
                if($typeName==='' || mb_strlen($typeName)>120)csc_bad('Invalid saved expense category.');
            }
            $counts=erp_calc_cash_denominations($entry['denominations']??null,$amount);
            if($counts!==null&&$kind!=='cash_handover')csc_bad('Denominations are supported only for cash receipts.');
            $prepared[]=['denominations'=>$counts,'kind'=>$kind,'amount'=>$amount,'token'=>$token,'note'=>$note,'ref'=>$ref,'payment_method_id'=>$pm,'received_by'=>$receiver,'transaction_date'=>$transactionDate,'expense_type'=>$typeName];
        }
        $insertExpense=$db->prepare('INSERT INTO expenses(branch_id,operational_day_id,expense_date,description,amount,status,employee_shift_id) VALUES(?,?,?,?,?,1,?)');
        $insertPay=$db->prepare('INSERT INTO payment_allocations(expense_id,payment_method_id,amount,reference_no,reference_date,clearing_status) VALUES(?,?,?,?,?,2)');
        $insertCash=$db->prepare('INSERT INTO employee_cash_entries(employee_shift_id,entry_type,amount,recorded_at,received_by,denominations_json) VALUES(?,?,?,?,?,?)');
        foreach($prepared as $row){
            if($row['kind']==='cashier_expense'){
                $description=$row['expense_type'].($row['note']!==''?' – '.$row['note']:'');
                if(mb_strlen($description)>255)csc_bad('Expense description exceeds 255 characters.');
                $dayId=csc_adjustment_day_id($db,$branch,$row['transaction_date']);
                $insertExpense->execute([$branch,$dayId,csc_adjustment_stamp($shift,$row['transaction_date']),$description,$row['amount'],$id]);
                $entryId=(int)$db->lastInsertId();
                $insertPay->execute([$entryId,$row['payment_method_id'],$row['amount'],$row['ref']?:null,$row['transaction_date']]);
            }else{
                $type=['office_given'=>6,'advance_returned'=>7,'cash_handover'=>2][$row['kind']];
                $insertCash->execute([$id,$type,$row['amount'],csc_adjustment_stamp($shift,$row['transaction_date']),$row['received_by'],$row['denominations']===null?null:json_encode($row['denominations'],JSON_THROW_ON_ERROR)]);$entryId=(int)$db->lastInsertId();
            }
            $draft['adjustments'][]=['token'=>$row['token'],'adjustment_kind'=>$row['kind'],'entry_id'=>$entryId,'amount'=>$row['amount'],
                'payment_method_id'=>$row['payment_method_id'],'reference_no'=>$row['ref'],'notes'=>$row['note'],
                'transaction_date'=>$row['transaction_date'],'expense_type'=>$row['expense_type'],
                'created_by'=>$actor,'created_at'=>duty_now()];
        }
        if($prepared){
            $draft['tenders']=csc_cash_tenders($draft['tenders'],$methods,csc_cash_total($db,$id));
            csc_store_draft($db,$id,$draft,$actor);
            csc_audit($access,$branch,$company,ACTION_UPDATE,['operation'=>'shift_adjustments','shift_id'=>$id,'count'=>count($prepared),
                'types'=>array_column($prepared,'kind'),'transaction_dates'=>array_column($prepared,'transaction_date'),'entered_at'=>duty_now(),'denominations'=>array_column($prepared,'denominations')]);
        }
        $db->commit();json_success($prepared?count($prepared).' shift entry/entries saved.':'Entries were already saved (safe retry).',['saved'=>count($prepared)]);
    }
    if($op==='link_source'){
        $kind=(string)($input['kind']??'');$sourceId=filter_var($input['source_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$sourceId||!in_array($kind,['collection','lube_sale'],true))csc_bad('Invalid source transaction.');
        if($kind==='collection'){
            $linkEnd=(string)($shift['shift_end_at']??'');if($linkEnd==='')csc_bad('Confirm the duty Working Date and shift before linking a collection.',409);
            $q=$db->prepare('SELECT c.id,c.employee_shift_id FROM collections c JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id WHERE c.id=? AND c.branch_id=? AND c.received_by=? AND c.status IN (1,3) AND od.business_date BETWEEN ? AND ? FOR UPDATE');
            $q->execute([$sourceId,$branch,(int)$shift['employee_id'],$shift['business_date'],substr($linkEnd,0,10)]);
            $table='collections';
        }else{
            $linkEnd=(string)($shift['shift_end_at']??'');if($linkEnd==='')csc_bad('Confirm the duty Working Date and shift before linking a lube sale.',409);
            $q=$db->prepare('SELECT id,employee_shift_id FROM lube_sales WHERE id=? AND branch_id=? AND created_by=? AND sale_date BETWEEN ? AND ? FOR UPDATE');
            $q->execute([$sourceId,$branch,$actor,$shift['business_date'],substr($linkEnd,0,10)]);$table='lube_sales';
        }
        $source=$q->fetch(PDO::FETCH_ASSOC);if(!$source)csc_bad(ucfirst(str_replace('_',' ',$kind)).' #'.$sourceId.' is not eligible for duty #'.$id.' ('.$shift['business_date'].'). Check its branch, Working Date, cashier or source ownership and posting status.',409);
        if($source['employee_shift_id']!==null){
            if((int)$source['employee_shift_id']!==$id)csc_bad('Transaction already belongs to another shift.',409);
            $db->commit();json_success('Transaction already linked.');
        }
        $q=$db->prepare('UPDATE '.$table.' SET employee_shift_id=? WHERE id=? AND employee_shift_id IS NULL');$q->execute([$id,$sourceId]);
        if($q->rowCount()!==1)csc_bad('Transaction changed. Reload and retry.',409);
        csc_audit($access,$branch,$company,ACTION_UPDATE,['operation'=>'link_shift_transaction','shift_id'=>$id,'kind'=>$kind,'source_id'=>$sourceId]);
        $db->commit();json_success('Transaction linked to this duty.');
    }
    if($op==='finalize'){
        $input=csc_header_closing_input($shift,$workingDate,$input);
        // Early end on the Working Date is allowed (emergency handover); the closing date may be the shift's own configured end date (e.g. past midnight), but never beyond it.
        $closingDate=csc_duty_date($input['closing_date']??substr((string)($shift['shift_end_at']??$shift['started_at']),0,10),substr((string)($shift['shift_end_at']??$shift['business_date']),0,10));
        csc_require_working_date($shift,$closingDate);
        $endStamp=csc_closing_stamp($closingDate,$input,$shift);
        $lockDays=$db->prepare('SELECT business_date FROM operational_days WHERE branch_id=? AND business_date BETWEEN ? AND ? AND status<>1 LIMIT 1 FOR UPDATE');
        $lockDays->execute([$branch,$shift['business_date'],$closingDate]);if($lockDays->fetchColumn())csc_bad('A business day within the duty period is locked. Reopen it before closing.',409);
        $guns=csc_guns($db,$id,$branch,$endStamp);if(!$guns)csc_bad('No assigned guns.');
        csc_check_end_activity($db,$branch,$shift,$endStamp);
        foreach($guns as $gun)if(!$gun['active'])csc_bad('One gun is already handed over. Refresh.',409);
        [$readings,$tenders,$note]=csc_inputs($input['readings']??[],$input['tenders']??[],$input['notes']??'',$guns,$methods);
        $fuel=csc_fuel($guns,$readings,true);if($fuel['errors'])csc_bad(implode(' ',$fuel['errors']),409);
        csc_check_period_and_meters($db,$branch,$shift,$endStamp,$readings);
        foreach($fuel['rows'] as $line)$readings[$line['assignment_id']]['testing_allocations']=$line['testing_allocations'];
        $shift['branch_id']=$branch;$money=csc_finances($db,$shift,$guns);
        csc_check_adjustment_dates($money,$shift,$closingDate);
        csc_correct_guard($db,$branch,$shift,$closingDate);
        $expected=erp_calc_cashier_expected((float)$fuel['total'],$money);
        if($expected<-0.01)csc_bad('Accountable amount is negative. Check transaction links and readings.',409);
        $tenders=csc_cash_tenders($tenders,$methods,$money['cash_handovers']+$money['credit_cash']);
        $manualTenders=$tenders;$tenders=csc_add_credit($tenders,$money);
        if(!$tenders)csc_bad('Enter the actual amounts received per payment method.');
        $declared=erp_calc_cashier_declared($tenders);
        $difference=erp_calc_cashier_difference($declared,$expected);
        if(abs($difference)>0.009 && ($input['confirm_difference']??false)!==true)csc_bad('Shortage or excess needs explicit confirmation.',409);
        $last=$db->prepare('SELECT meter_value FROM gun_readings WHERE assignment_id=? AND reading_type=4 ORDER BY read_at DESC,id DESC LIMIT 1');
        $update=$db->prepare('UPDATE gun_assignments SET closing_meter_value=?,ended_at=?,status=2 WHERE id=? AND status=1 AND ended_at IS NULL');
        foreach($guns as $gun){
            $value=$readings[$gun['assignment_id']]['closing'];$last->execute([$gun['assignment_id']]);$boundary=$last->fetchColumn();
            if($boundary!==false && (float)$value+0.00001<(float)$boundary)csc_bad($gun['name'].' closing is below the latest rate-change reading.',409);
            $update->execute([$value,$endStamp,$gun['assignment_id']]);if($update->rowCount()!==1)csc_bad('Gun assignment changed. Refresh.',409);
        }
        $end=$db->prepare('UPDATE employee_shifts SET status=2,ended_at=? WHERE id=? AND status=1 AND ended_at IS NULL');$end->execute([$endStamp,$id]);
        if($end->rowCount()!==1)csc_bad('Shift changed. Refresh.',409);
        $draft=csc_saved($db,$id);$draft['readings']=$readings;$draft['tenders']=$tenders;$draft['notes']=$note;
        $draft['tender_details']=csc_tender_details($db,$input['tender_details']??$draft['tender_details']??[],$methods,$branch,$manualTenders);
        $draft['closing_date']=$closingDate;$draft['closing_time']=substr($endStamp,11,8);$draft['actual_ended_at']=$endStamp;
        $draft['summary']=['fuel'=>$fuel,'financial'=>$money,'expected'=>$expected,'declared'=>$declared,'difference'=>$difference];
        csc_store_draft($db,$id,$draft,$actor);
        $byId=array_column($methods,null,'id');
        $insert=$db->prepare('INSERT INTO employee_cash_entries(employee_shift_id,entry_type,amount,recorded_at,received_by) VALUES(?,?,?,?,NULL)');
        foreach($tenders as $methodId=>$amount){if((float)$amount<=0)continue;
            $code=$byId[$methodId]['code']??'OTHER';$entryType=match($code){'CASH'=>1,'UPI'=>3,'CARD'=>4,default=>5};
            $insert->execute([$id,$entryType,$amount,$endStamp]);
        }
        $q=$db->prepare('UPDATE cashier_shift_closings SET status=2,closing_json=?,expected_amount=?,declared_amount=?,difference_amount=?,notes=?,closed_by=?,closed_at=NOW(),updated_by=? WHERE shift_id=? AND status=1');
        $q->execute([json_encode($draft,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$expected,$declared,$difference,$note,$actor,$actor,$id]);
        if($q->rowCount()!==1)csc_bad('Closing was already submitted.',409);
        csc_audit($access,$branch,$company,ACTION_FINALIZE,['operation'=>'reconciled_close','shift_id'=>$id,'actual_ended_at'=>$endStamp,'entered_at'=>duty_now(),'expected'=>$expected,'declared'=>$declared,'difference'=>$difference]);
        $db->commit();json_success('Cashier shift reconciled and closed.',['expected'=>$expected,'declared'=>$declared,'difference'=>$difference]);
    }
    csc_bad('Unknown operation.');

}catch(Throwable $e){if(isset($db)&&$db instanceof PDO&&$db->inTransaction())$db->rollBack();
    if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<600)json_error($e->getMessage(),(int)$e->getCode(),$GLOBALS['csc_err_extra']??[]);
    if($e instanceof RuntimeException && strpos($e->getMessage(),'Invalid encrypted reference')===0)json_error('Invalid or missing reference.',422);
    $ticket=bin2hex(random_bytes(6));error_log('[Shift closing '.$ticket.'] '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());json_error('Shift closing server error (api/cashier-shift-closing.php). Reference: '.$ticket.'. Contact support with this reference.',500);
}
