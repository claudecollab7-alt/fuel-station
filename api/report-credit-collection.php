<?php
/** Read-only posted credit collection report. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function ccr_fail(string $message,int $code=422): never {throw new RuntimeException($message,$code);}
function ccr_date(mixed $value,string $label): string {
    if(!is_string($value)) ccr_fail('Select a valid '.$label.'.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$d || $d->format('Y-m-d')!==$value || $value<'2000-01-01') ccr_fail('Select a valid '.$label.'.');
    return $value;
}
try{
    if(request_method()!=='POST')ccr_fail('Use POST with JSON report filters. This report is read-only.',405);
    $access=require_permission('report-credit-collection.php',ACTION_VIEW);$user=$access['user'];$db=db();
    // This report is reserved for the global Premium plan role, not platform or tenant-created roles.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])ccr_fail('Credit Collection is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);
    $q=$db->prepare('SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch,$company]);if(!$q->fetchColumn())ccr_fail('Your active business and branch could not be verified.',403);
    
    $input=request_data();
    if(isset($input['export_action'])){
        $action=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))ccr_fail('Invalid report export action.',422);
        require_permission('report-credit-collection.php',$action);
        json_success('Export permission verified.');exit;
    }
    $from=ccr_date($input['from']??null,'From Date');$to=ccr_date($input['to']??null,'To Date');
    $today=(new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');
    if($from>$to)ccr_fail('From Date cannot be later than To Date.');
    if($to>$today)ccr_fail('To Date cannot be in the future.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)ccr_fail('Select a report period of up to 366 days (the existing Credit Sales Report limit).');
    $group=$input['group_id']??'';
    $params=[$branch,$from.' 00:00:00',(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d').' 00:00:00'];
    $where='c.branch_id=? AND c.received_at>=? AND c.received_at<? AND c.status=1 AND c.temporary_credit_id IS NULL';
    if($group!==''){
        $group=filter_var($group,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($group===false)ccr_fail('Invalid customer.');
        $q=$db->prepare('SELECT id FROM indent_groups WHERE id=? AND branch_id=?');$q->execute([$group,$branch]);if(!$q->fetchColumn())ccr_fail('Customer not found.',404);
        $where.=' AND c.indent_group_id=?';$params[]=$group;
    }
    $sql="SELECT c.id,c.indent_group_id,c.received_at,ig.name AS customer_name,c.amount,
      COALESCE((SELECT GROUP_CONCAT(DISTINCT s.document_no ORDER BY s.document_no SEPARATOR ', ') FROM collection_allocations ca JOIN sales s ON s.id=ca.sale_id AND s.branch_id=c.branch_id AND s.indent_group_id=c.indent_group_id AND s.document_type=2 AND s.status=2 WHERE ca.collection_id=c.id),'') AS bill_number,
      COALESCE((SELECT GROUP_CONCAT(DISTINCT CONCAT(IF(pm.method_code='UPI','Wallet',pm.method_name),COALESCE(CONCAT(' - ',w.wallet_name),''),COALESCE(CONCAT(' - ',sm.machine_name),''),IF(pa.cheque_no IS NULL,'',CONCAT(' - Cheque ',pa.cheque_no,COALESCE(DATE_FORMAT(pa.cheque_date,' / %d-%m-%Y'),''),COALESCE(CONCAT(' / ',ba.bank_name),'')))) ORDER BY pm.method_name SEPARATOR ' + ') FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id LEFT JOIN wallet_accounts w ON w.id=pa.wallet_id LEFT JOIN swiping_machines sm ON sm.id=pa.card_machine_id LEFT JOIN bank_accounts ba ON ba.id=pa.cheque_bank_account_id WHERE pa.collection_id=c.id AND pa.clearing_status IN (1,2)),'') AS mode,
      COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.collection_id=c.id AND pa.clearing_status IN (1,2) AND pm.method_code='CARD'),0.00) AS card_amount,
      COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.collection_id=c.id AND pa.clearing_status IN (1,2) AND pm.method_code='CHEQUE'),0.00) AS cheque_amount,
      COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.collection_id=c.id AND pa.clearing_status IN (1,2) AND pm.method_code IN ('CASH')),0.00) AS cash_amount,
      COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.collection_id=c.id AND pa.clearing_status IN (1,2) AND pm.method_code IN ('UPI')),0.00) AS upi_amount,
      COALESCE((SELECT SUM(pa.amount) FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.collection_id=c.id AND pa.clearing_status IN (1,2) AND pm.method_code IN ('BANK','NEFT','RTGS','IMPS')),0.00) AS bank_amount, '' AS notes FROM collections c JOIN indent_groups ig ON ig.id=c.indent_group_id AND ig.branch_id=c.branch_id WHERE $where ORDER BY c.received_at DESC,c.id DESC LIMIT 10001";
    $q=$db->prepare($sql);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
    if(count($rows)>10000)ccr_fail('Too many collections. Select a shorter date range.',413);
    $q=$db->prepare('SELECT id,name,status FROM indent_groups WHERE branch_id=? ORDER BY name,id');$q->execute([$branch]);$customers=$q->fetchAll(PDO::FETCH_ASSOC);
    json_success('Credit Collection loaded.',['rows'=>$rows,'customers'=>$customers,'from'=>$from,'to'=>$to,'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){
    if($e instanceof RuntimeException && (int)$e->getCode()>=400 && (int)$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());
    error_log('Credit Collection report: '.$e->getMessage());
    json_error('Unable to calculate Credit Collection. Check the server PHP error log and credit ledger database structure.',500);
}
