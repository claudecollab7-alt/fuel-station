<?php
/** Business branch salary-advance ledger. Immutable transactions except opening balance. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function sl_branch(array $user): int {
    if ((int)($user['role_type'] ?? 0) === 2) json_error('Salary Ledger is for business users only.',403);
    $branch=(int)($user['branch_id'] ?? 0);
    if ($branch<1) json_error('No business branch is assigned to this login.',403);
    $stmt=db()->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=:b AND b.status=1 AND c.status=1 LIMIT 1');
    $stmt->execute([':b'=>$branch]);
    if (!$stmt->fetchColumn()) json_error('Your business branch is inactive.',403);
    return $branch;
}
function sl_date($value,string $name): string {
    $v=trim((string)$value);
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    if (!$d || $d->format('Y-m-d')!==$v || $v<'2000-01-01' || $v>'2100-12-31') json_error('Enter a valid '.$name.'.',422);
    if ($v>date('Y-m-d')) json_error('Future transaction dates are not allowed.',422);
    return $v;
}
function sl_amount($raw): string {
    $value=trim((string)$raw);
    if (!preg_match('/^(?:0|[1-9][0-9]{0,10})(?:\.[0-9]{1,2})?$/D',$value) || (float)$value<=0 || (float)$value>99999999999) json_error('Enter a valid positive amount (maximum 2 decimal places).',422);
    return number_format((float)$value,2,'.','');
}
function sl_cents($amount): int { return (int) round(((float)$amount)*100); }
function sl_ref(int $id): string { return encryptReference('employee',$id); }
function sl_id($ref): int {
    try { $id=(int)decryptReference((string)$ref,'employee'); if ($id>0) return $id; }
    catch (Throwable $e) { /* Invalid token */ }
    json_error('Invalid employee reference.',422);
}
function sl_employee(PDO $db,int $branch,int $id,bool $lock=false): array {
    $sql='SELECT id,name,employee_code,staff_type,status FROM employees WHERE id=:id AND branch_id=:branch LIMIT 1';
    if ($lock) $sql.=' FOR UPDATE';
    $s=$db->prepare($sql);$s->execute([':id'=>$id,':branch'=>$branch]);
    $row=$s->fetch(PDO::FETCH_ASSOC);
    if (!$row) json_error('Employee does not belong to your logged-in business.',403);
    return $row;
}
function sl_delta_cents(array $entry): int {
    $amount=sl_cents($entry['amount']);
    $type=(int)$entry['entry_type'];
    if ($type===1) return (int)$entry['opening_side']===2?-$amount:$amount;
    return $type===2?$amount:-$amount;
}
function sl_cash_mode(array $data): array {
    $mode=trim((string)($data['payment_mode']??''));
    $valid=['Cash','Cheque','NEFT','RTGS','IMPS','UPI','Bank Transfer'];
    if (!in_array($mode,$valid,true)) json_error('Choose a valid payment mode.',422);
    $bank=trim((string)($data['bank_name']??''));
    $ref=trim((string)($data['payment_reference']??''));
    $cheque=null;
    if ($mode!=='Cash' && $mode!=='UPI' && $bank==='') json_error('Enter bank name for this payment mode.',422);
    if ($mode==='Cheque') {
        if ($ref==='') json_error('Cheque number is required.',422);
        $cheque=sl_date($data['cheque_date']??'','cheque date');
    }
    if ($mode!=='Cash' && $mode!=='Cheque' && $ref==='') json_error('Enter the transfer or transaction reference.',422);
    if (strlen($bank)>120 || strlen($ref)>120) json_error('Bank/reference must be 120 characters or fewer.',422);
    return ['mode'=>$mode,'bank'=>$bank?:null,'ref'=>$ref?:null,'cheque'=>$cheque];
}
function sl_opening(PDO $pdo,int $branch,int $employee): ?array {
    $s=$pdo->prepare('SELECT id,entry_date,amount,opening_side FROM employee_salary_ledger WHERE branch_id=:branch AND employee_id=:employee AND entry_type=1 LIMIT 1');
    $s->execute([':branch'=>$branch,':employee'=>$employee]);
    return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}
function sl_balance_to(PDO $pdo,int $branch,int $employee,string $date): int {
    $s=$pdo->prepare('SELECT COALESCE(SUM(CASE
      WHEN entry_type=1 AND opening_side=2 THEN -amount
      WHEN entry_type IN (1,2) THEN amount ELSE -amount END),0) AS balance
      FROM employee_salary_ledger WHERE branch_id=:b AND employee_id=:e AND entry_date<=:d');
    $s->execute([':b'=>$branch,':e'=>$employee,':d'=>$date]);
    return sl_cents($s->fetchColumn());
}
function sl_entry_sql(): string {
    return 'INSERT INTO employee_salary_ledger
      (branch_id,employee_id,opening_employee_id,entry_date,entry_type,opening_side,amount,
       payment_mode,bank_name,payment_reference,cheque_date,notes,created_by,updated_by)
      VALUES (:branch,:employee,:opening_key,:day,:kind,:side,:amount,:mode,:bank,:reference,:cheque,:notes,:user,:user_update)';
}
function sl_report(PDO $pdo,int $branch,string $from,string $to,int $employee=0): array {
    $params=[':b'=>$branch,':from'=>$from,':to'=>$to];
    $where='l.branch_id=:b';
    if ($employee>0) { $where.=' AND l.employee_id=:emp';$params[':emp']=$employee; }
    // Compute brought-forward balance in the database, including transactions before report period.
    $query='SELECT COALESCE(SUM(CASE
      WHEN l.entry_type=1 AND l.opening_side=2 THEN -l.amount
      WHEN l.entry_type IN (1,2) THEN l.amount ELSE -l.amount END),0)
      FROM employee_salary_ledger l WHERE '.$where.' AND l.entry_date<:from';
    $s=$pdo->prepare($query);$s->execute(array_diff_key($params,[':to'=>true]));
    $balance=sl_cents($s->fetchColumn());
    $starting=$balance;
    $s=$pdo->prepare('SELECT COUNT(*) FROM employee_salary_ledger l WHERE '.$where.' AND l.entry_date BETWEEN :from AND :to');
    $s->execute($params);$rowCount=(int)$s->fetchColumn();
    if ($rowCount>20000) json_error('Too many salary entries. Select a smaller date range or an employee.',422);
    $sql='SELECT l.id,l.entry_date,l.entry_type,l.opening_side,l.amount,l.payment_mode,l.bank_name,
                l.payment_reference,l.notes,e.name,e.employee_code,e.staff_type
          FROM employee_salary_ledger l JOIN employees e ON e.id=l.employee_id AND e.branch_id=l.branch_id
          WHERE '.$where.' AND l.entry_date BETWEEN :from AND :to
          ORDER BY l.entry_date ASC,l.id ASC';
    $s=$pdo->prepare($sql);$s->execute($params);
    $types=[1=>'Opening Balance',2=>'Salary Advance',3=>'Returned Advance',4=>'Salary Adjusted',5=>'Waived Off'];
    $rows=[['date'=>$from,'staff'=>'—','code'=>'','type'=>0,'narration'=>'Opening Balance (brought forward)',
        'taken'=>0,'returned'=>0,'settled'=>0,'waived'=>0,'balance'=>$starting/100,'is_boundary'=>true]];
    $stats=['opening'=>$starting/100,'taken'=>0,'returned'=>0,'settled'=>0,'waived'=>0,'closing'=>0,'transactions'=>$rowCount];
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r){
        $type=(int)$r['entry_type'];$amount=sl_cents($r['amount']);$delta=sl_delta_cents($r);$balance+=$delta;
        $label=$types[$type]??'Ledger Entry';
        if ($type===1) $label.=((int)$r['opening_side']===2?' · Excess (−)':' · Due (+)');
        if ($r['payment_mode']) $label.=' · '.$r['payment_mode'];
        if ($r['notes']) $label.=' · '.(string)$r['notes'];
        $row=['date'=>$r['entry_date'],'staff'=>$r['name'],'code'=>$r['employee_code'],'type'=>$type,
          'narration'=>$label,'taken'=>$type===2?$amount/100:0,'returned'=>$type===3?$amount/100:0,
          'settled'=>$type===4?$amount/100:0,'waived'=>$type===5?$amount/100:0,
          'balance'=>$balance/100,'is_boundary'=>false];
        $rows[]=$row;
        foreach(['taken','returned','settled','waived'] as $key)$stats[$key]+=$row[$key];
    }
    $rows[]=['date'=>$to,'staff'=>'—','code'=>'','type'=>0,'narration'=>'Closing Balance',
        'taken'=>0,'returned'=>0,'settled'=>0,'waived'=>0,'balance'=>$balance/100,'is_boundary'=>true];
    $stats['closing']=$balance/100;
    return ['rows'=>$rows,'summary'=>$stats];
}

$method=request_method();
if ($method==='GET') {
    $access=require_permission('salary-ledger.php',ACTION_VIEW);
    $branch=sl_branch($access['user']);
    $view=trim((string)($_GET['view']??'options'));
    $common=['allowed_actions'=>$access['actions'],'today'=>date('Y-m-d')];
    if ($view==='options') {
        $s=db()->prepare('SELECT e.id,e.name,e.employee_code,e.staff_type,e.status
          FROM employees e WHERE e.branch_id=:branch ORDER BY e.status DESC,e.name ASC,e.id ASC');
        $s->execute([':branch'=>$branch]);
        $rows=[];foreach($s->fetchAll(PDO::FETCH_ASSOC) as $e){
            $rows[]=['ref'=>sl_ref((int)$e['id']),'name'=>$e['name'],'employee_code'=>$e['employee_code'],
                'staff_type'=>(int)$e['staff_type'],'status'=>(int)$e['status']];
        }
        json_success('Employees loaded.',$common+['employees'=>$rows]);
    }
    if ($view==='opening') {
        $employee=sl_id($_GET['employee_ref']??'');sl_employee(db(),$branch,$employee);
        $opening=sl_opening(db(),$branch,$employee);
        json_success('Opening balance loaded.',$common+['opening'=>$opening===null?null:[
            'date'=>$opening['entry_date'],'amount'=>(float)$opening['amount'],'opening_side'=>(int)$opening['opening_side']]]);
    }
    if ($view==='report') {
        $from=sl_date($_GET['from']??date('Y-m-01'),'start date');
        $to=sl_date($_GET['to']??date('Y-m-d'),'end date');
        if($from>$to)json_error('Start date cannot be later than end date.',422);
        if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>366)
            json_error('Please select a report range of 367 days or fewer.',422);
        $employee=isset($_GET['employee_ref'])&&trim((string)$_GET['employee_ref'])!==''?sl_id($_GET['employee_ref']):0;
        if($employee)sl_employee(db(),$branch,$employee);
        json_success('Salary ledger loaded.',$common+sl_report(db(),$branch,$from,$to,$employee));
    }
    json_error('Unsupported salary ledger view.',422);
}
if ($method!=='POST') json_error('Unsupported request method.',405);
$data=request_data();
$operation=strtolower(trim((string)($data['operation']??'')));
if (!in_array($operation,['opening','advance','return','settlement'],true))json_error('Select a valid salary operation.',422);
$actorPermission=($operation==='opening'&&!empty($data['update_existing']))?ACTION_UPDATE:ACTION_CREATE;
$access=require_permission('salary-ledger.php',$actorPermission);
$user=$access['user'];$branch=sl_branch($user);$employee=sl_id($data['employee_ref']??'');
$day=sl_date($data['date']??'','transaction date');$amount=sl_amount($data['amount']??'');
day_lock_guard(db(),$branch,$day,'Saving this salary ledger entry');
$notes=trim((string)($data['notes']??''));if(strlen($notes)>255)json_error('Notes must be 255 characters or fewer.',422);
$kind=0;$side=0;$cash=['mode'=>null,'bank'=>null,'ref'=>null,'cheque'=>null];
if($operation==='opening'){
    $side=(int)($data['opening_side']??0);
    if(!in_array($side,[1,2],true))json_error('Choose Due (+) or Excess (−).',422);
    $kind=1;
} elseif($operation==='advance'||$operation==='return'){
    $kind=$operation==='advance'?2:3;$cash=sl_cash_mode($data);
}else{
    $settlement=(string)($data['settlement_type']??'');
    if(!in_array($settlement,['settled','waived'],true))json_error('Choose Salary Settled or Waived Off.',422);
    $kind=$settlement==='settled'?4:5;
    if($notes==='')json_error('Enter settlement/waiver notes.',422);
}
$pdo=db();$pdo->beginTransaction();
try{
    $person=sl_employee($pdo,$branch,$employee,true);
    $opening=sl_opening($pdo,$branch,$employee);
    if($kind===1){
        $s=$pdo->prepare('SELECT MIN(entry_date) FROM employee_salary_ledger WHERE branch_id=:b AND employee_id=:e AND entry_type<>1');
        $s->execute([':b'=>$branch,':e'=>$employee]);$first=$s->fetchColumn();
        if($first!==null && $first!==false && $day>=(string)$first) json_error('Opening balance date must be before the first advance, return or settlement.',422);
        if($opening){
            if(!in_array(ACTION_UPDATE,$access['actions'],true)) json_error('Update permission is required to change an existing opening balance.',403);
            day_lock_guard($pdo,$branch,(string)$opening['entry_date'],'Changing this opening balance');
            $s=$pdo->prepare('UPDATE employee_salary_ledger SET entry_date=:day,amount=:amount,opening_side=:side,updated_by=:by,updated_at=NOW() WHERE id=:id AND branch_id=:b');
            $s->execute([':day'=>$day,':amount'=>$amount,':side'=>$side,':by'=>(int)$user['id'],':id'=>$opening['id'],':b'=>$branch]);
            $id=(int)$opening['id'];
        }else{
            if(!in_array(ACTION_CREATE,$access['actions'],true)) json_error('Create permission is required to set opening balance.',403);
            $s=$pdo->prepare(sl_entry_sql());
            $s->execute([':branch'=>$branch,':employee'=>$employee,':opening_key'=>$employee,':day'=>$day,
              ':kind'=>1,':side'=>$side,':amount'=>$amount,':mode'=>null,':bank'=>null,':reference'=>null,
              ':cheque'=>null,':notes'=>$notes?:null,':user'=>(int)$user['id'],':user_update'=>(int)$user['id']]);
            $id=(int)$pdo->lastInsertId();
        }
    }else{
        if((int)$person['status']!==1 && $kind===2)json_error('Cannot give a new salary advance to an inactive employee.',422);
        if(in_array($kind,[3,4,5],true)){
            $outstanding=sl_balance_to($pdo,$branch,$employee,$day);
            if($outstanding<sl_cents($amount))json_error('Amount exceeds the outstanding advance as of this date (₹'.number_format(max(0,$outstanding)/100,2).').',422);
        }
        $s=$pdo->prepare(sl_entry_sql());
        $s->execute([':branch'=>$branch,':employee'=>$employee,':opening_key'=>null,':day'=>$day,
          ':kind'=>$kind,':side'=>0,':amount'=>$amount,':mode'=>$cash['mode'],':bank'=>$cash['bank'],
          ':reference'=>$cash['ref'],':cheque'=>$cash['cheque'],':notes'=>$notes?:null,
          ':user'=>(int)$user['id'],':user_update'=>(int)$user['id']]);
        $id=(int)$pdo->lastInsertId();
    }
    $pdo->commit();
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
// Audited after commit, consistent with existing project audit conventions.
audit_log((int)$user['id'],($kind===1&&$opening)?ACTION_UPDATE:ACTION_CREATE,[
 'company_id'=>(int)($user['company_id']??0) ?: null,'branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],'record_id'=>$id,
 'new_data'=>['employee_id'=>$employee,'entry_date'=>$day,'entry_type'=>$kind,'amount'=>$amount,
              'opening_side'=>$side,'payment_mode'=>$cash['mode']]]);
json_success($kind===1?'Opening balance saved.':($kind===2?'Salary advance saved.':($kind===3?'Advance return recorded.':'Salary settlement saved.')),['id'=>$id]);
