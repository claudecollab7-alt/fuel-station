<?php
/** Fuel Station ERP | Credits Sales > Credit Slips, phases 1-3. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';
/** Local duty-period helpers using the existing working date and shift master. */
function duty_shift_end_sql(string $alias='es'): string {
    if(!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D',$alias)) throw new InvalidArgumentException('Invalid SQL alias');
    $end='TIMESTAMP(DATE_ADD(dp_od.business_date, INTERVAL (dp_ws.end_time <= dp_ws.start_time) DAY), dp_ws.end_time)';
    return '(SELECT '.$end.' FROM operational_days dp_od JOIN work_shifts dp_ws ON dp_ws.id='.$alias.'.work_shift_id AND dp_ws.branch_id=dp_od.branch_id WHERE dp_od.id='.$alias.'.operational_day_id AND dp_ws.start_time IS NOT NULL AND dp_ws.end_time IS NOT NULL AND dp_ws.end_time<>dp_ws.start_time AND '.$end.' > '.$alias.'.started_at AND DATE('.$alias.'.started_at)=dp_od.business_date)';
}

function cs_fail(string $message, int $http = 422): never { throw new RuntimeException($message, $http); }
function cs_today(): string { return (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d'); }
function cs_now(): string { return (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s'); }
function cs_valid_date(mixed $v): string {
    if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v)) cs_fail('Enter a valid date.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    if (!$d || $d->format('Y-m-d')!==$v || $v<'2020-01-01' || $v>cs_today()) cs_fail('Date must be valid and cannot be in the future.');
    return $v;
}
function cs_dec(mixed $v, string $label, int $precision, int $maxWhole, bool $allowZero = false): int {
    if (!is_string($v) && !is_int($v) && !is_float($v)) cs_fail('Enter valid '.$label.'.');
    $raw=trim((string)$v);
    if (!preg_match('/^(?:0|[1-9]\d{0,8})(?:\.\d{1,'.$precision.'})?$/D',$raw)) cs_fail($label.' has an invalid number format.');
    [$whole,$frac]=array_pad(explode('.',$raw,2),2,'');
    if ((int)$whole > $maxWhole) cs_fail($label.' is too large.');
    $scale=10**$precision;
    $n=((int)$whole*$scale)+(int)str_pad($frac,$precision,'0');
    if ((!$allowZero && $n<1) || ($allowZero && $n<0)) cs_fail($label.' must be '.($allowZero?'zero or greater':'greater than zero').'.');
    return $n;
}
function cs_fmt(int $scaled, int $digits): string { return sprintf('%d.%0'.$digits.'d',intdiv($scaled,10**$digits),$scaled%(10**$digits)); }
function cs_str(mixed $v, string $label, int $limit): string {
    if (!is_string($v)) cs_fail('Invalid '.$label.'.');
    $v=trim($v);
    if (mb_strlen($v,'UTF-8')>$limit) cs_fail($label.' must be at most '.$limit.' characters.');
    return $v;
}
function cs_id(mixed $v, string $label): int {
    if (!is_scalar($v) || !ctype_digit((string)$v) || (int)$v<1) cs_fail('Select a valid '.$label.'.');
    return (int)$v;
}
function cs_scope(PDO $db,array $user,bool $lock=false): array {
    if ((int)($user['role_type']??0)===2) cs_fail('Select a business branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if ($branch<1) cs_fail('No branch is assigned to this login.',403);
    $s=$db->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1'.($lock?' FOR UPDATE':''));
    $s->execute([$branch]);$r=$s->fetch(PDO::FETCH_ASSOC);
    if (!$r) cs_fail('Branch or company is inactive.',403);
    return [(int)$r['id'],(int)$r['company_id']];
}
function cs_column(PDO $db,string $table,string $column): bool {
    static $cache=[];$key=$table.'.'.$column;
    if (!array_key_exists($key,$cache)) {
        $q=$db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
        $q->execute([$table,$column]);$cache[$key]=(int)$q->fetchColumn()===1;
    }
    return $cache[$key];
}
function cs_verify(PDO $db): void {
    foreach(['vehicle_no','driver_name','notes','is_personal'] as $col) if(!cs_column($db,'indent_issues',$col)) cs_fail('Import sql/2026_11_17_credit_slips_phase_1_3.sql before using Credit Slips.',409);
    if (!cs_column($db,'collections','indent_issue_id')) cs_fail('Credit Slips collection link migration is missing.',409);
}
function cs_business_stamp(string $date): string {return $date===cs_today()?cs_now():$date.' 23:59:59';}
/** Resolve the closing-page duty; do not accept an arbitrary cashier or another branch. */
function cs_closing_context(PDO $db,int $branch,string $date,string $ref,bool $write=false): array {
    require_permission(DUTY_MENU_HEADER,ACTION_VIEW); // closing-page access; slip create/update/delete is checked on credit-slips.php
    $id=decryptReference($ref,'employee-shift');
    $q=$db->prepare('SELECT es.id,es.employee_id,es.started_at,es.ended_at,'.duty_shift_end_sql('es').' AS shift_end_at,es.status,es.operational_day_id,od.business_date,od.status AS day_status FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id WHERE es.id=? AND od.branch_id=?'.($write?' FOR UPDATE':''));
    $q->execute([$id,$branch]);$d=$q->fetch(PDO::FETCH_ASSOC);
    if(!$d||(int)$d['status']!==1||$d['ended_at']!==null||(int)$d['day_status']!==1)cs_fail('Select an open cashier duty in this branch.',409);
    if($d['shift_end_at']!==null && $date>substr($d['shift_end_at'],0,10))cs_fail('Selected Working Date '.$date.' is after duty #'.$id.' configured shift closing '.$d['shift_end_at'].'. Correct the duty period first.',409);
    if($date<max($d['business_date'],substr($d['started_at'],0,10)))cs_fail('Working Date cannot be before the duty starts.',409);
    $q=$db->prepare('SELECT od.id FROM operational_days od LEFT JOIN day_closings dc ON dc.operational_day_id=od.id AND dc.status=1 WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND (od.status<>1 OR dc.id IS NOT NULL) LIMIT 1'.($write?' FOR UPDATE':''));
    $q->execute([$branch,$d['business_date'],$date]);if($q->fetchColumn())cs_fail('A business day within this duty is locked.',409);
    $q=$db->prepare('SELECT status FROM cashier_shift_closings WHERE shift_id=?'.($write?' FOR UPDATE':''));$q->execute([$id]);if((int)$q->fetchColumn()===2)cs_fail('This duty is already finalized.',409);
    return $d;
}
/** A date-only slip is safe only if one price applies throughout its possible time interval. */
function cs_closing_rate(PDO $db,int $branch,int $fuel,string $from,string $at): ?string {
    $q=$db->prepare('SELECT rate FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at<=? ORDER BY effective_at DESC,id DESC LIMIT 1');
    $q->execute([$branch,$fuel,$from]);$start=$q->fetchColumn();
    $q=$db->prepare('SELECT DISTINCT rate FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at>? AND effective_at<=?');$q->execute([$branch,$fuel,$from,$at]);
    $rates=$q->fetchAll(PDO::FETCH_COLUMN);if($start!==false)$rates[]=$start;
    $rates=array_unique(array_map(static fn($v)=>number_format((float)$v,3,'.',''),$rates));
    if(count($rates)>1)cs_fail('Multiple rates apply to this gun on the selected date. Use a verified time-specific credit slip entry.',409);
    if(!$rates)return null; // A single configured rate on this business date also supports delayed daily-rate entry.
    $rate=reset($rates);return (float)$rate>0?$rate:null;
}
function cs_options(PDO $db,int $branch,int $company,?string $date=null,?array $duty=null): array {
    $date=cs_valid_date($date??cs_today());
    $q=$db->prepare('SELECT id,name,status,credit_limit FROM indent_groups WHERE branch_id=? ORDER BY name,id');$q->execute([$branch]);$groups=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT ic.id,ic.name,ic.vehicle_no,ic.indent_group_id,ig.name AS group_name,ic.status
      FROM indent_customers ic JOIN indent_groups ig ON ig.id=ic.indent_group_id WHERE ig.branch_id=? ORDER BY ig.name,ic.name,ic.id');$q->execute([$branch]);$beneficiaries=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT ft.id,ft.name FROM fuel_types ft WHERE ft.company_id=? AND ft.status=1 ORDER BY ft.id');$q->execute([$company]);$fuels=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT ga.id,ga.gun_id,ga.started_at,'.duty_shift_end_sql('es').' AS shift_end_at,es.employee_id,e.name AS employee_name,g.gun_code,g.fuel_type_id
       FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id
       JOIN operational_days od ON od.id=es.operational_day_id
       JOIN employees e ON e.id=es.employee_id
       JOIN fuel_guns g ON g.id=ga.gun_id
       WHERE od.branch_id=? AND g.branch_id=? AND '.($duty?'es.id=?':'od.business_date=?').' AND od.status=1
       AND es.status=1 AND es.ended_at IS NULL AND ga.status=1 AND ga.ended_at IS NULL AND g.status=1
       ORDER BY g.gun_code,ga.id');$q->execute([$branch,$branch,$duty?(int)$duty['id']:$date]);$assignments=$q->fetchAll(PDO::FETCH_ASSOC);
    if($duty){$at=cs_business_stamp($date);if($duty['shift_end_at']!==null)$at=min($at,$duty['shift_end_at']);$assignments=array_values(array_filter($assignments,static fn($a)=>$a['started_at']<=$at));foreach($assignments as &$a){$a['rate']=null;$a['rate_warning']='';try{$a['rate']=cs_closing_rate($db,$branch,(int)$a['fuel_type_id'],max($date.' 00:00:00',$a['started_at'],$duty['started_at']),$at);if($a['rate']===null)$a['rate_warning']='No verified fuel rate for this date.';}catch(RuntimeException $e){if($e->getCode()!==409)throw $e;$a['rate_warning']=$e->getMessage();}}unset($a);}
    $q=$db->prepare('SELECT fp.fuel_type_id,fp.rate,fp.effective_at FROM fuel_prices fp
       JOIN (SELECT fuel_type_id, MAX(effective_at) AS effective_at FROM fuel_prices
             WHERE branch_id=? AND effective_at<=? GROUP BY fuel_type_id) x
         ON x.fuel_type_id=fp.fuel_type_id AND x.effective_at=fp.effective_at
       WHERE fp.branch_id=? ORDER BY fp.id DESC');
    $q->execute([$branch,cs_business_stamp($date),$branch]);$prices=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $p){$id=(int)$p['fuel_type_id'];if(!isset($prices[$id]))$prices[$id]=(string)$p['rate'];}
    $dayQ=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=?');$dayQ->execute([$branch,$date]);$day=$dayQ->fetch(PDO::FETCH_ASSOC);
    return ['groups'=>$groups,'beneficiaries'=>$beneficiaries,'fuels'=>$fuels,'assignments'=>$assignments,'rates'=>$prices,
       'business_date'=>$date,'day_open'=>($day && (int)$day['status']===1)];
}
function cs_list(PDO $db,int $branch,array $input): array {
    $from=cs_valid_date($input['from']??cs_today());$to=cs_valid_date($input['to']??cs_today());
    if ($from>$to) cs_fail('Start date cannot exceed end date.');
    $group=isset($input['group_id'])&&$input['group_id']!==''?cs_id($input['group_id'],'customer'):0;
    $fuel=isset($input['fuel_type_id'])&&$input['fuel_type_id']!==''?cs_id($input['fuel_type_id'],'fuel'):0;
    $personal=(string)($input['personal']??'') ; if(!in_array($personal,['','0','1'],true))cs_fail('Invalid personal filter.');
    $where=' WHERE od.branch_id=? AND ig.branch_id=? AND od.business_date>=? AND od.business_date<=?';
    $params=[$branch,$branch,$from,$to];
    if ($group){$where.=' AND ig.id=?';$params[]=$group;}
    if ($fuel){$where.=' AND g.fuel_type_id=?';$params[]=$fuel;}
    if ($personal!==''){$where.=' AND ii.is_personal=?';$params[]=(int)$personal;}
    $fromSql=' FROM indent_issues ii
      JOIN operational_days od ON od.id=ii.operational_day_id
      JOIN indent_customers ic ON ic.id=ii.indent_customer_id
      JOIN indent_groups ig ON ig.id=ic.indent_group_id
      JOIN gun_assignments ga ON ga.id=ii.assignment_id
      JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=od.branch_id
      JOIN fuel_types ft ON ft.id=g.fuel_type_id
      JOIN employee_shifts es ON es.id=ga.employee_shift_id
      JOIN employees e ON e.id=es.employee_id'.$where;
    $summaryQ=$db->prepare('SELECT COUNT(*) AS total,
       COALESCE(SUM(CASE WHEN ii.status=1 THEN 1 ELSE 0 END),0) AS posted,
       COALESCE(SUM(CASE WHEN ii.status=2 THEN 1 ELSE 0 END),0) AS cancelled,
       COALESCE(SUM(CASE WHEN ii.status=1 THEN ii.quantity ELSE 0 END),0) AS litres,
       COALESCE(SUM(CASE WHEN ii.status=1 THEN ROUND(ii.quantity*ii.rate,2) ELSE 0 END),0) AS amount'.$fromSql);
    $summaryQ->execute($params);$summary=$summaryQ->fetch(PDO::FETCH_ASSOC)?:[];
    $q=$db->prepare('SELECT ii.id,ii.issue_no,ii.issued_at,ii.quantity,ii.rate,ROUND(ii.quantity*ii.rate,2) AS amount,
       ii.status,ii.vehicle_no,ii.driver_name,ii.notes,ii.is_personal,
       ig.id AS group_id,ig.name AS customer_name,ic.name AS beneficiary_name,
       ft.name AS fuel_name,ft.id AS fuel_type_id,g.gun_code,e.name AS cashier_name,
       '.(credit_cash_given_ready($db)?'COALESCE((SELECT SUM(cg.amount) FROM credit_cash_given cg WHERE cg.indent_issue_id=ii.id AND cg.status=1),0)':'0').' AS cash_given,
       COALESCE((SELECT SUM(c.amount) FROM collections c
          WHERE c.indent_issue_id=ii.id AND c.status=1),0) AS received_amount'.$fromSql.
       ' ORDER BY ii.issued_at DESC,ii.id DESC LIMIT 5000');
    $q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        $row['group_ref'] = encryptReference('credit-customer', (int) $row['group_id']);
    }
    unset($row);
    return ['summary'=>$summary,'rows'=>$rows,'truncated'=>(int)($summary['total']??0)>count($rows),'from'=>$from,'to'=>$to];
}
function cs_account_balance(PDO $db,int $branch,int $group): int {
    // Credit Customers uses posted slip debits minus posted collections; match that rule.
    // If a brought-forward baseline exists, do not count earlier transactions twice.
    $openingDate=null;$openingCents=0;
    $exists=$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='credit_account_opening_balances'");
    if((int)$exists->fetchColumn()===1){
        $q=$db->prepare('SELECT opening_date,opening_amount,balance_side FROM credit_account_opening_balances WHERE indent_group_id=?');
        $q->execute([$group]);$v=$q->fetch(PDO::FETCH_ASSOC);
        if($v){$openingDate=(string)$v['opening_date'];$openingCents=(int)round((float)$v['opening_amount']*100)*((int)$v['balance_side']===2?-1:1);}
    }
    $sql='SELECT COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) FROM indent_issues ii
       JOIN indent_customers ic ON ic.id=ii.indent_customer_id
       JOIN operational_days od ON od.id=ii.operational_day_id
       WHERE ic.indent_group_id=? AND od.branch_id=? AND ii.status=1';
    $args=[$group,$branch];if($openingDate){$sql.=' AND od.business_date>?';$args[]=$openingDate;}
    $q=$db->prepare($sql);$q->execute($args);$debits=(int)round((float)$q->fetchColumn()*100);
    if(credit_cash_given_ready($db)){
        // Cash Given paid out to the customer is owed back, like a slip.
        $sql='SELECT COALESCE(SUM(cg.amount),0) FROM credit_cash_given cg JOIN operational_days od ON od.id=cg.operational_day_id WHERE cg.indent_group_id=? AND cg.branch_id=? AND cg.status=1';
        $args=[$group,$branch];if($openingDate){$sql.=' AND od.business_date>?';$args[]=$openingDate;}
        $q=$db->prepare($sql);$q->execute($args);$debits+=(int)round((float)$q->fetchColumn()*100);
    }
    $sql='SELECT COALESCE(SUM(amount),0) FROM collections WHERE indent_group_id=? AND branch_id=? AND status=1';
    $args=[$group,$branch];
    if(cs_column($db,'collections','temporary_credit_id'))$sql.=' AND temporary_credit_id IS NULL';
    if($openingDate){$sql.=' AND received_at > ?';$args[]=$openingDate.' 23:59:59';}
    $q=$db->prepare($sql);$q->execute($args);$received=(int)round((float)$q->fetchColumn()*100);
    return erp_calc_balance_cents($openingCents,$debits,$received);
}
function cs_post(PDO $db,array $access): never {
    $raw=request_data();$rows=$raw['rows']??null;
    if (!is_array($rows) || count($rows)<1 || count($rows)>50)cs_fail('Enter 1 to 50 valid credit slips.');
    $date=cs_valid_date($raw['date']??'');
    $closingRef=trim((string)($raw['shift_ref']??''));
    if($closingRef!=='')require_permission(DUTY_MENU_HEADER,ACTION_VIEW);
    $submitted=[];
    foreach ($rows as $k=>$r) {
        if (!is_array($r)) cs_fail('Invalid credit slip row.');
        $no=$k+1;
        $beneficiary=cs_id($r['beneficiary_id']??null,'customer in row '.$no);
        $cash=cs_dec($r['cash_given']??'0','Cash Given on row '.$no,2,99999999,true);
        // Cash Given is cash paid out to the customer, not fuel. A row may carry only Cash Given.
        $qtyRaw=is_scalar($r['quantity']??null)?trim((string)$r['quantity']):'';
        $cashOnly=$cash>0 && preg_match('/^(?:0*(?:\.0*)?)?$/D',$qtyRaw)===1;
        $fuel=$cashOnly?0:cs_id($r['fuel_type_id']??null,'fuel in row '.$no);
        $assignment=$cashOnly&&in_array($r['assignment_id']??'',['',null,0,'0'],true)?0:cs_id($r['assignment_id']??null,'gun/cashier in row '.$no);
        $quantity=$cashOnly?0:cs_dec($r['quantity']??'','Quantity on row '.$no,3,99999);
        $manual=cs_str((string)($r['issue_no']??''),'slip number',50);
        if ($manual!=='' && !preg_match('/^[\pL\pN_\/-]+$/uD',$manual))cs_fail('Slip number on row '.$no.' may contain letters, numbers, /, - and _.');
        $vehicle=cs_str((string)($r['vehicle_no']??''),'vehicle number',30);
        $driver=cs_str((string)($r['driver_name']??''),'driver name',150);
        $notes=cs_str((string)($r['notes']??''),'notes',255);
        $personal=in_array($r['is_personal']??0,[1,'1',true],true)?1:0;
        $submitted[]=['cash_only'=>$cashOnly,'beneficiary'=>$beneficiary,'fuel'=>$fuel,'assignment'=>$assignment,'qty'=>$quantity,'issue_no'=>$manual,
            'vehicle'=>$vehicle?:null,'driver'=>$driver?:null,'notes'=>$notes?:null,'personal'=>$personal,'cash'=>$cash,'expected_cents'=>!$cashOnly&&isset($r['expected_amount'])&&$r['expected_amount']!==''?cs_dec($r['expected_amount'],'Amount on row '.$no,2,99999999):null];
    }
    $db->beginTransaction();
    try {
        [$branch,$company]=cs_scope($db,$access['user'],true);
        $duty=$closingRef!==''?cs_closing_context($db,$branch,$date,$closingRef,true):null;
        $dayQ=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? FOR UPDATE');
        $dayQ->execute([$branch,$date]);$day=$dayQ->fetch(PDO::FETCH_ASSOC);
        if(!$day&&$duty){$db->prepare('INSERT INTO operational_days(branch_id,business_date,status) VALUES(?,?,1)')->execute([$branch,$date]);$day=['id'=>(int)$db->lastInsertId(),'status'=>1];}
        if(!$day||(int)$day['status']!==1)cs_fail('Open the operational day in Cashiers On Duty before posting slips.',409);
        $dayId=(int)$day['id'];$at=cs_business_stamp($date);$actor=(int)$access['user']['id'];
        // Lock one branch row during the bulk batch for duplicate-slip numbering and account-limit checks.
        $groupsQ=$db->prepare('SELECT ig.id,ig.name,ig.credit_limit,ig.status,ic.id AS customer_id,ic.status AS customer_status
           FROM indent_customers ic JOIN indent_groups ig ON ig.id=ic.indent_group_id
           WHERE ic.id=? AND ig.branch_id=? FOR UPDATE');
        $assignmentQ=$db->prepare('SELECT ga.id,g.fuel_type_id,g.gun_code,es.employee_id,ga.employee_shift_id,ga.started_at,es.started_at AS shift_started,'.duty_shift_end_sql('es').' AS shift_end_at
           FROM gun_assignments ga JOIN fuel_guns g ON g.id=ga.gun_id
           JOIN employee_shifts es ON es.id=ga.employee_shift_id
           JOIN operational_days od ON od.id=es.operational_day_id
           WHERE ga.id=? AND '.($duty?'es.id=?':'od.id=?').' AND od.branch_id=g.branch_id AND g.branch_id=? AND od.status=1 AND es.status=1 AND es.ended_at IS NULL
             AND ga.status=1 AND ga.ended_at IS NULL AND g.status=1 FOR UPDATE');
        $priceQ=$db->prepare('SELECT fp.rate FROM fuel_prices fp JOIN fuel_types ft ON ft.id=fp.fuel_type_id
           WHERE fp.branch_id=? AND fp.fuel_type_id=? AND ft.company_id=? AND ft.status=1 AND fp.effective_at<=?
           ORDER BY fp.effective_at DESC,fp.id DESC LIMIT 1');
        $cashReady=credit_cash_given_ready($db);
        if(!$cashReady&&array_filter($submitted,static fn($r)=>$r['cash']>0))cs_fail('Import sql/2026_12_16_credit_cash_given.sql before recording Cash Given.',409);
        $cashPrefix='CG-'.str_replace('-','',$date).'-';$nextCash=1;
        $lookupCash=null;
        if($cashReady){
            $q=$db->prepare('SELECT reference_no FROM credit_cash_given WHERE operational_day_id=? AND reference_no LIKE ?');$q->execute([$dayId,$cashPrefix.'%']);
            foreach($q->fetchAll(PDO::FETCH_COLUMN) as $v)if(preg_match('/^'.preg_quote($cashPrefix,'/').'(\d{1,8})$/D',(string)$v,$m))$nextCash=max($nextCash,(int)$m[1]+1);
            $lookupCash=$db->prepare('SELECT id FROM credit_cash_given WHERE operational_day_id=? AND reference_no=? AND indent_issue_id IS NULL LIMIT 1');
        }
        $getNumber=$db->prepare('SELECT issue_no FROM indent_issues WHERE operational_day_id=? AND issue_no LIKE ? ORDER BY id DESC');
        $prefix='CR-'.str_replace('-','',$date).'-';$getNumber->execute([$dayId,$prefix.'%']);$next=1;
        foreach($getNumber->fetchAll(PDO::FETCH_COLUMN) as $v){
            if(preg_match('/^'.preg_quote($prefix,'/').'(\d{1,8})$/D',(string)$v,$m))$next=max($next,(int)$m[1]+1);
        }
        $used=[];$validated=[];$balance=[];
        $lookupIssue=$db->prepare('SELECT id FROM indent_issues WHERE operational_day_id=? AND issue_no=? LIMIT 1');
        foreach($submitted as $i=>$r){
            $n=$i+1;
            $groupsQ->execute([$r['beneficiary'],$branch]);$who=$groupsQ->fetch(PDO::FETCH_ASSOC);
            if(!$who || (int)$who['status']!==1 || (int)$who['customer_status']!==1)cs_fail('Row '.$n.': select an active branch credit customer.');
            $group=(int)$who['id'];
            $limit=(int)round((float)$who['credit_limit']*100);
            if($r['cash_only']){
                // Cash only: no fuel, quantity or product. It belongs to the duty that paid the cash out.
                if($duty){$shiftId=(int)$duty['id'];$employee=(int)$duty['employee_id'];$stamp=max($date.' 00:00:00',(string)$duty['started_at']);}
                else{
                    if(!$r['assignment'])cs_fail('Row '.$n.': select the gun / cashier who gave the cash.');
                    $assignmentQ->execute([$r['assignment'],$dayId,$branch]);$assignment=$assignmentQ->fetch(PDO::FETCH_ASSOC);
                    if(!$assignment)cs_fail('Row '.$n.': choose an active on-duty gun / cashier.');
                    if($date<substr((string)$assignment['shift_started'],0,10))cs_fail('Row '.$n.': date '.$date.' is before the working date of duty #'.$assignment['employee_shift_id'].'.',409);
                    $shiftId=(int)$assignment['employee_shift_id'];$employee=(int)$assignment['employee_id'];
                    $stamp=max($date.' 00:00:00',(string)$assignment['started_at'],(string)$assignment['shift_started']);
                }
                $ref=$r['issue_no'];
                if(!$ref){
                    do{$ref=$cashPrefix.str_pad((string)$nextCash++,4,'0',STR_PAD_LEFT);$lookupCash->execute([$dayId,$ref]);}
                    while($lookupCash->fetchColumn()!==false || isset($used['cg:'.mb_strtolower($ref)]));
                }
                $key='cg:'.mb_strtolower($ref);
                if(isset($used[$key]))cs_fail('Cash Given number '.$ref.' was repeated in this batch.');
                $used[$key]=true;
                $lookupCash->execute([$dayId,$ref]);if($lookupCash->fetchColumn()!==false)cs_fail('Cash Given number '.$ref.' already exists for this day.',409);
                if(!isset($balance[$group]))$balance[$group]=cs_account_balance($db,$branch,$group);
                $balance[$group]+=$r['cash'];
                if($limit>0 && $balance[$group]>$limit)cs_fail('Row '.$n.': '.$who['name'].' would exceed the credit limit.',409);
                $validated[]=$r+['issue'=>$ref,'group'=>$group,'rate'=>'0.000','amount'=>'0.00','employee'=>$employee,'shift_id'=>$shiftId,'business_stamp'=>$stamp];
                continue;
            }
            $assignmentQ->execute([$r['assignment'],$duty?(int)$duty['id']:$dayId,$branch]);$assignment=$assignmentQ->fetch(PDO::FETCH_ASSOC);
            if(!$assignment || (int)$assignment['fuel_type_id']!==$r['fuel'])cs_fail('Row '.$n.': choose an active on-duty gun for the selected fuel.');
            // A slip belongs to the duty through its gun assignment and working date; the clock time is
            // not checked against the shift. It is stamped at the duty start on its working date.
            if($date<substr((string)$assignment['shift_started'],0,10))cs_fail('Row '.$n.': slip date '.$date.' is before the working date of duty #'.$assignment['employee_shift_id'].'.',409);
            $from=max($date.' 00:00:00',$assignment['started_at'],$assignment['shift_started']);
            // Rate window only (not a validation): the rest of this working date, or until the shift end.
            $at=max($from,$assignment['shift_end_at']!==null&&substr((string)$assignment['shift_end_at'],0,10)===$date?min($date.' 23:59:59',(string)$assignment['shift_end_at']):$date.' 23:59:59');
            if(!$duty){
                // Without the actual slip time, multiple rates in the duty/day cannot be safely resolved.
                $from=max($date.' 00:00:00',(string)$assignment['started_at'],(string)$assignment['shift_started']);
                $rateCheck=$db->prepare('SELECT COUNT(DISTINCT rate) FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at<=? AND (effective_at>=? OR id=(SELECT id FROM fuel_prices WHERE branch_id=? AND fuel_type_id=? AND effective_at<? ORDER BY effective_at DESC,id DESC LIMIT 1))');
                $rateCheck->execute([$branch,$r['fuel'],$at,$from,$branch,$r['fuel'],$from]);
                if((int)$rateCheck->fetchColumn()>1)cs_fail('Row '.$n.': more than one fuel rate applies on this duty date. An authorized time-specific correction is required.',409);
            }
            $priceQ->execute([$branch,$r['fuel'],$company,$at]);$rate=$priceQ->fetchColumn();
            if($duty&&$rate!==false)$rate=cs_closing_rate($db,$branch,$r['fuel'],max($date.' 00:00:00',$assignment['started_at'],$assignment['shift_started']),$at);
            if($rate===false||$rate===null)cs_fail('Row '.$n.': fuel selling rate is not configured.');
            $mills=cs_dec((string)$rate,'Fuel Rate',3,9999);
            $cents=intdiv($r['qty']*$mills+5000,10000);
            if($r['expected_cents']!==null && $r['expected_cents']!==$cents)cs_fail('Row '.$n.': fuel rate or quantity changed. Reload rates and verify the amount.',409);
            if($cents<1)cs_fail('Row '.$n.': calculated amount must exceed zero.');
            $issue=$r['issue_no'];
            if(!$issue){
                do{$issue=$prefix.str_pad((string)$next++,4,'0',STR_PAD_LEFT);$lookupIssue->execute([$dayId,$issue]);}
                while($lookupIssue->fetchColumn()!==false || isset($used[mb_strtolower($issue)]));
            }
            $key=mb_strtolower($issue);
            if(isset($used[$key]))cs_fail('Slip number '.$issue.' was repeated in this batch.');
            $used[$key]=true;
            $lookupIssue->execute([$dayId,$issue]);if($lookupIssue->fetchColumn()!==false)cs_fail('Slip number '.$issue.' already exists for this day.',409);
            if(!isset($balance[$group]))$balance[$group]=cs_account_balance($db,$branch,$group);
            // The customer owes the fuel amount plus any Cash Given paid out on the same row.
            $balance[$group]+=$cents+$r['cash'];
            if($limit>0 && $balance[$group]>$limit)cs_fail('Row '.$n.': '.$who['name'].' would exceed the credit limit.',409);
            $validated[]=$r+['issue'=>$issue,'group'=>$group,'rate'=>cs_fmt($mills,3),'amount'=>cs_fmt($cents,2),
                'employee'=>(int)$assignment['employee_id'],'shift_id'=>(int)$assignment['employee_shift_id'],'business_stamp'=>$from];
        }
        $insert=$db->prepare('INSERT INTO indent_issues (operational_day_id,indent_customer_id,assignment_id,issue_no,quantity,rate,issued_at,status,vehicle_no,driver_name,notes,is_personal) VALUES (?,?,?,?,?,?,?,1,?,?,?,?)');
        $cashInsert=$cashReady?$db->prepare('INSERT INTO credit_cash_given (branch_id,operational_day_id,indent_group_id,indent_customer_id,indent_issue_id,employee_shift_id,given_by,reference_no,amount,given_at,status,vehicle_no,driver_name,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,1,?,?,?,?)'):null;
        $results=[];
        foreach($validated as $r){
            if($r['cash_only']){
                $cashInsert->execute([$branch,$dayId,$r['group'],$r['beneficiary'],null,$r['shift_id'],$r['employee'],$r['issue'],cs_fmt($r['cash'],2),$r['business_stamp'],$r['vehicle'],$r['driver'],$r['notes'],$actor]);
                $results[]=['id'=>null,'cash_given_id'=>(int)$db->lastInsertId(),'slip_no'=>$r['issue'],'amount'=>'0.00','cash_given'=>cs_fmt($r['cash'],2)];
                continue;
            }
            $insert->execute([$dayId,$r['beneficiary'],$r['assignment'],$r['issue'],cs_fmt($r['qty'],3),$r['rate'],$r['business_stamp'],
                $r['vehicle'],$r['driver'],$r['notes'],$r['personal']]);
            $id=(int)$db->lastInsertId();
            if($r['cash']>0){
                // Cash paid out to the customer on this slip: owed by the customer, taken from the cashier's drawer.
                $cashInsert->execute([$branch,$dayId,$r['group'],$r['beneficiary'],$id,$r['shift_id'],$r['employee'],$r['issue'],cs_fmt($r['cash'],2),$r['business_stamp'],$r['vehicle'],$r['driver'],$r['notes'],$actor]);
            }
            $results[]=['id'=>$id,'slip_no'=>$r['issue'],'amount'=>$r['amount'],'cash_given'=>cs_fmt($r['cash'],2)];
        }
        $db->commit();
        audit_log($actor,ACTION_POST,['company_id'=>$company,'branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],
             'new_data'=>['operation'=>'bulk_post','count'=>count($results),'date'=>$date,'slips'=>array_column($results,'slip_no'),'entered_at'=>cs_now(),'date_only_business_timestamps'=>array_column($validated,'business_stamp')]]);
        json_success(count($results).' credit slip(s) posted successfully.',['slips'=>$results]);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}

/** Verify the optional Temporary Credit extension separately from core slips. */
function cs_temp_verify(PDO $db): void {
    $q=$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='temporary_credit_entries'");
    if ((int)$q->fetchColumn()!==1 || !cs_column($db,'collections','temporary_credit_id'))
        cs_fail('Import sql/2026_11_17_credit_slips_temporary_credit.sql to enable Temporary Credit.',409);
}
function cs_temp_name(mixed $value): string {
    $name=cs_str($value,'customer name',150);
    $name=preg_replace('/\s+/u',' ',$name) ?? '';
    if($name==='' || preg_match('/[\x00-\x1F\x7F]/u',$name))cs_fail('Enter a valid customer name.');
    return $name;
}
function cs_temp_options(PDO $db,int $branch,int $company,?string $date=null): array {
    $date=cs_valid_date($date??cs_today());
    $q=$db->prepare('SELECT id,name,staff_type FROM employees WHERE branch_id=? AND status=1 ORDER BY name,id');
    $q->execute([$branch]);$employees=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare("SELECT id,method_name,method_code,requires_reference
      FROM payment_methods WHERE status=1 AND (company_id=? OR company_id IS NULL)
      AND method_code IN ('CASH','UPI','BANK','CARD','NEFT','RTGS','IMPS')
      ORDER BY method_name,id");
    $q->execute([$company]);$methods=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT id FROM operational_days WHERE branch_id=? AND business_date=? AND status=1');
    $q->execute([$branch,$date]);
    return ['employees'=>$employees,'payment_methods'=>$methods,'business_date'=>$date,'day_open'=>(bool)$q->fetchColumn()];
}
function cs_temp_list(PDO $db,int $branch,int $company,?string $date=null): array {
    // Payment allocations are summed once per collection. Only cleared receipts reduce a temporary balance.
    $sql='SELECT t.id,t.customer_name,t.cashier_employee_id,t.entry_date,t.actual_amount,t.status,t.notes,
           e.name AS cashier_name,COALESCE(pay.received_amount,0) AS received_amount,
           COALESCE((SELECT pm.method_name FROM collections latest
              JOIN payment_allocations pa2 ON pa2.collection_id=latest.id
              JOIN payment_methods pm ON pm.id=pa2.payment_method_id
              WHERE latest.branch_id=t.branch_id AND latest.temporary_credit_id=t.id
                AND latest.status=1 AND pa2.clearing_status=2
              ORDER BY latest.id DESC,pa2.id DESC LIMIT 1),\'—\') AS payment_mode
      FROM temporary_credit_entries t
      JOIN employees e ON e.id=t.cashier_employee_id AND e.branch_id=t.branch_id
      LEFT JOIN (
        SELECT c.temporary_credit_id,SUM(pa.amount) AS received_amount
        FROM collections c JOIN payment_allocations pa ON pa.collection_id=c.id
        WHERE c.branch_id=? AND c.temporary_credit_id IS NOT NULL
          AND c.indent_group_id IS NULL AND c.status=1 AND pa.clearing_status=2
        GROUP BY c.temporary_credit_id
      ) pay ON pay.temporary_credit_id=t.id
      WHERE t.branch_id=? ORDER BY t.id DESC LIMIT 1001';
    $q=$db->prepare($sql);$q->execute([$branch,$branch]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
    $truncated=count($rows)>1000;if($truncated)array_pop($rows);
    $totals=['count'=>count($rows),'actual'=>0,'received'=>0,'pending'=>0];
    foreach($rows as &$r){
        $actual=(int)round((float)$r['actual_amount']*100);
        $received=(int)round((float)$r['received_amount']*100);
        $pending=max(0,$actual-$received);
        $r['pending_amount']=cs_fmt($pending,2);
        $r['received_amount']=cs_fmt($received,2);
        $r['actual_amount']=cs_fmt($actual,2);
        if((int)$r['status']===1){$totals['actual']+=$actual;$totals['received']+=$received;$totals['pending']+=$pending;}
    }
    unset($r);
    foreach(['actual','received','pending'] as $k)$totals[$k]=cs_fmt($totals[$k],2);
    return ['rows'=>$rows,'totals'=>$totals,'truncated'=>$truncated]+cs_temp_options($db,$branch,$company,$date);
}
function cs_temp_open_day(PDO $db,int $branch,string $date): int {
    $q=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? FOR UPDATE');
    $q->execute([$branch,$date]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if(!$r||(int)$r['status']!==1)cs_fail('Open the current operational day before saving Temporary Credit.',409);
    return (int)$r['id'];
}
function cs_temp_cashier(PDO $db,int $branch,mixed $value): int {
    $id=cs_id($value,'cashier');
    $q=$db->prepare('SELECT id FROM employees WHERE id=? AND branch_id=? AND status=1');
    $q->execute([$id,$branch]);if(!$q->fetchColumn())cs_fail('Select an active employee from your branch as cashier.');
    return $id;
}
function cs_temp_method(PDO $db,int $company,mixed $value,string $ref): int {
    $id=cs_id($value,'payment method');
    $q=$db->prepare("SELECT id,requires_reference FROM payment_methods
      WHERE id=? AND status=1 AND (company_id=? OR company_id IS NULL)
        AND method_code IN ('CASH','UPI','BANK','CARD','NEFT','RTGS','IMPS')");
    $q->execute([$id,$company]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if(!$r)cs_fail('Select a valid active payment method.');
    if((int)$r['requires_reference']===1 && $ref==='')cs_fail('Enter a payment reference for this method.');
    return $id;
}
function cs_temp_receipt(PDO $db,int $branch,int $day,int $cashier,int $tempId,int $cents,int $mode,string $ref,string $date): void {
    $number='TC-'.$tempId.'-'.strtoupper(bin2hex(random_bytes(5)));
    $q=$db->prepare('INSERT INTO collections
      (branch_id,operational_day_id,indent_group_id,received_by,receipt_no,amount,received_at,status,temporary_credit_id)
      VALUES (?,?,NULL,?,?,?,?,1,?)');
    $q->execute([$branch,$day,$cashier,$number,cs_fmt($cents,2),cs_business_stamp($date),$tempId]);
    $collection=(int)$db->lastInsertId();
    $q=$db->prepare('INSERT INTO payment_allocations
      (collection_id,payment_method_id,amount,reference_no,reference_date,clearing_status)
      VALUES (?,?,?,?,?,2)');
    $q->execute([$collection,$mode,cs_fmt($cents,2),$ref===''?null:$ref,$date]);
}
function cs_temp_create(PDO $db,array $access): never {
    $data=request_data();
    $date=cs_valid_date($data['date']??'');$name=cs_temp_name($data['customer_name']??null);
    $amount=cs_dec($data['actual_amount']??null,'Temporary Credit amount',2,99999999);
    $received=cs_dec($data['received_amount']??'0','Received Amount',2,99999999,true);
    if($received>$amount)cs_fail('Received Amount cannot exceed the actual amount.');
    $cashierId=cs_id($data['cashier_employee_id']??null,'cashier');
    $ref=cs_str((string)($data['reference_no']??''),'reference number',100);
    $notes=cs_str((string)($data['notes']??''),'notes',255);
    $db->beginTransaction();try{
       [$branch,$company]=cs_scope($db,$access['user'],true);
       $day=cs_temp_open_day($db,$branch,$date);
       $cashier=cs_temp_cashier($db,$branch,$cashierId);
       $mode=($received>0)?cs_temp_method($db,$company,$data['payment_method_id']??null,$ref):0;
       $q=$db->prepare('INSERT INTO temporary_credit_entries
           (branch_id,operational_day_id,customer_name,cashier_employee_id,entry_date,actual_amount,notes,status,created_by)
           VALUES (?,?,?,?,?,?,?,1,?)');
       $q->execute([$branch,$day,$name,$cashier,$date,cs_fmt($amount,2),$notes?:null,(int)$access['user']['id']]);
       $id=(int)$db->lastInsertId();
       if($received>0)cs_temp_receipt($db,$branch,$day,$cashier,$id,$received,$mode,$ref,$date);
       audit_log((int)$access['user']['id'],ACTION_CREATE,['company_id'=>$company,'branch_id'=>$branch,
         'menu_id'=>(int)$access['menu']['id'],'record_id'=>$id,'new_data'=>['operation'=>'temporary_credit_create','amount'=>cs_fmt($amount,2),'received'=>cs_fmt($received,2)]]);
       $db->commit();
       json_success('Temporary Credit saved.',['id'=>$id]);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function cs_temp_receive(PDO $db,array $access): never {
    $data=request_data();
    $id=cs_id($data['id']??null,'temporary credit');
    $date=cs_valid_date($data['date']??'');
    $amount=cs_dec($data['amount']??null,'Payment Amount',2,99999999);
    $ref=cs_str((string)($data['reference_no']??''),'reference number',100);
    $db->beginTransaction();try{
       [$branch,$company]=cs_scope($db,$access['user'],true);
       $day=cs_temp_open_day($db,$branch,$date);
       $q=$db->prepare('SELECT id,actual_amount,status,entry_date FROM temporary_credit_entries WHERE id=? AND branch_id=? FOR UPDATE');
       $q->execute([$id,$branch]);$entry=$q->fetch(PDO::FETCH_ASSOC);
       if(!$entry||(int)$entry['status']!==1)cs_fail('This Temporary Credit is unavailable or cancelled.',409);
       if($date<$entry['entry_date'])cs_fail('Payment date cannot precede the temporary credit date.',409);
       $q=$db->prepare('SELECT COALESCE(SUM(pa.amount),0) FROM collections c
             JOIN payment_allocations pa ON pa.collection_id=c.id
             WHERE c.branch_id=? AND c.temporary_credit_id=? AND c.indent_group_id IS NULL
               AND c.status=1 AND pa.clearing_status=2');
       $q->execute([$branch,$id]);$paid=(int)round((float)$q->fetchColumn()*100);
       $due=erp_calc_balance_cents(erp_calc_cents((float)$entry['actual_amount']),0,$paid);
       if($due<=0)cs_fail('This Temporary Credit has already been fully paid.',409);
       if($amount>$due)cs_fail('Payment exceeds the pending amount of '.cs_fmt($due,2).'.',409);
       $cashier=cs_temp_cashier($db,$branch,$data['cashier_employee_id']??null);
       $mode=cs_temp_method($db,$company,$data['payment_method_id']??null,$ref);
       cs_temp_receipt($db,$branch,$day,$cashier,$id,$amount,$mode,$ref,$date);
       audit_log((int)$access['user']['id'],ACTION_RECEIVE_PAYMENT,['company_id'=>$company,'branch_id'=>$branch,
         'menu_id'=>(int)$access['menu']['id'],'record_id'=>$id,'new_data'=>['operation'=>'temporary_credit_receive','amount'=>cs_fmt($amount,2)]]);
       $db->commit();
       json_success('Temporary Credit payment recorded.',['id'=>$id,'pending_amount'=>cs_fmt($due-$amount,2)]);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}


try {
    $method=request_method();if(!in_array($method,['GET','POST'],true))cs_fail('Method not supported.',405);
    $payload=$method==='POST'?request_data():[];
    $op=(string)($payload['operation']??'');
    $action=$method==='GET'?ACTION_VIEW:match($op){'bulk_post'=>ACTION_POST,'temp_create'=>ACTION_CREATE,'temp_receive'=>ACTION_RECEIVE_PAYMENT,default=>0};
    if($action===0)cs_fail('Unknown operation.',422);
    $access=require_permission('credit-slips.php',$action);
    $db=db();cs_verify($db);
    [$branch,$company]=cs_scope($db,$access['user']);
    if($method==='POST'){
        if($op==='temp_create'||$op==='temp_receive')cs_temp_verify($db);
        if($op==='temp_create')cs_temp_create($db,$access);
        if($op==='temp_receive')cs_temp_receive($db,$access);
        cs_post($db,$access);
    }
    $mode=(string)($_GET['view']??'list');
    if($mode==='temp'){cs_temp_verify($db);json_success('Temporary Credits loaded.',cs_temp_list($db,$branch,$company,$_GET['date']??null)+['allowed_actions'=>$access['actions']]);}
    if($mode==='options'){$date=cs_valid_date($_GET['date']??cs_today());$ref=trim((string)($_GET['shift_ref']??''));$duty=$ref!==''?cs_closing_context($db,$branch,$date,$ref):null;json_success('Credit Slips options loaded.',cs_options($db,$branch,$company,$date,$duty)+['allowed_actions'=>$access['actions']]);}
    if($mode==='list')json_success('Credit Slips loaded.',cs_list($db,$branch,$_GET)+cs_options($db,$branch,$company)+['allowed_actions'=>$access['actions']]);
    cs_fail('Unsupported list request.',404);
} catch(Throwable $e){
    if($e instanceof PDOException && (string)$e->getCode()==='23000')json_error(($op==='bulk_post')?'The slip number or linked record conflicts with existing data. Reload the list.':'The Temporary Credit or receipt conflicts with an existing record. Refresh and try again.',409);
    if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<=499)json_error($e->getMessage(),(int)$e->getCode());
    error_log('Credit Slips: '.$e->getMessage());
    json_error('Unable to process Credit Slips. Check the PHP error log.',500);
}
