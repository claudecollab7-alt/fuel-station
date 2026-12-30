<?php
/** Fuel Station ERP - Premium Reports > Credit Customer Ledger.
 * Read-only report using the existing credit ledger calculation.
 * Opening balances, payments and slip corrections use the original authorized endpoints.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function cl_fail(string $message, int $status=422): never { throw new RuntimeException($message, $status); }
function cl_date(mixed $value, string $label): string {
    $v=trim((string)$value);
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    if (!$d || $d->format('Y-m-d')!==$v) cl_fail('Select a valid '.$label.'.');
    return $v;
}
function cl_id(mixed $value): int {
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if ($id===false) cl_fail('Select a credit customer.');
    return (int)$id;
}
function cl_cents(string|int|float $value): int {
    $s=trim((string)$value);
    if(!preg_match('/^-?\d+(?:\.\d{1,2})?$/D',$s)) cl_fail('A ledger amount could not be calculated.',500);
    $negative=str_starts_with($s,'-');$s=ltrim($s,'-');
    [$whole,$fraction]=array_pad(explode('.',$s,2),2,'');
    return ($negative?-1:1)*((int)$whole*100+(int)str_pad($fraction,2,'0'));
}
function cl_money(int $cents): string {
    return ($cents<0?'-':'').sprintf('%d.%02d',intdiv(abs($cents),100),abs($cents)%100);
}
function cl_has_column(PDO $db,string $table,string $column): bool {
    $q=$db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
    $q->execute([$table,$column]);return (int)$q->fetchColumn()>0;
}
function cl_has_table(PDO $db,string $table): bool {
    $q=$db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
    $q->execute([$table]);return (int)$q->fetchColumn()>0;
}
function cl_branch(PDO $db,array $user): array {
    if ((int)($user['role_type']??0)===2) cl_fail('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1) cl_fail('An active branch is required.',403);
    $q=$db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch]);$company=$q->fetchColumn();
    if(!$company) cl_fail('Branch or company is inactive.',403);
    return [$branch,(int)$company];
}
function cl_account(PDO $db,int $branch,int $group): array {
    $q=$db->prepare('SELECT id,name,status,credit_limit FROM indent_groups WHERE branch_id=? AND id=?');
    $q->execute([$branch,$group]);$row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row) cl_fail('Credit customer not found in this branch.',404);
    return $row;
}
function cl_pay_access(array $user): bool {
    try {
        $menu=menu_by_path('credit-customers.php');
        return in_array(ACTION_RECEIVE_PAYMENT,effective_actions_for_menu($user,$menu),true);
    } catch(Throwable $e) { return false; }
}
function cl_actions_for(array $user,string $menuPath): array {
    try { $menu=menu_by_path($menuPath);return array_map('intval',effective_actions_for_menu($user,$menu)); }
    catch(Throwable $e) {return [];}
}
function cl_today(): string {return (new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d');}
function cl_options(PDO $db,int $branch,int $company,array $user): array {
    $q=$db->prepare('SELECT id,name,status FROM indent_groups WHERE branch_id=? ORDER BY name,id');$q->execute([$branch]);
    $accounts=$q->fetchAll(PDO::FETCH_ASSOC);
    $baselines=[];if(cl_has_table($db,'credit_account_opening_balances')){$q=$db->prepare('SELECT ob.indent_group_id,ob.opening_date FROM credit_account_opening_balances ob JOIN indent_groups ig ON ig.id=ob.indent_group_id WHERE ig.branch_id=?');$q->execute([$branch]);$baselines=$q->fetchAll(PDO::FETCH_KEY_PAIR);}
    foreach($accounts as &$account){$account['ref']=encryptReference('credit-customer',(int)$account['id']);$account['opening_date']=$baselines[$account['id']]??null;}unset($account);
    $canPay=cl_pay_access($user);
    $employees=[];$methods=[];
    if($canPay){
        $q=$db->prepare('SELECT id,name FROM employees WHERE branch_id=? AND status=1 ORDER BY name,id');$q->execute([$branch]);$employees=$q->fetchAll(PDO::FETCH_ASSOC);
        $q=$db->prepare("SELECT id,method_name,method_code,requires_reference FROM payment_methods WHERE status=1 AND (company_id=? OR company_id IS NULL) AND method_code IN ('CASH','UPI','BANK','CARD','NEFT','RTGS','IMPS') ORDER BY method_name,id");
        $q->execute([$company]);$methods=$q->fetchAll(PDO::FETCH_ASSOC);
    }
    return ['customers'=>$accounts,'payment_enabled'=>$canPay,'employees'=>$employees,'payment_methods'=>$methods,'today'=>cl_today(),
      'slip_actions'=>cl_actions_for($user,'credit-slips.php'),
      'opening_actions'=>cl_actions_for($user,'credit-ledger.php'),'denomination_edit_enabled'=>$canPay&&in_array(ACTION_UPDATE,cl_actions_for($user,'credit-customers.php'),true)];
}
/** The baseline represents the balance at the END of its opening_date. */
function cl_baseline(PDO $db,int $group,string $from): array {
    if(!cl_has_table($db,'credit_account_opening_balances'))cl_fail('The existing credit opening balance table is missing. Contact the administrator.',409);
    $q=$db->prepare('SELECT opening_date,opening_amount,balance_side FROM credit_account_opening_balances WHERE indent_group_id=?');
    $q->execute([$group]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if(!$r)return [0,null,null];
    $openingDate=(string)$r['opening_date'];
    if($from<=$openingDate)cl_fail('The selected period begins on/before the saved opening balance baseline ('.$openingDate.'). Choose a later start date.',409);
    $signed=cl_cents((string)$r['opening_amount'])*((int)$r['balance_side']===2?-1:1);
    $next=(new DateTimeImmutable($openingDate))->modify('+1 day')->format('Y-m-d').' 00:00:00';
    return [$signed,$openingDate,$next];
}
function cl_report(PDO $db,int $branch,int $group,string $from,string $to,string $ledgerType): array {
    if(!in_array($ledgerType,['running','billing'],true))cl_fail('Choose Running Ledger or Billing Ledger.');
    $account=cl_account($db,$branch,$group);
    $start=new DateTimeImmutable($from.' 00:00:00');$finish=(new DateTimeImmutable($to.' 00:00:00'))->modify('+1 day');
    if($start>$finish || $from>$to)cl_fail('Start date cannot be after end date.');
    if($start->diff($finish)->days>732)cl_fail('Select a date range up to 24 months.');
    $before=$start->format('Y-m-d H:i:s');$after=$finish->format('Y-m-d H:i:s');
    [$base,$baselineDate,$baselineStart]=cl_baseline($db,$group,$from);
    $hasTemp=cl_has_column($db,'collections','temporary_credit_id');
    $tempCondition=$hasTemp?' AND c.temporary_credit_id IS NULL':'';
    // All financial amounts are calculated in SQL DECIMAL and accumulated in PHP integer cents.
    $beginSQL=$baselineStart??'1000-01-01 00:00:00';
    $debitSQL='SELECT CAST(COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) AS DECIMAL(18,2)) FROM indent_issues ii
      JOIN indent_customers ic ON ic.id=ii.indent_customer_id
      JOIN indent_groups ig ON ig.id=ic.indent_group_id
      JOIN operational_days od ON od.id=ii.operational_day_id
      WHERE ig.id=? AND ig.branch_id=? AND od.branch_id=? AND ii.status=1 AND ii.issued_at>=? AND ii.issued_at<?';
    $q=$db->prepare($debitSQL);$q->execute([$group,$branch,$branch,$beginSQL,$before]);
    $debits=cl_cents((string)$q->fetchColumn());
    // Cash Given (cash paid out to the customer) is owed back like a slip.
    $cashReady=credit_cash_given_ready($db);$cashGiven=[];
    if($cashReady){
        $q=$db->prepare('SELECT CAST(COALESCE(SUM(cg.amount),0) AS DECIMAL(18,2)) FROM credit_cash_given cg WHERE cg.indent_group_id=? AND cg.branch_id=? AND cg.status=1 AND cg.given_at>=? AND cg.given_at<?');
        $q->execute([$group,$branch,$beginSQL,$before]);$debits+=cl_cents((string)$q->fetchColumn());
        $q=$db->prepare('SELECT cg.id,cg.reference_no,cg.given_at AS event_at,cg.amount,cg.vehicle_no,cg.driver_name FROM credit_cash_given cg WHERE cg.indent_group_id=? AND cg.branch_id=? AND cg.status=1 AND cg.given_at>=? AND cg.given_at<? ORDER BY cg.given_at,cg.id LIMIT 5001');
        $q->execute([$group,$branch,$before,$after]);$cashGiven=$q->fetchAll(PDO::FETCH_ASSOC);
    }
    $q=$db->prepare('SELECT CAST(COALESCE(SUM(c.amount),0) AS DECIMAL(18,2)) FROM collections c WHERE c.indent_group_id=? AND c.branch_id=? AND c.status=1'.$tempCondition.' AND c.received_at>=? AND c.received_at<?');
    $q->execute([$group,$branch,$beginSQL,$before]);$credits=cl_cents((string)$q->fetchColumn());
    $opening=$base+$debits-$credits;

    // Historical versions may not have all optional slip metadata columns.
    $vehicleSQL=cl_has_column($db,'indent_issues','vehicle_no')?'COALESCE(ii.vehicle_no,ic.vehicle_no)':'ic.vehicle_no';
    $driverSQL=cl_has_column($db,'indent_issues','driver_name')?'ii.driver_name':"''";
    $q=$db->prepare('SELECT ii.id,ii.issue_no,ii.issued_at AS event_at,ii.quantity,ii.rate,
      CAST(ROUND(ii.quantity*ii.rate,2) AS DECIMAL(18,2)) AS amount,
      '.$vehicleSQL.' AS vehicle_no,'.$driverSQL.' AS driver_name,COALESCE((SELECT MAX(s.document_no) FROM sales_invoice_links sil JOIN sales s ON s.id=sil.sale_id WHERE sil.indent_issue_id=ii.id AND sil.link_type=2 AND s.branch_id=ig.branch_id AND s.indent_group_id=ig.id AND s.document_type=2 AND s.status=2),\'\') AS invoice_no,ft.name AS product
      FROM indent_issues ii
      JOIN indent_customers ic ON ic.id=ii.indent_customer_id
      JOIN indent_groups ig ON ig.id=ic.indent_group_id
      JOIN operational_days od ON od.id=ii.operational_day_id
      JOIN gun_assignments ga ON ga.id=ii.assignment_id
      JOIN fuel_guns fg ON fg.id=ga.gun_id
      JOIN fuel_types ft ON ft.id=fg.fuel_type_id
      WHERE ig.id=? AND ig.branch_id=? AND od.branch_id=? AND fg.branch_id=? AND ii.status=1
      AND ii.issued_at>=? AND ii.issued_at<? ORDER BY ii.issued_at,ii.id LIMIT 5001');
    $q->execute([$group,$branch,$branch,$branch,$before,$after]);$issues=$q->fetchAll(PDO::FETCH_ASSOC);

    // Payment modes are displayed as descriptive metadata; NEVER join raw allocation rows
    // into the receipt totals, which could count one collection more than once.
    $paySQL="SELECT c.id,c.receipt_no,c.received_at AS event_at,c.amount,c.denominations_json,
        (SELECT COUNT(*) FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.collection_id=c.id AND pm.method_code='CASH' AND pa.clearing_status IN (1,2) AND pa.amount=c.amount)=1 AND (SELECT COUNT(*) FROM payment_allocations pa WHERE pa.collection_id=c.id)=1 AS cash_only,
        COALESCE((SELECT GROUP_CONCAT(DISTINCT CONCAT(IF(pm.method_code='UPI','Wallet',pm.method_name),COALESCE(CONCAT(' - ',w.wallet_name),''),COALESCE(CONCAT(' - ',sm.machine_name),''),IF(pa.cheque_no IS NULL,'',CONCAT(' - Cheque ',pa.cheque_no,COALESCE(DATE_FORMAT(pa.cheque_date,' / %d-%m-%Y'),''),COALESCE(CONCAT(' / ',ba.bank_name),'')))) ORDER BY pm.method_name SEPARATOR ', ')
          FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id LEFT JOIN wallet_accounts w ON w.id=pa.wallet_id LEFT JOIN swiping_machines sm ON sm.id=pa.card_machine_id LEFT JOIN bank_accounts ba ON ba.id=pa.cheque_bank_account_id WHERE pa.collection_id=c.id),'') AS payment_mode,
        COALESCE((SELECT GROUP_CONCAT(DISTINCT pa.reference_no ORDER BY pa.reference_no SEPARATOR ', ')
          FROM payment_allocations pa WHERE pa.collection_id=c.id AND pa.reference_no IS NOT NULL AND pa.reference_no<>''),'') AS payment_reference
        FROM collections c WHERE c.indent_group_id=? AND c.branch_id=? AND c.status=1".$tempCondition.
        ' AND c.received_at>=? AND c.received_at<? ORDER BY c.received_at,c.id LIMIT 5001';
    $q=$db->prepare($paySQL);$q->execute([$group,$branch,$before,$after]);$receipts=$q->fetchAll(PDO::FETCH_ASSOC);
    if(count($issues)>5000 || count($receipts)>5000 || count($cashGiven)>5000)cl_fail('The report has more than 5,000 transactions of one type. Narrow the date range.',413);

    $events=[];$products=[];$payments=[];$sales=0;$received=0;
    foreach($issues as $issue){
        $amount=cl_cents((string)$issue['amount']);$sales+=$amount;
        $prod=(string)$issue['product'];
        if(!isset($products[$prod]))$products[$prod]=['product'=>$prod,'quantity'=>'0.000','amount'=>'0.00','qty_mills'=>0,'amount_cents'=>0];
        $products[$prod]['qty_mills']+=(int)round((float)$issue['quantity']*1000);
        $products[$prod]['amount_cents']+=$amount;
        $events[]=['event_at'=>$issue['event_at'],'id'=>(int)$issue['id'],'kind'=>'slip','slip_no'=>(string)$issue['issue_no'],
          'invoice_no'=>(string)($issue['invoice_no']??''),'slip_id'=>(int)$issue['id'],
          'product'=>$prod,'driver_name'=>(string)($issue['driver_name']??''),'vehicle_no'=>(string)($issue['vehicle_no']??''),
          'quantity'=>(string)$issue['quantity'],'rate'=>(string)$issue['rate'],
          'debit'=>$amount,'credit'=>0,'reference'=>''];
    }
    foreach($receipts as $receipt){
        $amount=cl_cents((string)$receipt['amount']);$received+=$amount;
        $reference=(string)($receipt['payment_reference']?:$receipt['receipt_no']);
        $payments[]=['id'=>(int)$receipt['id'],'date'=>substr((string)$receipt['event_at'],0,10),
          'receipt_no'=>(string)$receipt['receipt_no'],'reference'=>$reference,'amount'=>cl_money($amount),
          'payment_mode'=>(string)$receipt['payment_mode'],'denominations'=>json_decode((string)$receipt['denominations_json'],true),'cash_only'=>(bool)$receipt['cash_only']];
        $events[]=['event_at'=>$receipt['event_at'],'id'=>(int)$receipt['id'],'kind'=>'payment','slip_no'=>'',
          'invoice_no'=>'','slip_id'=>0,
          'product'=>'','driver_name'=>'','vehicle_no'=>'','quantity'=>'','rate'=>'',
          'debit'=>0,'credit'=>$amount,'reference'=>$reference,'payment_mode'=>(string)$receipt['payment_mode']];
    }
    foreach($cashGiven as $given){
        $amount=cl_cents((string)$given['amount']);$sales+=$amount;
        $events[]=['event_at'=>$given['event_at'],'id'=>(int)$given['id'],'kind'=>'cash_given','slip_no'=>'Cash Given • '.$given['reference_no'],
          'invoice_no'=>'','slip_id'=>0,'product'=>'Cash Given','driver_name'=>(string)($given['driver_name']??''),'vehicle_no'=>(string)($given['vehicle_no']??''),
          'quantity'=>'','rate'=>'','debit'=>$amount,'credit'=>0,'reference'=>(string)$given['reference_no']];
    }
    if($ledgerType==='billing'){
        // Invoice-oriented grouping uses the original slip value only: invoices never create an extra debit.
        // Group by invoice/date so a multi-day invoice does not distort the transaction chronology.
        $bucket=[];$other=[];
        foreach($events as $entry){
            if($entry['kind']!=='slip'){$other[]=$entry;continue;}
            $invoice=(string)($entry['invoice_no']??'');
            $key=$invoice!=='' ? 'B:'.substr((string)$entry['event_at'],0,10).':'.$invoice : 'U:'.$entry['id'];
            if(!isset($bucket[$key])){
                $entry['kind']='billing';
                $entry['slip_no']=$invoice!==''?'Invoice '.$invoice:'Unbilled • '.$entry['slip_no'];
                $entry['slip_id']=0;
                $entry['quantity']='';$entry['rate']='';
                $bucket[$key]=$entry;
            }else{
                $bucket[$key]['debit']+=$entry['debit'];
                $bucket[$key]['product']='Multiple fuels';
                $bucket[$key]['driver_name']='';$bucket[$key]['vehicle_no']='';
            }
        }
        $events=array_merge(array_values($bucket),$other);
    }
    usort($events,static function(array $a,array $b): int {
        $cmp=strcmp((string)$a['event_at'],(string)$b['event_at']);
        if($cmp!==0)return $cmp;
        // At the same timestamp show the fuel sale, then Cash Given, then payments.
        $order=static fn(array $e): int => $e['kind']==='payment'?2:($e['kind']==='cash_given'?1:0);
        $cmp=$order($a)<=>$order($b);
        return $cmp?:($a['id']<=>$b['id']);
    });
    $running=$opening;$rows=[];
    foreach($events as $event){
        $running=erp_calc_balance_cents($running,$event['debit'],$event['credit']);
        $rows[]=['date'=>substr((string)$event['event_at'],0,10),'time'=>substr((string)$event['event_at'],11,5),
          'kind'=>$event['kind'],'slip_no'=>$event['slip_no'],'slip_id'=>(int)($event['slip_id']??0),
          'driver_name'=>$event['driver_name'],
          'vehicle_no'=>$event['vehicle_no'],'product'=>$event['product'],
          'quantity'=>$event['quantity'],'rate'=>$event['rate'],'amount'=>cl_money($event['debit']),
          'received'=>cl_money($event['credit']),'balance'=>cl_money($running),
          'reference'=>$event['reference'],'payment_mode'=>$event['payment_mode']??''];
    }
    $productRows=[];
    foreach($products as $p)$productRows[]=['product'=>$p['product'],
       'quantity'=>sprintf('%d.%03d',intdiv($p['qty_mills'],1000),$p['qty_mills']%1000),
       'amount'=>cl_money($p['amount_cents'])];
    usort($productRows,static fn($a,$b)=>strcmp($a['product'],$b['product']));
    return ['customer'=>$account,'from'=>$from,'to'=>$to,'opening'=>cl_money($opening),
      'debit_total'=>cl_money($sales),'received_total'=>cl_money($received),'closing'=>cl_money($running),
      'rows'=>$rows,'products'=>$productRows,'payments'=>$payments,
      'counts'=>['slips'=>count($issues),'payments'=>count($receipts),'cash_given'=>count($cashGiven)],
      'opening_baseline_date'=>$baselineDate,'ledger_type'=>$ledgerType];
}


try {
    if(request_method()!=='POST')cl_fail('Use POST with JSON report filters.',405);
    $access=require_permission('report-credit-ledger.php',ACTION_VIEW);
    $user=$access['user'];$db=db();
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 || $user['role_company_id']!==null || (int)$user['branch_plan_role_id']!==(int)$user['role_id'])cl_fail('Credit Ledger Report is available only to an authorized Premium branch login.',403);
    [$branch,$company]=cl_branch($db,$user);
    if($company!==(int)($user['company_id']??0))cl_fail('Your active business and branch could not be verified.',403);
    $data=request_data();
    if(isset($data['export_action'])){
        $action=filter_var($data['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true))cl_fail('Invalid report export action.');
        require_permission('report-credit-ledger.php',$action);
        json_success('Export permission verified.');
    }
    $view=$data['view']??'options';
    if($view==='options'){
        $options=cl_options($db,$branch,$company,$user);
        $ledgerAccess=in_array(ACTION_VIEW,cl_actions_for($user,'credit-ledger.php'),true);
        if(!$ledgerAccess){$options['opening_actions']=[];$options['slip_actions']=[];}
        $options['add_slips_enabled']=in_array(ACTION_VIEW,cl_actions_for($user,'credit-slips.php'),true)&&in_array(ACTION_CREATE,cl_actions_for($user,'credit-slips.php'),true);
        $options['invoice_enabled']=in_array(ACTION_VIEW,cl_actions_for($user,'credit-invoices.php'),true);
        $options['allowed_actions']=array_map('intval',$access['actions']);
        json_success('Credit ledger options loaded.',$options);
    }
    if($view!=='report')cl_fail('Unknown report request.',422);
    $group=cl_id($data['group_id']??null);
    $from=cl_date($data['from']??'','start date');$to=cl_date($data['to']??'','end date');
    if($from<'2000-01-01'||$from>$to||$to>cl_today())cl_fail('Select a valid date range up to today.');
    $type=$data['ledger_type']??'running';
    if(!is_string($type))cl_fail('Choose Running Ledger or Billing Ledger.');
    // All queries read one consistent transaction snapshot under the database's default isolation.
    $db->beginTransaction();
    $report=cl_report($db,$branch,$group,$from,$to,$type);
    $db->commit();
    $report['allowed_actions']=array_map('intval',$access['actions']);
    json_success('Credit customer ledger loaded.',$report);
}catch(Throwable $e){
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    if($e instanceof RuntimeException && (int)$e->getCode()>=400 && (int)$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());
    error_log('Credit Ledger Report: '.$e->getMessage());
    json_error('Unable to load Credit Ledger Report. Check the server PHP error log.',500);
}
