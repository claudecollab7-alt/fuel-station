<?php
/** Fuel Station ERP | Outstanding Loans and loan-specific repayments. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function ol_fail(string $message, int $http = 422): never { throw new RuntimeException($message, $http); }
function ol_date($v): string {
    $v = trim((string)$v);
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) ol_fail('Enter a valid date.');
    return $v;
}
function ol_money($v, bool $allowZero = false): string {
    if (!is_string($v) && !is_numeric($v)) ol_fail('Enter a valid amount.');
    $v=trim((string)$v);
    if (!preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/D',$v)) ol_fail('Enter an amount with up to two decimals.');
    $c=(int)round((float)$v*100);
    if ($c<($allowZero?0:1) || $c>99999999999999) ol_fail('Amount is outside the allowed range.');
    return number_format($c/100,2,'.','');
}
function ol_cents($x): int { return erp_calc_cents((float)$x); }
function ol_clean($v, int $max): string {
    if (!is_scalar($v) && $v!==null) ol_fail('Invalid text.');
    $s=trim((string)($v??''));
    if (mb_strlen($s,'UTF-8')>$max) ol_fail('Text is too long.');
    return $s;
}
function ol_branch(array $user, PDO $db): array {
    if ((int)($user['role_type']??0)===2) ol_fail('A business-branch login is required.',403);
    $branch=(int)($user['branch_id']??0);
    if ($branch<1) ol_fail('No business branch is assigned.',403);
    $q=$db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch]); $company=(int)$q->fetchColumn();
    if ($company<1) ol_fail('Business branch not active.',403);
    return [$branch,$company];
}
function ol_day(PDO $db,int $branch,?string $date=null): array {
    $q=$db->prepare('SELECT id,business_date FROM operational_days WHERE branch_id=? AND status=1'.($date!==null?' AND business_date=?':'').' ORDER BY business_date DESC,id DESC LIMIT 1 FOR UPDATE');
    $q->execute($date!==null?[$branch,$date]:[$branch]); $row=$q->fetch(PDO::FETCH_ASSOC);
    if (!$row) ol_fail('Open your operational day before posting a loan payment.',409);
    return $row;
}
function ol_loan(PDO $db,int $branch,int $id,bool $lock=false): array {
    if ($id<1) ol_fail('Select a valid loan.');
    $q=$db->prepare("SELECT l.*,p.party_name,p.status AS party_status FROM loan_entries l JOIN loan_parties p ON p.id=l.party_id AND p.branch_id=l.branch_id WHERE l.branch_id=? AND l.id=? AND l.entry_type='LOAN' LIMIT 1".($lock?' FOR UPDATE':''));
    $q->execute([$branch,$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if (!$r || (int)$r['status']!==1) ol_fail('Loan is no longer active. Reload the page.',409);
    return $r;
}
function ol_paid(PDO $db,int $branch,int $loanId,?string $through=null): int {
    $sql="SELECT COALESCE(SUM(amount),0) FROM loan_entries WHERE branch_id=? AND loan_id=? AND entry_type='PAYMENT' AND status=1";
    $params=[$branch,$loanId];
    if ($through!==null){$sql.=' AND entry_date<=?';$params[]=$through;}
    $q=$db->prepare($sql);$q->execute($params);
    return ol_cents($q->fetchColumn());
}
function ol_methods(PDO $db,int $company): array {
    $q=$db->prepare('SELECT id,method_name,method_code,requires_reference FROM payment_methods WHERE status=1 AND (company_id IS NULL OR company_id=?) ORDER BY method_name,id');
    $q->execute([$company]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function ol_audit(PDO $db,int $company,int $branch,int $actor,int $action,int $id,$old,$new): void {
    $q=$db->prepare("SELECT id FROM menus WHERE menu_path='loan-outstanding.php' LIMIT 1");$q->execute();$menu=(int)$q->fetchColumn();
    $db->prepare('INSERT INTO audit_logs(company_id,branch_id,user_id,menu_id,action_id,record_id,old_data,new_data,created_at) VALUES(?,?,?,?,?,?,?,?,NOW())')
      ->execute([$company,$branch,$actor,$menu?:null,$action,$id,$old===null?null:json_encode($old,JSON_UNESCAPED_UNICODE),$new===null?null:json_encode($new,JSON_UNESCAPED_UNICODE)]);
}
function ol_list(PDO $db,int $branch,int $company,string $from,string $to,int $party,string $direction): array {
    $sql="SELECT l.id,l.party_id,l.entry_date,l.direction,l.amount,l.interest_amount,l.due_date,l.notes,l.reference_no,
      p.party_name,COALESCE(a.total,0) AS paid_amount
      FROM loan_entries l JOIN loan_parties p ON p.id=l.party_id AND p.branch_id=l.branch_id
      LEFT JOIN (
        SELECT loan_id,SUM(amount) AS total FROM loan_entries
        WHERE branch_id=? AND entry_type='PAYMENT' AND status=1 AND loan_id IS NOT NULL GROUP BY loan_id
      ) a ON a.loan_id=l.id
      WHERE l.branch_id=? AND l.entry_type='LOAN' AND l.status=1 AND l.entry_date BETWEEN ? AND ?";
    $params=[$branch,$branch,$from,$to];
    if ($party>0) {$sql.=' AND l.party_id=?';$params[]=$party;}
    if ($direction!=='ALL'){$sql.=' AND l.direction=?';$params[]=$direction;}
    $sql.=' ORDER BY l.entry_date DESC,l.id DESC LIMIT 5001';
    $q=$db->prepare($sql);$q->execute($params);$results=$q->fetchAll(PDO::FETCH_ASSOC);
    if (count($results)>5000) ol_fail('Too many loans. Select a shorter date range.',409);
    $items=[];$taken=0;$given=0;$paid=0;$count=0;
    foreach ($results as $r) {
       $r['party_ref']=encryptReference('loan-party',(int)$r['party_id']);
       $principal=ol_cents($r['amount']);$interest=ol_cents($r['interest_amount']);
       $final=erp_calc_loan_total_cents($principal,$interest);$received=ol_cents($r['paid_amount']);$pending=erp_calc_due_cents($final,$received);
       if ($pending===0) continue;
       $r['loan_no']='LN-'.str_replace('-','',$r['entry_date']).'-'.str_pad((string)$r['id'],5,'0',STR_PAD_LEFT);
       $r['final_amount']=number_format($final/100,2,'.','');
       $r['paid_amount']=number_format($received/100,2,'.','');
       $r['pending_amount']=number_format($pending/100,2,'.','');
       $items[]=$r;$count++;$paid+=$received;
       if ($r['direction']==='TAKEN')$taken+=$pending;else $given+=$pending;
    }
    $q=$db->prepare('SELECT id,party_name,status FROM loan_parties WHERE branch_id=? ORDER BY party_name,id LIMIT 5000');
    $q->execute([$branch]);$parties=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT business_date FROM operational_days WHERE branch_id=? AND status=1 ORDER BY business_date DESC,id DESC LIMIT 1');
    $q->execute([$branch]);$day=$q->fetchColumn();
    return ['rows'=>$items,'parties'=>$parties,'payment_methods'=>ol_methods($db,$company),
       'business_date'=>$day?:null,'totals'=>['count'=>$count,'pending_taken'=>number_format($taken/100,2,'.',''),
       'pending_given'=>number_format($given/100,2,'.',''),'pending_total'=>number_format(($taken+$given)/100,2,'.','')],
       'loan_date_to'=>$to];
}

try {
    $method=request_method();$input=$method==='POST'?request_data():[];
    $op=$method==='POST'?(string)($input['operation']??''):(string)($_GET['view']??'outstanding');
    $action=match($op){'pay_loan'=>ACTION_POST,'edit_loan'=>ACTION_UPDATE,'reverse_loan'=>ACTION_DELETE,default=>ACTION_VIEW};
    $access=require_permission('loan-outstanding.php',$action);$db=db();
    [$branch,$company]=ol_branch($access['user'],$db);$actor=(int)$access['user']['id'];
    if ($method==='GET') {
      if ($op!=='outstanding') ol_fail('Unknown request.',404);
      $from=ol_date($_GET['from']??'');$to=ol_date($_GET['to']??'');if ($from>$to) ol_fail('Start Date must not exceed End Date.');
      $party=(int)($_GET['party_id']??0);if ($party<0) ol_fail('Invalid party.');
      $type=strtoupper((string)($_GET['loan_type']??'ALL'));if (!in_array($type,['ALL','TAKEN','GIVEN'],true)) ol_fail('Invalid loan type.');
      $res=ol_list($db,$branch,$company,$from,$to,$party,$type);
      $res['allowed_actions']=$access['actions'];
      json_success('Outstanding loans loaded.',$res);
    }
    if ($method!=='POST') ol_fail('Unsupported method.',405);
    if ($op==='pay_loan') {
       $id=(int)($input['loan_id']??0);$amount=ol_money($input['amount']??null);
       $date=ol_date($input['payment_date']??'');if($date>(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d'))ol_fail('Payment date cannot be in the future.');$methodId=(int)($input['payment_method_id']??0);
       $ref=ol_clean($input['reference_no']??'',100);$note=ol_clean($input['notes']??'',500);
       $token=trim((string)($input['request_token']??''));
       if (!preg_match('/^[a-f0-9-]{36}$/iD',$token)) ol_fail('Invalid payment token. Reload and try again.');
       $methods=ol_methods($db,$company);$methodRow=null;
       foreach($methods as $m) if ((int)$m['id']===$methodId) {$methodRow=$m;break;}
       if (!$methodRow) ol_fail('Choose a valid payment method.');
       if ((int)$methodRow['requires_reference']===1 && $ref==='') ol_fail('Payment reference number is required.');
       $db->beginTransaction();
       try {
          $loan=ol_loan($db,$branch,$id,true);
          $day=ol_day($db,$branch,$date);
          if ($date!==$day['business_date']) ol_fail('Loan payment date must match the open business date.',409);
          if ($date<$loan['entry_date']) ol_fail('Payment date cannot be earlier than loan date.',409);
          if (!(int)$loan['party_status']) ol_fail('Reactivate this loan party before receiving or making a payment.',409);
          $final=ol_cents($loan['amount'])+ol_cents($loan['interest_amount']);
          $paid=ol_paid($db,$branch,$id);$cents=ol_cents($amount);
          if ($paid+$cents>$final) ol_fail('Amount exceeds the loan pending amount. Refresh and try again.',409);
          $direction=$loan['direction']==='TAKEN'?'GIVEN':'TAKEN';
          $q=$db->prepare("INSERT INTO loan_entries (branch_id,party_id,loan_id,entry_date,entry_type,direction,amount,payment_method_id,reference_no,request_token,notes,created_by,status)
              VALUES (?,?,?,?, 'PAYMENT',?,?,?,?,?,?,?,1)");
          $q->execute([$branch,$loan['party_id'],$id,$date,$direction,$amount,$methodId,$ref?:null,$token,$note?:null,$actor]);
          $payment=(int)$db->lastInsertId();
          ol_audit($db,$company,$branch,$actor,ACTION_POST,$payment,null,['loan_id'=>$id,'amount'=>$amount,'direction'=>$direction,'reference_no'=>$ref]);
          $db->commit();
       } catch(Throwable $e) {if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')ol_fail('This payment request was already recorded. Refresh the list.',409);throw $e;}
       json_success('Loan payment posted.',['payment_id'=>$payment]);
    }
    if ($op==='edit_loan') {
       $id=(int)($input['loan_id']??0);$interest=ol_money($input['interest_amount']??0,true);
       $due=trim((string)($input['due_date']??''));if($due!=='')$due=ol_date($due);
       $notes=ol_clean($input['notes']??'',500);
       $db->beginTransaction();
       try {
          $loan=ol_loan($db,$branch,$id,true);
          day_lock_guard($db,$branch,(string)$loan['entry_date'],'Editing this loan');
          if($due!==''&&$due<$loan['entry_date']) ol_fail('Due date cannot be earlier than loan date.');
          $final=ol_cents($loan['amount'])+ol_cents($interest);
          $paid=ol_paid($db,$branch,$id);
          if($paid>$final) ol_fail('Final loan amount cannot be lower than payments already posted.',409);
          $q=$db->prepare("UPDATE loan_entries SET interest_amount=?,due_date=?,notes=?,updated_by=?,updated_at=NOW() WHERE branch_id=? AND id=? AND status=1 AND entry_type='LOAN'");
          $q->execute([$interest,$due?:null,$notes?:null,$actor,$branch,$id]);
          ol_audit($db,$company,$branch,$actor,ACTION_UPDATE,$id,
              ['interest_amount'=>$loan['interest_amount'],'due_date'=>$loan['due_date'],'notes'=>$loan['notes']],
              ['interest_amount'=>$interest,'due_date'=>$due,'notes'=>$notes]);
          $db->commit();
       } catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
       json_success('Loan interest and details updated.');
    }
    if ($op==='reverse_loan') {
       $id=(int)($input['loan_id']??0);
       $db->beginTransaction();
       try {
          $loan=ol_loan($db,$branch,$id,true);
          ol_day($db,$branch);day_lock_guard($db,$branch,(string)$loan['entry_date'],'Deleting this loan');
          $q=$db->prepare("SELECT COUNT(*) FROM loan_entries WHERE branch_id=? AND loan_id=? AND entry_type='PAYMENT' AND status=1");
          $q->execute([$branch,$id]);
          if ((int)$q->fetchColumn()>0) ol_fail('This loan has posted payments. Reverse those payments first; deletion is blocked.',409);
          $db->prepare("UPDATE loan_entries SET status=2,reversed_by=?,reversed_at=NOW() WHERE branch_id=? AND id=? AND status=1 AND entry_type='LOAN'")->execute([$actor,$branch,$id]);
          ol_audit($db,$company,$branch,$actor,ACTION_DELETE,$id,['status'=>1],['status'=>2]);
          $db->commit();
       } catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
       json_success('Loan reversed. Historical entry is retained.');
    }
    ol_fail('Unknown operation.',404);
} catch(PDOException $e){error_log('Outstanding Loans SQL: '.$e->getMessage());json_error('Unable to process loan record. Check Loans migration and server logs.',500);}
  catch(RuntimeException $e){$n=(int)$e->getCode();json_error($e->getMessage(),$n>=400&&$n<=499?$n:422);}
