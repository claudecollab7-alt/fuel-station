<?php
/** Fuel Station ERP | Credits Sales > Credit Payment Collections.
 * Uses the original collections/payment_allocations tables, not a duplicate ledger.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function cp_fail(string $message, int $code = 422): never {
    throw new RuntimeException($message, $code);
}
function cp_id(mixed $value, string $label): int {
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) cp_fail('Select a valid ' . $label . '.');
    return (int)$id;
}
function cp_date(mixed $value, string $label): string {
    $value = (string)$value;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) cp_fail('Select a valid ' . $label . '.');
    return $value;
}
function cp_today(): string {
    return (new DateTimeImmutable('now', new DateTimeZone((string)env_value('APP_TIMEZONE', 'Asia/Kolkata'))))->format('Y-m-d');
}
function cp_now(): string {
    return (new DateTimeImmutable('now', new DateTimeZone((string)env_value('APP_TIMEZONE', 'Asia/Kolkata'))))->format('Y-m-d H:i:s');
}
function cp_amount(mixed $value): string {
    $value = trim((string)$value);
    if (!preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/D', $value) || (float)$value <= 0) {
        cp_fail('Enter a valid payment amount greater than zero.');
    }
    [$whole,$fraction]=array_pad(explode('.',$value,2),2,'');
    return $whole.'.'.str_pad($fraction,2,'0');
}
function cp_branch(PDO $db, array $user): array {
    if ((int)($user['role_type'] ?? 0) === 2) cp_fail('Please use a business branch login.', 403);
    $branch = (int)($user['branch_id'] ?? 0);
    if ($branch <= 0) cp_fail('No active branch assigned to this account.', 403);
    $q = $db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch]);
    $company = $q->fetchColumn();
    if (!$company) cp_fail('The branch or company is inactive.', 403);
    return [$branch, (int)$company];
}
function cp_options(PDO $db, int $branch, int $company, array $access): array {
    $q = $db->prepare('SELECT id,name,status FROM indent_groups WHERE branch_id=? ORDER BY name,id');
    $q->execute([$branch]); $customers = $q->fetchAll(PDO::FETCH_ASSOC);
    $q = $db->prepare('SELECT id,name,user_id FROM employees WHERE branch_id=? AND status=1 ORDER BY name,id');
    $q->execute([$branch]); $employees = $q->fetchAll(PDO::FETCH_ASSOC);
    $q = $db->prepare("SELECT id,method_name,method_code,requires_reference FROM payment_methods WHERE status=1 AND (company_id=? OR company_id IS NULL) AND method_code IN ('CASH','CARD','CHEQUE','UPI') ORDER BY FIELD(method_code,'CASH','CARD','CHEQUE','UPI'),id");
    $q->execute([$company]); $methods = $q->fetchAll(PDO::FETCH_ASSOC);
    // Credit collections use four modes; UPI is presented as Wallet (PayTm, PhonePe ...).
    foreach($methods as &$m){if($m['method_code']==='UPI')$m['method_name']='Wallet';}unset($m);
    $q = $db->prepare('SELECT id,wallet_name AS name FROM wallet_accounts WHERE branch_id=? AND status=1 ORDER BY wallet_name,id');
    $q->execute([$branch]); $wallets = $q->fetchAll(PDO::FETCH_ASSOC);
    $q = $db->prepare('SELECT id,machine_name AS name FROM swiping_machines WHERE branch_id=? AND status=1 ORDER BY machine_name,id');
    $q->execute([$branch]); $cards = $q->fetchAll(PDO::FETCH_ASSOC);
    $q = $db->prepare('SELECT id,bank_name,account_number FROM bank_accounts WHERE branch_id=? AND status=1 ORDER BY bank_name,id');
    $q->execute([$branch]); $banks = array_map(static fn(array $b):array=>['id'=>$b['id'],'name'=>$b['bank_name'].' ····'.substr((string)$b['account_number'],-4)],$q->fetchAll(PDO::FETCH_ASSOC));
    $today = cp_today();
    $q = $db->prepare('SELECT status FROM operational_days WHERE branch_id=? AND business_date=? LIMIT 1');
    $q->execute([$branch,$today]);
    return ['customers'=>$customers, 'employees'=>$employees, 'payment_methods'=>$methods,'wallets'=>$wallets,'cards'=>$cards,'banks'=>$banks,
      'today'=>$today, 'day_open'=>((int)$q->fetchColumn() === 1),
      'logged_in_user_id'=>(int)($access['user']['id'] ?? 0),
      'allowed_actions'=>array_values(array_map('intval',$access['actions']))];
}
function cp_list(PDO $db, int $branch, array $get): array {
    $today = cp_today();
    $to = cp_date($get['to'] ?? $today, 'end date');
    $from = cp_date($get['from'] ?? substr($today,0,8).'01', 'start date');
    if ($from > $to) cp_fail('Start Date cannot be later than End Date.');
    if ((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days > 366) cp_fail('Select a date range of up to 366 days.');
    $group = isset($get['group_id']) && (string)$get['group_id'] !== '' ? cp_id($get['group_id'],'credit customer') : null;
    if ($group !== null) {
        $q=$db->prepare('SELECT id FROM indent_groups WHERE id=? AND branch_id=?');$q->execute([$group,$branch]);
        if (!$q->fetchColumn()) cp_fail('Credit customer not found in this branch.',404);
    }
    $where='c.branch_id=? AND ig.branch_id=? AND c.indent_group_id IS NOT NULL AND c.received_at >= ? AND c.received_at < ?';
    $upper=(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d').' 00:00:00';
    $params=[$branch,$branch,$from.' 00:00:00',$upper];
    if ($group!==null){$where.=' AND c.indent_group_id=?';$params[]=$group;}
    $tot=$db->prepare("SELECT COUNT(*) AS record_count, COALESCE(SUM(CASE WHEN c.status=1 THEN c.amount ELSE 0 END),0) AS posted_total,
         COALESCE(SUM(CASE WHEN c.status=2 THEN c.amount ELSE 0 END),0) AS reversed_total,
         COALESCE(SUM(CASE WHEN c.status=3 THEN c.amount ELSE 0 END),0) AS pending_total
         FROM collections c JOIN indent_groups ig ON ig.id=c.indent_group_id WHERE $where");
    $tot->execute($params);$totals=$tot->fetch(PDO::FETCH_ASSOC);
    $sql="SELECT c.id,c.indent_group_id,ig.name AS customer_name,c.receipt_no,c.received_at,c.amount,c.status,
           e.name AS cashier,
           EXISTS(SELECT 1 FROM payment_allocations b WHERE b.collection_id=c.id AND b.clearing_status=3) AS bounced,
           COALESCE(pay.modes,'—') AS modes,COALESCE(pay.reference_no,'') AS reference_no
          FROM collections c
          INNER JOIN indent_groups ig ON ig.id=c.indent_group_id
          LEFT JOIN employees e ON e.id=c.received_by
          LEFT JOIN (
             SELECT pa.collection_id,
                GROUP_CONCAT(DISTINCT CONCAT(IF(pm.method_code='UPI','Wallet',pm.method_name),COALESCE(CONCAT(' - ',COALESCE(w.wallet_name,sm.machine_name)),'')) ORDER BY pm.method_name SEPARATOR ' + ') AS modes,
                GROUP_CONCAT(DISTINCT NULLIF(pa.reference_no,'') ORDER BY pa.reference_no SEPARATOR ', ') AS reference_no
             FROM payment_allocations pa INNER JOIN payment_methods pm ON pm.id=pa.payment_method_id
             LEFT JOIN wallet_accounts w ON w.id=pa.wallet_id LEFT JOIN swiping_machines sm ON sm.id=pa.card_machine_id
             WHERE pa.collection_id IS NOT NULL
             GROUP BY pa.collection_id
          ) pay ON pay.collection_id=c.id
          WHERE $where ORDER BY c.received_at DESC,c.id DESC LIMIT 500";
    $q=$db->prepare($sql);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
    return ['rows'=>$rows, 'totals'=>['count'=>(int)$totals['record_count'],
      'posted'=>(string)$totals['posted_total'],'reversed'=>(string)$totals['reversed_total'],'pending'=>(string)$totals['pending_total']],
      'truncated'=>(int)$totals['record_count'] > 500, 'from'=>$from, 'to'=>$to];
}
function cp_detail(PDO $db,int $branch,mixed $id): array {
    $id=cp_id($id,'receipt');
    $q=$db->prepare('SELECT c.*,ig.name AS customer_name,e.name AS cashier FROM collections c
       INNER JOIN indent_groups ig ON ig.id=c.indent_group_id AND ig.branch_id=?
       LEFT JOIN employees e ON e.id=c.received_by WHERE c.id=? AND c.branch_id=? LIMIT 1');
    $q->execute([$branch,$id,$branch]);$row=$q->fetch(PDO::FETCH_ASSOC);
    if (!$row)cp_fail('Payment receipt not found in this branch.',404);
    $q=$db->prepare("SELECT pa.amount,pa.reference_no,pa.clearing_status,CONCAT(IF(pm.method_code='UPI','Wallet',pm.method_name),COALESCE(CONCAT(' - ',COALESCE(w.wallet_name,sm.machine_name)),''),IF(pa.cheque_no IS NULL,'',CONCAT(' - Cheque ',pa.cheque_no,' / ',DATE_FORMAT(pa.cheque_date,'%d-%m-%Y'),COALESCE(CONCAT(' / ',ba.bank_name),'')))) AS method_name
       FROM payment_allocations pa INNER JOIN payment_methods pm ON pm.id=pa.payment_method_id
       LEFT JOIN wallet_accounts w ON w.id=pa.wallet_id LEFT JOIN swiping_machines sm ON sm.id=pa.card_machine_id LEFT JOIN bank_accounts ba ON ba.id=pa.cheque_bank_account_id WHERE pa.collection_id=? ORDER BY pa.id");
    $q->execute([$id]);$row['allocations']=$q->fetchAll(PDO::FETCH_ASSOC);
    return $row;
}
function cp_save(PDO $db,int $branch,int $company,array $user,array $raw,int $menuId): never {
    $mode=(string)($raw['entry_mode']??'');
    if(!in_array($mode,['date','customer'],true))cp_fail('Select By Date or By Customer.');
    $token=strtolower(trim((string)($raw['request_token']??'')));
    if(!preg_match('/^[a-f0-9]{32}$/D',$token))cp_fail('Invalid save token. Refresh the form and try again.');
    $employee=cp_id($raw['employee_id']??null,'receiving cashier/employee');
    $q=$db->prepare('SELECT id FROM employees WHERE id=? AND branch_id=? AND status=1');$q->execute([$employee,$branch]);
    if(!$q->fetchColumn())cp_fail('The receiving employee is not active in this branch.',409);
    $time=trim((string)($raw['time']??''));
    if(!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time))cp_fail('Enter a valid payment time.');
    $fixedCustomer=$mode==='customer'?cp_id($raw['group_id']??null,'credit customer'):null;
    $fixedDate=$mode==='date'?cp_date($raw['date']??null,'payment date'):null;
    $rows=$raw['rows']??null;
    if(!is_array($rows)||count($rows)<1||count($rows)>50)cp_fail('Enter 1 to 50 payment rows.');
    $prepared=[];$dates=[];$customers=[];$methods=[];
    foreach ($rows as $i=>$r){
        if(!is_array($r))cp_fail('Invalid payment row.');
        $rowNo=count($prepared)+1;
        $date=$fixedDate??cp_date($r['date']??null,'date on row '.$rowNo);
        if($date>cp_today())cp_fail('Payment row '.$rowNo.' cannot use a future date.');
        $receivedAt=$date.' '.$time.':00';
        if($receivedAt>cp_now())cp_fail('Payment time on row '.$rowNo.' cannot be in the future.');
        $group=$fixedCustomer??cp_id($r['group_id']??null,'customer on row '.$rowNo);
        $method=cp_id($r['method_id']??null,'payment method on row '.$rowNo);
        $amount=cp_amount($r['amount']??'');
        $reference=trim((string)($r['reference_no']??''));
        if(mb_strlen($reference)>100||preg_match('/[\x00-\x1f\x7f]/',$reference))cp_fail('Invalid reference on row '.$rowNo.'.');
        $wallet=($r['wallet_id']??'')===''?null:cp_id($r['wallet_id'],'wallet on row '.$rowNo);
        $card=($r['card_machine_id']??'')===''?null:cp_id($r['card_machine_id'],'card on row '.$rowNo);
        $chequeNo=trim((string)($r['cheque_no']??''));
        $chequeDate=trim((string)($r['cheque_date']??''))===''?null:cp_date($r['cheque_date'],'cheque date on row '.$rowNo);
        $chequeBank=($r['cheque_bank_id']??'')===''?null:cp_id($r['cheque_bank_id'],'bank on row '.$rowNo);
        if(mb_strlen($chequeNo)>40||preg_match('/[\x00-\x1f\x7f]/',$chequeNo))cp_fail('Invalid cheque number on row '.$rowNo.'.');
        $customers[$group]=true;$methods[$method]=true;$dates[$date]=true;
        $counts=erp_calc_cash_denominations($r['denominations']??null,$amount);
        $prepared[]=['denominations'=>$counts,'group_id'=>$group,'date'=>$date,'at'=>$receivedAt,'method_id'=>$method,'amount'=>$amount,'reference'=>$reference,'wallet'=>$wallet,'card'=>$card,'cheque_no'=>$chequeNo,'cheque_date'=>$chequeDate,'cheque_bank'=>$chequeBank,'row'=>$rowNo];
    }
    $db->beginTransaction();
    // Lock each relevant business day in deterministic order to prevent mid-save day closing.
    $dateKeys=array_keys($dates);sort($dateKeys,SORT_STRING);$dayIds=[];
    $dayQuery=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? FOR UPDATE');
    foreach($dateKeys as $date){
        $dayQuery->execute([$branch,$date]);$day=$dayQuery->fetch(PDO::FETCH_ASSOC);
        if(!$day||(int)$day['status']!==1)cp_fail('Business day '.$date.' is not open. Open it before collecting payment.',409);
        $dayIds[$date]=(int)$day['id'];
    }
    $q=$db->prepare('SELECT id,status FROM indent_groups WHERE id=? AND branch_id=? FOR UPDATE');
    $ids=array_keys($customers);sort($ids,SORT_NUMERIC);
    foreach($ids as $id){$q->execute([$id,$branch]);$group=$q->fetch(PDO::FETCH_ASSOC);
        if(!$group||(int)$group['status']!==1)cp_fail('An inactive or invalid customer was selected.',409);
    }
    $q=$db->prepare("SELECT id,method_code,requires_reference FROM payment_methods WHERE id=? AND status=1 AND (company_id=? OR company_id IS NULL) AND method_code IN ('CASH','CARD','CHEQUE','UPI')");
    $methodData=[];
    foreach(array_keys($methods) as $id){$q->execute([$id,$company]);$m=$q->fetch(PDO::FETCH_ASSOC);
        if(!$m)cp_fail('An inactive or unsupported payment mode was selected.',409);
        $methodData[$id]=$m;
    }
    foreach($prepared as $i=>$entry){
        if($entry['denominations']!==null&&$methodData[$entry['method_id']]['method_code']!=='CASH')cp_fail('Denominations are only for cash payments.');
        $code=$methodData[$entry['method_id']]['method_code'];$n=$entry['row'];
        // Only the fields of the chosen mode are kept; the rest must be empty.
        if($code!=='UPI'&&$entry['wallet']!==null)cp_fail('Wallet applies only to Wallet payments (row '.$n.').');
        if($code!=='CARD'&&$entry['card']!==null)cp_fail('Card applies only to Card payments (row '.$n.').');
        if($code!=='CHEQUE'&&($entry['cheque_no']!==''||$entry['cheque_date']!==null||$entry['cheque_bank']!==null))cp_fail('Cheque details apply only to Cheque payments (row '.$n.').');
        if($code==='UPI'){if($entry['wallet']===null)cp_fail('Select a wallet on row '.$n.'.');
            $c=$db->prepare('SELECT 1 FROM wallet_accounts WHERE id=? AND branch_id=? AND status=1');$c->execute([$entry['wallet'],$branch]);if(!$c->fetchColumn())cp_fail('Invalid wallet on row '.$n.'.');}
        if($code==='CARD'){if($entry['card']===null)cp_fail('Select a card on row '.$n.'.');
            $c=$db->prepare('SELECT 1 FROM swiping_machines WHERE id=? AND branch_id=? AND status=1');$c->execute([$entry['card'],$branch]);if(!$c->fetchColumn())cp_fail('Invalid card on row '.$n.'.');}
        if($code==='CHEQUE'){if($entry['cheque_no']==='')cp_fail('Enter cheque number on row '.$n.'.');
            if($entry['cheque_date']===null)cp_fail('Select cheque date on row '.$n.'.');
            if($entry['cheque_bank']===null)cp_fail('Select bank on row '.$n.'.');
            $c=$db->prepare('SELECT 1 FROM bank_accounts WHERE id=? AND branch_id=? AND status=1');$c->execute([$entry['cheque_bank'],$branch]);if(!$c->fetchColumn())cp_fail('Invalid bank on row '.$n.'.');}
    }
    $check=$db->prepare('SELECT id FROM collections WHERE branch_id=? AND receipt_no=? LIMIT 1');
    $insert=$db->prepare('INSERT INTO collections (branch_id,operational_day_id,indent_group_id,received_by,receipt_no,amount,received_at,status,denominations_json) VALUES (?,?,?,?,?,?,?,?,?)');
    $allocation=$db->prepare('INSERT INTO payment_allocations (collection_id,payment_method_id,amount,reference_no,reference_date,wallet_id,card_machine_id,cheque_no,cheque_date,cheque_bank_account_id,clearing_status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $saved=[];
    foreach($prepared as $i=>$entry){
        // Same browser submission always creates identical receipt numbers; retried saves cannot double-post.
        $receipt='CP-'.str_replace('-','',$entry['date']).'-'.strtoupper(substr(hash('sha256',$token.':'.$i),0,16));
        $check->execute([$branch,$receipt]);
        if($check->fetchColumn())cp_fail('This payment batch was already posted. Reload the payment history before submitting again.',409);
        $isCheque=$methodData[$entry['method_id']]['method_code']==='CHEQUE';
        // A cheque is Pending (receipt status 3) and does not reduce the customer's balance until it is marked Cleared.
        $insert->execute([$branch,$dayIds[$entry['date']],$entry['group_id'],$employee,$receipt,$entry['amount'],$entry['at'],$isCheque?3:1,$entry['denominations']===null?null:json_encode($entry['denominations'],JSON_THROW_ON_ERROR)]);
        $id=(int)$db->lastInsertId();
        $allocation->execute([$id,$entry['method_id'],$entry['amount'],$entry['reference']?:null,$entry['date'],$entry['wallet'],$entry['card'],$entry['cheque_no']?:null,$entry['cheque_date'],$entry['cheque_bank'],$isCheque?1:2]);
        $saved[]=['id'=>$id,'receipt_no'=>$receipt];
    }
    audit_log((int)$user['id'],ACTION_RECEIVE_PAYMENT,[
      'company_id'=>$company,'branch_id'=>$branch,'menu_id'=>$menuId,
      'new_data'=>['operation'=>'bulk_collect','count'=>count($saved),'receipt_ids'=>array_column($saved,'id'),'denominations'=>array_column($prepared,'denominations')]
    ]);
    $db->commit();
    json_success(count($saved).' payment(s) collected successfully.',['saved'=>$saved,'count'=>count($saved)]);
}
function cp_reverse(PDO $db,int $branch,int $company,array $user,array $raw,int $menuId): never {
    $id=cp_id($raw['receipt_id']??null,'receipt');
    $reason=trim((string)($raw['reason']??''));
    if(mb_strlen($reason)<5||mb_strlen($reason)>255||preg_match('/[\x00-\x1f\x7f]/',$reason))cp_fail('Enter a reason of 5 to 255 characters.');
    $db->beginTransaction();
    $q=$db->prepare('SELECT c.*,od.status AS day_status,od.business_date FROM collections c JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id WHERE c.id=? AND c.branch_id=? AND c.indent_group_id IS NOT NULL FOR UPDATE');
    $q->execute([$id,$branch]);$row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row)cp_fail('Payment receipt not found in this branch.',404);
    if(!in_array((int)$row['status'],[1,3],true))cp_fail('This payment is already reversed or bounced.',409);
    if((int)$row['day_status']!==1)cp_fail('Business day '.$row['business_date'].' is closed. Reopen it before reversing this payment.',409);
    $q=$db->prepare('SELECT 1 FROM day_closings WHERE operational_day_id=? AND status=1 LIMIT 1');$q->execute([$row['operational_day_id']]);
    if($q->fetchColumn())cp_fail('Business day '.$row['business_date'].' is locked. Reopen it before reversing this payment.',409);
    if($row['indent_issue_id']!==null||$row['temporary_credit_id']!==null)cp_fail('This receipt belongs to a credit slip or temporary credit. Correct the original entry instead.',409);
    $q=$db->prepare('SELECT 1 FROM collection_allocations WHERE collection_id=? LIMIT 1');$q->execute([$id]);
    if($q->fetchColumn())cp_fail('This receipt is allocated to an invoice. Undo the allocation first.',409);
    if($row['employee_shift_id']!==null){
        $q=$db->prepare('SELECT status FROM employee_shifts WHERE id=? FOR UPDATE');$q->execute([$row['employee_shift_id']]);
        if((int)$q->fetchColumn()!==1)cp_fail('This payment belongs to a finalized cashier duty. Reopen the duty first.',409);
    }
    $db->prepare('UPDATE collections SET status=2 WHERE id=? AND status IN (1,3)')->execute([$id]);
    $db->prepare('UPDATE payment_allocations SET clearing_status=4 WHERE collection_id=?')->execute([$id]);
    audit_log((int)$user['id'],ACTION_REVERSE,['company_id'=>$company,'branch_id'=>$branch,'menu_id'=>$menuId,'record_id'=>$id,
      'old_data'=>['status'=>1,'amount'=>$row['amount'],'receipt_no'=>$row['receipt_no']],'new_data'=>['operation'=>'reverse','reason'=>$reason]]);
    $db->commit();
    json_success('Payment reversed. The customer balance is restored.',['id'=>$id]);
}
function cp_cheque_status(PDO $db,int $branch,int $company,array $user,array $raw,int $menuId): never {
    $id=cp_id($raw['receipt_id']??null,'receipt');$to=(string)($raw['to']??'');
    if(!in_array($to,['cleared','bounced'],true))cp_fail('Choose Cleared or Bounced.');
    $reason=trim((string)($raw['reason']??''));
    if($to==='bounced'&&(mb_strlen($reason)<5||mb_strlen($reason)>255||preg_match('/[\x00-\x1f\x7f]/',$reason)))cp_fail('Enter a reason of 5 to 255 characters for a bounced cheque.');
    $db->beginTransaction();
    $q=$db->prepare('SELECT c.* FROM collections c WHERE c.id=? AND c.branch_id=? AND c.indent_group_id IS NOT NULL FOR UPDATE');
    $q->execute([$id,$branch]);$row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row)cp_fail('Payment receipt not found in this branch.',404);
    if(!empty($row['operational_day_id']))day_lock_guard_day($db,(int)$row['operational_day_id'],'Marking this cheque Cleared or Bounced');
    if((int)$row['status']!==3)cp_fail('Only a Pending cheque can be marked Cleared or Bounced.',409);
    $q=$db->prepare("SELECT pa.id FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.collection_id=? AND pm.method_code='CHEQUE' AND pa.clearing_status=1 FOR UPDATE");
    $q->execute([$id]);$alloc=$q->fetchAll(PDO::FETCH_COLUMN);
    if(count($alloc)!==1)cp_fail('This receipt is not a single Pending cheque.',409);
    if($to==='cleared'){
        $db->prepare('UPDATE collections SET status=1 WHERE id=? AND status=3')->execute([$id]);
        $db->prepare('UPDATE payment_allocations SET clearing_status=2,cheque_cleared_at=?,cheque_cleared_by=? WHERE id=?')->execute([cp_now(),(int)$user['id'],$alloc[0]]);
    } else {
        $db->prepare('UPDATE collections SET status=2 WHERE id=? AND status=3')->execute([$id]);
        $db->prepare('UPDATE payment_allocations SET clearing_status=3,cheque_cleared_at=?,cheque_cleared_by=? WHERE id=?')->execute([cp_now(),(int)$user['id'],$alloc[0]]);
    }
    audit_log((int)$user['id'],ACTION_UPDATE,['company_id'=>$company,'branch_id'=>$branch,'menu_id'=>$menuId,'record_id'=>$id,
      'old_data'=>['status'=>3,'clearing_status'=>1,'amount'=>$row['amount'],'receipt_no'=>$row['receipt_no']],'new_data'=>['operation'=>'cheque_'.$to,'reason'=>$reason]]);
    $db->commit();
    json_success($to==='cleared'?'Cheque marked Cleared. The customer balance is reduced.':'Cheque marked Bounced. The customer balance is unchanged.',['id'=>$id]);
}
function cp_catch(Throwable $e): never {
    if($e instanceof PDOException&&(string)$e->getCode()==='23000')json_error('A receipt number already exists. Verify the payment history before retrying.',409);
    if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());
    error_log('Credit Payment Collections: '.$e->getMessage());
    json_error('Unable to process Payment Collections. Check the server PHP log.',500);
}

$method=request_method();
if(!in_array($method,['GET','POST'],true))json_error('Method not allowed.',405);
$payload=$method==='POST'?request_data():[];
$operation=(string)($payload['operation']??'');
$access=require_permission('credit-payments.php',$method==='GET'?ACTION_VIEW:
    (in_array($operation,['bulk_collect','reverse','cheque_status'],true)?ACTION_RECEIVE_PAYMENT:0));
$db=db();
try {
    [$branch,$company]=cp_branch($db,$access['user']);
    if($method==='GET'){
        $view=(string)($_GET['view']??'options');
        if($view==='options')json_success('Payment options loaded.',cp_options($db,$branch,$company,$access));
        if($view==='list')json_success('Payment history loaded.',cp_list($db,$branch,$_GET));
        if($view==='receipt')json_success('Payment receipt loaded.',cp_detail($db,$branch,$_GET['id']??null));
        cp_fail('Invalid view.');
    }
    if($operation==='bulk_collect')cp_save($db,$branch,$company,$access['user'],$payload,(int)$access['menu']['id']);
    if($operation==='cheque_status')cp_cheque_status($db,$branch,$company,$access['user'],$payload,(int)$access['menu']['id']);
    if($operation==='reverse')cp_reverse($db,$branch,$company,$access['user'],$payload,(int)$access['menu']['id']);
    cp_fail('Unsupported operation.');
} catch(Throwable $e){
    if($db->inTransaction())$db->rollBack();
    cp_catch($e);
}
