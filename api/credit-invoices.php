<?php
/** Fuel Station ERP · Credits Sales / Invoice Bills and Covering Letters.
 * Uses sales + sales_invoice_links for documents, collections + collection_allocations
 * for real receipts, and indent_issues as the ONLY posted fuel-credit sales source.
 * No stock deductions, duplicated debt, or fictitious Paid flag.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function ci_fail(string $s, int $status=422): never {throw new RuntimeException($s,$status);}
function ci_id(mixed $v,string $label='record'): int {
    $n=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if($n===false)ci_fail('Select a valid '.$label.'.');return (int)$n;
}
function ci_date(mixed $v,string $label='date'): string {
    $s=trim((string)$v);$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);
    if(!$d||$d->format('Y-m-d')!==$s)ci_fail('Select a valid '.$label.'.');return $s;
}
function ci_today(): string {return date('Y-m-d');}
function ci_text(mixed $v,string $label,int $max=190,bool $required=false): string {
    if(!is_scalar($v)&&$v!==null)ci_fail('Invalid '.$label.'.');
    $s=trim(preg_replace('/\s+/u',' ',(string)$v)??'');
    if(strlen($s)>$max||($required&&$s===''))ci_fail('Enter a valid '.$label.'.');return $s;
}
function ci_money(mixed $v,bool $allowZero=false): int {
    $s=trim((string)$v);
    if(!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D',$s))ci_fail('Enter a valid amount with up to two decimals.');
    [$a,$b]=array_pad(explode('.',$s,2),2,'');$c=(int)$a*100+(int)str_pad($b,2,'0');
    if($c>999999999999||(!$allowZero&&$c<1))ci_fail('Enter a valid positive amount.');return $c;
}
function ci_fmt(int $c): string {return sprintf('%d.%02d',intdiv($c,100),$c%100);}
function ci_scope(PDO $db,array $user): array {
    if((int)($user['role_type']??0)===2)ci_fail('An assigned business branch is required.',403);
    $branch=(int)($user['branch_id']??0);if($branch<1)ci_fail('No business branch is assigned.',403);
    $q=$db->prepare('SELECT b.company_id,b.branch_name,c.company_name,c.email,c.mobile FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1');
    $q->execute([$branch]);$x=$q->fetch(PDO::FETCH_ASSOC);if(!$x)ci_fail('Your branch or company is inactive.',403);
    return [$branch,(int)$x['company_id'],$x];
}
function ci_customer(PDO $db,int $branch,int $id,bool $lock=false): array {
    $q=$db->prepare('SELECT * FROM indent_groups WHERE id=? AND branch_id=? LIMIT 1'.($lock?' FOR UPDATE':''));$q->execute([$id,$branch]);
    $a=$q->fetch(PDO::FETCH_ASSOC);if(!$a)ci_fail('Credit customer not found in your branch.',404);return $a;
}
function ci_open_day(PDO $db,int $branch,string $date): int {
    $q=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? LIMIT 1 FOR UPDATE');$q->execute([$branch,$date]);
    $r=$q->fetch(PDO::FETCH_ASSOC);if(!$r||(int)$r['status']!==1)ci_fail('Business day '.$date.' is not open. Open it through Cashiers On Duty.',409);
    return (int)$r['id'];
}
function ci_permit(array $user,int $action): bool {
    try{$menu=menu_by_path('credit-invoices.php');return in_array($action,effective_actions_for_menu($user,$menu),true);}
    catch(Throwable){return false;}
}
function ci_account_ref(int $id): string {return encryptReference('credit-customer',$id);}
function ci_invoice_ref(int $id): string {return encryptReference('credit-invoice',$id);}
function ci_letter_ref(int $id): string {return encryptReference('credit-letter',$id);}
function ci_decode_ref(mixed $v,string $type): int {
    $s=trim((string)$v);if(strlen($s)>400)ci_fail('Invalid encrypted reference.',400);
    try{return decryptReference($s,$type);}catch(Throwable){ci_fail('Invalid or modified encrypted reference.',400);}
}
function ci_customer_id(mixed $v,int $branch, PDO $db): int {
    $id=is_string($v)&&str_starts_with($v,'r1.')?ci_decode_ref($v,'credit-customer'):ci_id($v,'customer');
    ci_customer($db,$branch,$id);return $id;
}
function ci_range(string $from,string $to,int $maxDays=1096): void {
    if($to<$from)ci_fail('End date must be on or after start date.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>$maxDays)ci_fail('Date range is too long.');
}
function ci_audit(PDO $db,int $company,int $branch,int $actor,int $menu,int $action,int $id,mixed $old,mixed $new): void {
    $q=$db->prepare('INSERT INTO audit_logs(company_id,branch_id,user_id,menu_id,action_id,record_id,old_data,new_data,ip_address,created_at) VALUES(?,?,?,?,?,?,?,?,?,NOW())');
    $ip=substr((string)($_SERVER['REMOTE_ADDR']??''),0,45);
    $q->execute([$company,$branch,$actor,$menu,$action,$id,json_encode($old,JSON_UNESCAPED_UNICODE),json_encode($new,JSON_UNESCAPED_UNICODE),$ip]);
}
function ci_number(PDO $db,int $branch,string $date,string $prefix,string $table,string $column): string {
    // Caller holds the BRANCH row FOR UPDATE. This serializes concurrent numbering.
    if(!in_array($table,['sales','credit_covering_letters','collections'],true)||!in_array($column,['document_no','letter_no','receipt_no'],true))ci_fail('Invalid numbering target.',500);
    $base=$prefix.'-'.str_replace('-','',$date).'-';
    $q=$db->prepare('SELECT `'.$column.'` FROM `'.$table.'` WHERE branch_id=? AND `'.$column.'` LIKE ? ORDER BY id DESC');
    $q->execute([$branch,$base.'%']);$max=0;
    while(($number=$q->fetchColumn())!==false){if(preg_match('/^'.preg_quote($base,'/').'([0-9]{1,8})$/D',(string)$number,$m))$max=max($max,(int)$m[1]);}
    if($max>=99999999)ci_fail('Document numbering limit reached.',409);
    return $base.str_pad((string)($max+1),4,'0',STR_PAD_LEFT);
}
function ci_lock_branch(PDO $db,int $branch): void {
    $q=$db->prepare('SELECT id FROM branches WHERE id=? AND status=1 FOR UPDATE');$q->execute([$branch]);
    if(!$q->fetchColumn())ci_fail('Business branch is inactive.',403);
}
function ci_invoice_sql(): string {
    return "SELECT s.id,s.branch_id,s.indent_group_id,s.document_no,s.document_type,s.status,s.issued_at,s.period_start,s.period_end,s.due_date,s.billing_scope,s.billing_vehicle_no,s.notes,s.billed_amount,s.invoice_items_json,s.created_by,
       ig.name AS customer_name,ig.credit_days,
       COALESCE(s.billed_amount,(SELECT COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) FROM sales_invoice_links sil JOIN indent_issues ii ON ii.id=sil.indent_issue_id WHERE sil.sale_id=s.id AND sil.link_type=2)) AS bill_total,
       COALESCE((SELECT SUM(ca.amount) FROM collection_allocations ca JOIN collections c ON c.id=ca.collection_id AND c.status=1 WHERE ca.sale_id=s.id),0) AS collected
       FROM sales s JOIN indent_groups ig ON ig.id=s.indent_group_id
       WHERE s.branch_id=? AND ig.branch_id=? AND s.document_type=2";
}
function ci_invoice(PDO $db,int $branch,int $id,bool $lock=false): array {
    $sql=ci_invoice_sql().' AND s.id=? LIMIT 1'.($lock?' FOR UPDATE':'');
    $q=$db->prepare($sql);$q->execute([$branch,$branch,$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row)ci_fail('Credit invoice not found in your branch.',404);
    $total=ci_money((string)$row['bill_total'],true);$paid=ci_money((string)$row['collected'],true);
    $row['total_amount']=ci_fmt($total);$row['received_amount']=ci_fmt($paid);
    $row['balance_amount']=ci_fmt(erp_calc_due_cents($total,$paid));
    $row['payment_status']=(int)$row['status']===3?'Cancelled':($total-$paid<=0?'Paid':($paid>0?'Part Paid':'Pending'));
    $row['ref']=ci_invoice_ref((int)$id);$row['customer_ref']=ci_account_ref((int)$row['indent_group_id']);
    return $row;
}
function ci_list(PDO $db,int $branch,string $from,string $to,int $group,string $status): array {
    ci_range($from,$to);if(!in_array($status,['all','pending','paid','cancelled'],true))ci_fail('Choose a valid Bill Type.');
    $sql=ci_invoice_sql().' AND DATE(s.issued_at) BETWEEN ? AND ?';$args=[$branch,$branch,$from,$to];
    if($group){ci_customer($db,$branch,$group);$sql.=' AND s.indent_group_id=?';$args[]=$group;}
    $sql.=' ORDER BY s.issued_at DESC,s.id DESC LIMIT 5001';$q=$db->prepare($sql);$q->execute($args);$items=$q->fetchAll(PDO::FETCH_ASSOC);
    if(count($items)>5000)ci_fail('More than 5000 invoices. Narrow the filters.',413);
    $rows=[];$pending=0;$paid=0;$pendingCount=0;$paidCount=0;
    foreach($items as $r){
        $total=ci_money((string)$r['bill_total'],true);$received=ci_money((string)$r['collected'],true);
        $due=erp_calc_due_cents($total,$received);$state=(int)$r['status']===3?'Cancelled':($due===0?'Paid':($received>0?'Part Paid':'Pending'));
        if($state!=='Cancelled'){ $pending+=$due;$paid+=min($received,$total);if($due)$pendingCount++;else $paidCount++; }
        if($status==='pending'&&(!in_array($state,['Pending','Part Paid'],true)))continue;
        if($status==='paid'&&$state!=='Paid')continue;
        if($status==='cancelled'&&$state!=='Cancelled')continue;
        $rows[]=['ref'=>ci_invoice_ref((int)$r['id']),'customer_ref'=>ci_account_ref((int)$r['indent_group_id']),
          'customer_name'=>$r['customer_name'],'document_no'=>$r['document_no'], 'invoice_date'=>substr($r['issued_at'],0,10),
          'due_date'=>$r['due_date']?:null,'billing_scope'=>$r['billing_scope']?:'DATE','bill_total'=>ci_fmt($total),
          'received'=>ci_fmt($received),'balance'=>ci_fmt($due),'status'=>$state,'status_id'=>(int)$r['status']];
    }
    return ['rows'=>$rows,'totals'=>['pending'=>ci_fmt($pending),'received'=>ci_fmt($paid),'pending_count'=>$pendingCount,'paid_count'=>$paidCount,'records'=>count($items)]];
}
function ci_has_column(PDO $db,string $table,string $column): bool {
    $q=$db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
    $q->execute([$table,$column]);return (int)$q->fetchColumn()>0;
}
function ci_slip_vehicle(PDO $db): string {
    $q=$db->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='indent_issues' AND column_name='vehicle_no'");$q->execute();
    return (int)$q->fetchColumn()?'COALESCE(NULLIF(ii.vehicle_no,\'\'),ic.vehicle_no,\'\')':'COALESCE(ic.vehicle_no,\'\')';
}
function ci_candidates(PDO $db,int $branch,int $group,string $from,string $to,string $scope,string $vehicle,bool $lock=false): array {
    ci_range($from,$to,1096);if(!in_array($scope,['DATE','VEHICLE'],true))ci_fail('Choose By Date or By Vehicle.');
    $veh=ci_slip_vehicle($db);$sql="SELECT ii.id,ii.issue_no,ii.issued_at,ii.quantity,ii.rate,ii.status,
      ROUND(ii.quantity*ii.rate,2) AS amount,$veh AS vehicle_no,ft.name AS product
      FROM indent_issues ii
      JOIN operational_days od ON od.id=ii.operational_day_id
      JOIN indent_customers ic ON ic.id=ii.indent_customer_id
      JOIN indent_groups ig ON ig.id=ic.indent_group_id
      JOIN gun_assignments ga ON ga.id=ii.assignment_id JOIN fuel_guns fg ON fg.id=ga.gun_id JOIN fuel_types ft ON ft.id=fg.fuel_type_id
      WHERE ig.branch_id=? AND od.branch_id=? AND fg.branch_id=? AND ig.id=? AND ii.status=1
      AND DATE(ii.issued_at) BETWEEN ? AND ?
      AND NOT EXISTS(SELECT 1 FROM sales_invoice_links lk WHERE lk.indent_issue_id=ii.id AND lk.link_type=2)";
    $args=[$branch,$branch,$branch,$group,$from,$to];
    if($scope==='VEHICLE'){
        if($vehicle==='')ci_fail('Choose a vehicle number.');$sql.=' AND UPPER(TRIM('.$veh.'))=?';$args[]=mb_strtoupper($vehicle);
    }
    $sql.=' ORDER BY ii.issued_at,ii.id LIMIT 2001'.($lock?' FOR UPDATE':'');
    $q=$db->prepare($sql);$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
    if(count($rows)>2000)ci_fail('More than 2000 slips. Choose a smaller period.',413);
    $total=0;$vehicles=[];
    foreach($rows as &$r){$total+=ci_money((string)$r['amount'],true);$v=trim((string)$r['vehicle_no']);if($v!=='')$vehicles[$v]=true;}
    unset($r);
    return ['rows'=>$rows,'count'=>count($rows),'total'=>ci_fmt($total),'vehicles'=>array_keys($vehicles)];
}
function ci_invoice_detail(PDO $db,int $branch,int $id): array {
    $invoice=ci_invoice($db,$branch,$id);$items=[];
    if($invoice['billing_scope']==='OPENING'){
        $items[]=['date'=>$invoice['period_end']?:substr($invoice['issued_at'],0,10),'slip_no'=>'Opening balance','product'=>'Opening Balance Due','vehicle_no'=>'','driver_name'=>'',
          'quantity'=>'','rate'=>'','amount'=>$invoice['total_amount']];
    } else {
        $veh=ci_slip_vehicle($db);$q=$db->prepare("SELECT ii.issue_no,ii.issued_at AS date,ii.quantity,ii.rate,ROUND(ii.quantity*ii.rate,2) AS amount,
        $veh AS vehicle_no,ft.name AS product FROM sales_invoice_links sl
        JOIN indent_issues ii ON ii.id=sl.indent_issue_id JOIN indent_customers ic ON ic.id=ii.indent_customer_id
        JOIN gun_assignments ga ON ga.id=ii.assignment_id JOIN fuel_guns fg ON fg.id=ga.gun_id JOIN fuel_types ft ON ft.id=fg.fuel_type_id
        WHERE sl.sale_id=? AND sl.link_type=2 ORDER BY ii.issued_at,ii.id");$q->execute([$id]);$items=$q->fetchAll(PDO::FETCH_ASSOC);
        if(!empty($invoice['invoice_items_json'])) { $archived=json_decode((string)$invoice['invoice_items_json'],true);if(is_array($archived))$items=$archived;}
    }
    $q=$db->prepare('SELECT ca.amount,c.receipt_no,c.received_at,COALESCE((SELECT GROUP_CONCAT(pm.method_name SEPARATOR ", ") FROM payment_allocations pa JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE pa.collection_id=c.id),"—") AS mode FROM collection_allocations ca JOIN collections c ON c.id=ca.collection_id WHERE ca.sale_id=? AND c.branch_id=? AND c.status=1 ORDER BY c.received_at,c.id');
    $q->execute([$id,$branch]);$receipts=$q->fetchAll(PDO::FETCH_ASSOC);
    $tempFilter=ci_has_column($db,'collections','temporary_credit_id')?' AND c.temporary_credit_id IS NULL':'';
    $q=$db->prepare('SELECT c.id,c.receipt_no,c.amount,c.received_at,COALESCE((SELECT SUM(a.amount) FROM collection_allocations a WHERE a.collection_id=c.id),0) AS allocated FROM collections c WHERE c.indent_group_id=? AND c.branch_id=? AND c.status=1'.$tempFilter.' ORDER BY c.received_at DESC,c.id DESC LIMIT 500');
    $q->execute([(int)$invoice['indent_group_id'],$branch]);$unallocated=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){$available=ci_money($r['amount'],true)-ci_money($r['allocated'],true);if($available>0)$unallocated[]=['receipt_id'=>(int)$r['id'],'receipt_no'=>$r['receipt_no'],'received_at'=>$r['received_at'],'available'=>ci_fmt($available)];}
    $q=$db->prepare('SELECT b.branch_name,c.company_name,c.email AS company_email,c.mobile AS company_phone FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=?');$q->execute([$branch]);$business=$q->fetch(PDO::FETCH_ASSOC);
    $acc=ci_customer($db,$branch,(int)$invoice['indent_group_id']);$invoice['customer_email']=$acc['email']??'';$invoice['customer_gstin']=$acc['gstin']??'';$invoice['customer_address']=$acc['address']??'';
    return ['invoice'=>$invoice,'items'=>$items,'receipts'=>$receipts,'unallocated'=>$unallocated,'business'=>$business];
}
function ci_bootstrap(PDO $db,int $branch,int $company,array $user): array {
    $q=$db->prepare('SELECT id,name,credit_days,status FROM indent_groups WHERE branch_id=? ORDER BY name,id');$q->execute([$branch]);
    $groups=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){$groups[]=['ref'=>ci_account_ref((int)$row['id']),'name'=>$row['name'],'status'=>(int)$row['status'],'credit_days'=>(int)$row['credit_days']];}
    $q=$db->prepare('SELECT id,method_name,method_code,requires_reference FROM payment_methods WHERE status=1 AND (company_id=? OR company_id IS NULL) AND method_code IN (\'CASH\',\'UPI\',\'BANK\',\'CARD\',\'NEFT\',\'RTGS\',\'IMPS\',\'CHEQUE\') ORDER BY method_name,id');$q->execute([$company]);$methods=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT id,name FROM employees WHERE branch_id=? AND status=1 ORDER BY name,id');$q->execute([$branch]);
    $employees=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT business_date,status FROM operational_days WHERE branch_id=? ORDER BY business_date DESC LIMIT 1');$q->execute([$branch]);$lastDay=$q->fetch(PDO::FETCH_ASSOC);
    $permissions=effective_actions_for_menu($user,menu_by_path('credit-invoices.php'));
    return ['customers'=>$groups,'payment_methods'=>$methods,'employees'=>$employees,'today'=>ci_today(), 'latest_day'=>$lastDay?:null,'allowed_actions'=>$permissions];
}
function ci_opening(PDO $db,int $branch): array {
    $q=$db->prepare("SELECT ig.id,ig.name,ob.opening_date,ob.opening_amount,ob.balance_side FROM credit_account_opening_balances ob JOIN indent_groups ig ON ig.id=ob.indent_group_id WHERE ig.branch_id=? AND ob.balance_side=1 AND ob.opening_amount>0 ORDER BY ig.name,ig.id");$q->execute([$branch]);
    $out=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){$x=$db->prepare("SELECT COUNT(*) FROM sales WHERE branch_id=? AND indent_group_id=? AND billing_scope='OPENING' AND period_end=? AND status=2");$x->execute([$branch,$row['id'],$row['opening_date']]);
        if((int)$x->fetchColumn())continue;$out[]=['ref'=>ci_account_ref((int)$row['id']),'name'=>$row['name'],'opening_date'=>$row['opening_date'],'amount'=>$row['opening_amount']];}
    return $out;
}
function ci_letter(PDO $db,int $branch,int $id): array {
    $q=$db->prepare('SELECT cl.*,ig.name AS customer_name FROM credit_covering_letters cl LEFT JOIN indent_groups ig ON ig.id=cl.indent_group_id WHERE cl.branch_id=? AND cl.id=?');$q->execute([$branch,$id]);$letter=$q->fetch(PDO::FETCH_ASSOC);if(!$letter)ci_fail('Covering letter not found.',404);
    $ids=json_decode((string)$letter['invoice_ids_json'],true);if(!is_array($ids)||!$ids)ci_fail('Covering letter has no invoice references.',409);
    $ids=array_values(array_filter(array_map('intval',$ids),fn($v)=>$v>0));$pl=implode(',',array_fill(0,count($ids),'?'));
    $q=$db->prepare('SELECT s.id,s.document_no,s.issued_at,COALESCE(s.billed_amount,(SELECT COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) FROM sales_invoice_links sil JOIN indent_issues ii ON ii.id=sil.indent_issue_id WHERE sil.sale_id=s.id AND sil.link_type=2)) AS billed_amount,s.due_date,s.status,ig.name AS customer_name FROM sales s JOIN indent_groups ig ON ig.id=s.indent_group_id WHERE s.branch_id=? AND ig.branch_id=? AND s.id IN('.$pl.')');
    $q->execute(array_merge([$branch,$branch],$ids));$indexed=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $item)$indexed[(int)$item['id']]=$item;
    $list=[];foreach($ids as $i){if(isset($indexed[$i]))$list[]=$indexed[$i];}
    $letter['ref']=ci_letter_ref($id);$letter['invoices']=$list;return $letter;
}
function ci_check_payment(PDO $db,int $branch,int $company,int $employee,int $method,string $ref): array {
    $q=$db->prepare('SELECT id FROM employees WHERE id=? AND branch_id=? AND status=1');$q->execute([$employee,$branch]);if(!$q->fetchColumn())ci_fail('Select an active branch employee.');
    $q=$db->prepare('SELECT id,method_code,requires_reference FROM payment_methods WHERE id=? AND status=1 AND (company_id=? OR company_id IS NULL)');$q->execute([$method,$company]);
    $row=$q->fetch(PDO::FETCH_ASSOC);if(!$row)ci_fail('Invalid payment method.');
    if((int)$row['requires_reference']===1&&$ref==='')ci_fail('Enter a transaction reference for the payment mode.');
    return $row;
}
function ci_opening_create(PDO $db,int $branch,int $company,array $user,array $data,int $menu): array {
    $group=ci_customer_id($data['customer_ref']??'',$branch,$db);$billDate=ci_date($data['bill_date']??ci_today(),'Bill Date');
    $db->beginTransaction();try{
        ci_lock_branch($db,$branch);ci_customer($db,$branch,$group,true);$day=ci_open_day($db,$branch,$billDate);
        $q=$db->prepare('SELECT opening_date,opening_amount,balance_side FROM credit_account_opening_balances WHERE indent_group_id=? FOR UPDATE');$q->execute([$group]);$baseline=$q->fetch(PDO::FETCH_ASSOC);
        if(!$baseline||((int)$baseline['balance_side'])!==1||ci_money($baseline['opening_amount'],true)===0)ci_fail('This customer has no positive Due opening balance.',409);
        $openingDate=$baseline['opening_date'];if($billDate<$openingDate)ci_fail('Bill date cannot be earlier than opening balance date.');
        $q=$db->prepare("SELECT COUNT(*) FROM sales WHERE branch_id=? AND indent_group_id=? AND billing_scope='OPENING' AND period_end=? AND status=2");$q->execute([$branch,$group,$openingDate]);if((int)$q->fetchColumn()>0)ci_fail('An opening-balance bill already exists for this baseline.',409);
        $amount=ci_money($baseline['opening_amount'],true);$no=ci_number($db,$branch,$billDate,'CB','sales','document_no');
        $q=$db->prepare("INSERT INTO sales(branch_id,operational_day_id,indent_group_id,document_no,document_type,status,issued_at,billed_amount,period_start,period_end,due_date,billing_scope,billing_vehicle_no,notes,created_by) VALUES(?,?,?,?,2,2,?,?,?,?,?,'OPENING',NULL,?,?)");
        $q->execute([$branch,$day,$group,$no,$billDate.' '.date('H:i:s'),ci_fmt($amount),$openingDate,$openingDate,$billDate,ci_text($data['notes']??'','notes',500),(int)$user['id']]);
        $id=(int)$db->lastInsertId();ci_audit($db,$company,$branch,(int)$user['id'],$menu,2,$id,null,['opening_date'=>$openingDate,'amount'=>ci_fmt($amount),'document_no'=>$no,'source'=>'existing balance; no new debit']);
        $db->commit();return ['ref'=>ci_invoice_ref($id),'document_no'=>$no];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function ci_generate(PDO $db,int $branch,int $company,array $user,array $d,int $menu): array {
    $group=ci_customer_id($d['customer_ref']??'',$branch,$db);$from=ci_date($d['from']??'','Start Date');$to=ci_date($d['to']??'','End Date');ci_range($from,$to);
    $scope=strtoupper((string)($d['scope']??'DATE'));$vehicle=ci_text($d['vehicle_no']??'','vehicle number',30);
    $billDate=ci_date($d['bill_date']??ci_today(),'Bill Date');if($billDate<$to)ci_fail('Bill Date cannot be before the selected slips period ends.');
    $db->beginTransaction();try{
        ci_lock_branch($db,$branch);$customer=ci_customer($db,$branch,$group,true);$day=ci_open_day($db,$branch,$billDate);
        $candidate=ci_candidates($db,$branch,$group,$from,$to,$scope,$vehicle,true);
        if(!$candidate['count'])ci_fail('No unbilled credit slips found for this selection.',409);
        $date=(new DateTimeImmutable($billDate))->modify('+'.max(0,(int)$customer['credit_days']).' days')->format('Y-m-d');
        $total=ci_money($candidate['total'],true);$no=ci_number($db,$branch,$billDate,'CB','sales','document_no');
        $q=$db->prepare('INSERT INTO sales(branch_id,operational_day_id,indent_group_id,document_no,document_type,status,issued_at,billed_amount,invoice_items_json,period_start,period_end,due_date,billing_scope,billing_vehicle_no,notes,created_by) VALUES(?,?,?,?,2,2,?,?,?,?,?,?,?,?,?,?)');
        $snapshot=array_map(static fn($r)=>['date'=>substr((string)$r['issued_at'],0,10),'slip_no'=>(string)$r['issue_no'],'product'=>(string)$r['product'],'vehicle_no'=>(string)$r['vehicle_no'],'quantity'=>(string)$r['quantity'],'rate'=>(string)$r['rate'],'amount'=>(string)$r['amount']],$candidate['rows']);
        $q->execute([$branch,$day,$group,$no,$billDate.' '.date('H:i:s'),ci_fmt($total),json_encode($snapshot,JSON_UNESCAPED_UNICODE),$from,$to,$date,$scope,$scope==='VEHICLE'?$vehicle:null,ci_text($d['notes']??'','notes',500),(int)$user['id']]);
        $id=(int)$db->lastInsertId();$link=$db->prepare('INSERT INTO sales_invoice_links(sale_id,indent_issue_id,link_type) VALUES(?,?,2)');
        $ids=[];foreach($candidate['rows'] as $row){$ids[]=(int)$row['id'];$link->execute([$id,(int)$row['id']]);}
        ci_audit($db,$company,$branch,(int)$user['id'],$menu,2,$id,null,['document_no'=>$no,'issue_ids'=>$ids,'amount'=>ci_fmt($total)]);
        $db->commit();return ['ref'=>ci_invoice_ref($id),'document_no'=>$no,'count'=>count($ids)];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')ci_fail('Another invoice has already billed one of these slips. Refresh the preview.',409);throw $e;}
}
function ci_collect(PDO $db,int $branch,int $company,array $user,array $d,int $menu): array {
    $id=ci_decode_ref($d['ref']??'','credit-invoice');$date=ci_date($d['date']??ci_today(),'payment date');
    $employee=ci_id($d['employee_id']??0,'receiving employee');$method=ci_id($d['method_id']??0,'payment mode');
    $amount=ci_money($d['amount']??'');$ref=ci_text($d['reference_no']??'','reference number',100);
    $db->beginTransaction();try{
        ci_lock_branch($db,$branch);$inv=ci_invoice($db,$branch,$id,true);
        if((int)$inv['status']!==2)ci_fail('Only finalized invoices can receive payments.',409);
        $balance=ci_money($inv['balance_amount'],true);if($amount>$balance)ci_fail('Payment exceeds the outstanding invoice balance.',409);
        $day=ci_open_day($db,$branch,$date);$paymentMethod=ci_check_payment($db,$branch,$company,$employee,$method,$ref);
        if($paymentMethod['method_code']==='CHEQUE')ci_fail('Cheque clearing must be reconciled before invoice settlement. Use confirmed payment modes.',409);
        $no=ci_number($db,$branch,$date,'RC','collections','receipt_no');
        // collection_no uses branch-row locking; collection references remain globally distinct per branch.
        $q=$db->prepare('INSERT INTO collections(branch_id,operational_day_id,indent_group_id,received_by,receipt_no,amount,received_at,status) VALUES(?,?,?,?,?,?,?,1)');
        $q->execute([$branch,$day,(int)$inv['indent_group_id'],$employee,$no,ci_fmt($amount),$date.' '.date('H:i:s')]);
        $collection=(int)$db->lastInsertId();
        $q=$db->prepare('INSERT INTO payment_allocations(collection_id,payment_method_id,amount,reference_no,reference_date,clearing_status) VALUES(?,?,?,?,?,2)');
        $q->execute([$collection,$method,ci_fmt($amount),$ref?:null,$date]);
        $q=$db->prepare('INSERT INTO collection_allocations(collection_id,sale_id,amount) VALUES(?,?,?)');$q->execute([$collection,$id,ci_fmt($amount)]);
        ci_audit($db,$company,$branch,(int)$user['id'],$menu,29,$id,null,['receipt_id'=>$collection,'amount'=>ci_fmt($amount),'receipt_no'=>$no]);
        $db->commit();return ['receipt_no'=>$no,'invoice_ref'=>ci_invoice_ref($id)];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function ci_allocate_existing(PDO $db,int $branch,int $company,array $user,array $d,int $menu): array {
    $id=ci_decode_ref($d['ref']??'','credit-invoice');$receipt=ci_id($d['receipt_id']??0,'receipt');$amount=ci_money($d['amount']??'');
    $db->beginTransaction();try{
        ci_lock_branch($db,$branch);$inv=ci_invoice($db,$branch,$id,true);
        day_lock_guard($db,$branch,substr((string)$inv['issued_at'],0,10),'Allocating a payment to this invoice');
        if((int)$inv['status']!==2)ci_fail('The invoice is not finalized.',409);
        $balance=ci_money($inv['balance_amount'],true);if($amount>$balance)ci_fail('Allocation exceeds invoice balance.',409);
        $q=$db->prepare('SELECT id,indent_group_id,amount,status FROM collections WHERE id=? AND branch_id=? FOR UPDATE');$q->execute([$receipt,$branch]);$r=$q->fetch(PDO::FETCH_ASSOC);
        if(!$r||(int)$r['status']!==1||(int)$r['indent_group_id']!==(int)$inv['indent_group_id'])ci_fail('Receipt is not posted for this customer.',409);
        if(ci_has_column($db,'collections','temporary_credit_id')){
            $t=$db->prepare('SELECT temporary_credit_id FROM collections WHERE id=?');$t->execute([$receipt]);
            if($t->fetchColumn()!==null)ci_fail('Temporary Credit receipts cannot be applied to a normal credit invoice.',409);
        }
        $rd=$db->prepare('SELECT operational_day_id FROM collections WHERE id=?');$rd->execute([$receipt]);$rday=(int)$rd->fetchColumn();if($rday>0)day_lock_guard_day($db,$rday,'Allocating this receipt');
        $check=$db->prepare('SELECT COUNT(*) FROM payment_allocations WHERE collection_id=? AND clearing_status<>2');$check->execute([$receipt]);
        if((int)$check->fetchColumn()>0)ci_fail('Receipt payment has not cleared yet. Complete clearing before allocation.',409);
        $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM collection_allocations WHERE collection_id=?');$q->execute([$receipt]);
        $available=ci_money((string)$r['amount'],true)-ci_money((string)$q->fetchColumn(),true);
        if($amount>$available)ci_fail('Allocation exceeds the unallocated receipt amount.',409);
        $q=$db->prepare('INSERT INTO collection_allocations(collection_id,sale_id,amount) VALUES(?,?,?) ON DUPLICATE KEY UPDATE amount=amount+VALUES(amount)');
        $q->execute([$receipt,$id,ci_fmt($amount)]);
        ci_audit($db,$company,$branch,(int)$user['id'],$menu,31,$id,null,['receipt_id'=>$receipt,'amount'=>ci_fmt($amount)]);
        $db->commit();return ['invoice_ref'=>ci_invoice_ref($id)];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function ci_edit(PDO $db,int $branch,int $company,array $user,array $d,int $menu): array {
    $id=ci_decode_ref($d['ref']??'','credit-invoice');$due=ci_date($d['due_date']??'','due date');$notes=ci_text($d['notes']??'','notes',500);
    $db->beginTransaction();try{ci_lock_branch($db,$branch);$inv=ci_invoice($db,$branch,$id,true);
        day_lock_guard($db,$branch,substr((string)$inv['issued_at'],0,10),'Editing this invoice');
        if((int)$inv['status']!==2)ci_fail('Only finalized invoices can be edited.',409);
        $issue=substr($inv['issued_at'],0,10);if($due<$issue)ci_fail('Due date cannot be before bill date.');
        $q=$db->prepare('UPDATE sales SET due_date=?,notes=? WHERE id=? AND branch_id=?');$q->execute([$due,$notes,$id,$branch]);
        ci_audit($db,$company,$branch,(int)$user['id'],$menu,3,$id,['due_date'=>$inv['due_date'],'notes'=>$inv['notes']],['due_date'=>$due,'notes'=>$notes]);
        $db->commit();return ['ref'=>ci_invoice_ref($id)];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function ci_cancel(PDO $db,int $branch,int $company,array $user,array $d,int $menu): array {
    $id=ci_decode_ref($d['ref']??'','credit-invoice');$reason=ci_text($d['reason']??'','cancellation reason',255,true);
    $db->beginTransaction();try{ci_lock_branch($db,$branch);$inv=ci_invoice($db,$branch,$id,true);
        day_lock_guard($db,$branch,substr((string)$inv['issued_at'],0,10),'Cancelling this invoice');
        if((int)$inv['status']!==2)ci_fail('Only finalized invoices can be cancelled.',409);
        $q=$db->prepare('SELECT COUNT(*) FROM collection_allocations ca JOIN collections c ON c.id=ca.collection_id WHERE ca.sale_id=? AND c.status=1');$q->execute([$id]);
        if((int)$q->fetchColumn())ci_fail('Invoice has posted payment allocations. Reverse/reallocate receipts through an approved finance workflow before cancellation.',409);
        $q=$db->prepare('SELECT indent_issue_id FROM sales_invoice_links WHERE sale_id=? AND link_type=2 FOR UPDATE');$q->execute([$id]);$ids=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
        $q=$db->prepare('UPDATE sales SET status=3 WHERE id=? AND branch_id=? AND status=2');$q->execute([$id,$branch]);
        // Release the final-issue uniqueness only after preserving the released IDs in the immutable audit log.
        ci_audit($db,$company,$branch,(int)$user['id'],$menu,14,$id,['document_no'=>$inv['document_no'],'slip_ids'=>$ids],['cancelled'=>true,'reason'=>$reason]);
        $q=$db->prepare('DELETE FROM sales_invoice_links WHERE sale_id=? AND link_type=2');$q->execute([$id]);
        $db->commit();return ['ref'=>ci_invoice_ref($id)];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function ci_create_letter(PDO $db,int $branch,int $company,array $user,array $d,int $menu): array {
    $from=ci_date($d['from']??'','Start Date');$to=ci_date($d['to']??'','End Date');ci_range($from,$to);
    $today=ci_date($d['letter_date']??ci_today(),'Letter Date');$title=ci_text($d['title']??'Credit Invoices Covering Letter','title',190,true);
    $group=empty($d['customer_ref'])?null:ci_customer_id($d['customer_ref'],$branch,$db);
    $db->beginTransaction();try{ci_lock_branch($db,$branch);ci_open_day($db,$branch,$today);
        $sql='SELECT s.id,COALESCE(s.billed_amount,(SELECT SUM(ROUND(ii.quantity*ii.rate,2)) FROM sales_invoice_links lk JOIN indent_issues ii ON ii.id=lk.indent_issue_id WHERE lk.sale_id=s.id AND lk.link_type=2)) AS total FROM sales s WHERE s.branch_id=? AND s.document_type=2 AND s.status=2 AND DATE(s.issued_at) BETWEEN ? AND ?';
        $args=[$branch,$from,$to];if($group){$sql.=' AND s.indent_group_id=?';$args[]=$group;}$sql.=' ORDER BY s.id LIMIT 251 FOR UPDATE';
        $q=$db->prepare($sql);$q->execute($args);$invoices=$q->fetchAll(PDO::FETCH_ASSOC);
        if(!$invoices)ci_fail('No finalized credit invoices found in the selected period.',409);
        if(count($invoices)>250)ci_fail('Maximum 250 invoices per covering letter. Choose a smaller date range.',413);
        $ids=[];$total=0;foreach($invoices as $row){$ids[]=(int)$row['id'];$total+=ci_money((string)$row['total'],true);}
        $no=ci_number($db,$branch,$today,'CL','credit_covering_letters','letter_no');
        $q=$db->prepare('INSERT INTO credit_covering_letters(branch_id,indent_group_id,letter_no,title,period_start,period_end,letter_date,invoice_ids_json,total_amount,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)');
        $q->execute([$branch,$group,$no,$title,$from,$to,$today,json_encode($ids),ci_fmt($total),(int)$user['id']]);
        $id=(int)$db->lastInsertId();ci_audit($db,$company,$branch,(int)$user['id'],$menu,2,$id,null,['covering_letter'=>$no,'invoice_ids'=>$ids]);
        $db->commit();return ['ref'=>ci_letter_ref($id),'letter_no'=>$no];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function ci_email(PDO $db,int $branch,array $d,bool $letter): array {
    $to=ci_text($d['email']??'','email address',190,true);if(!filter_var($to,FILTER_VALIDATE_EMAIL))ci_fail('Enter a valid email address.');
    if($letter){$item=ci_letter($db,$branch,ci_decode_ref($d['ref']??'','credit-letter'));
        $lines='';foreach($item['invoices'] as $r)$lines.='<tr><td>'.htmlspecialchars($r['document_no'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($r['customer_name'],ENT_QUOTES,'UTF-8').'</td><td style="text-align:right">₹'.htmlspecialchars((string)$r['billed_amount'],ENT_QUOTES,'UTF-8').'</td></tr>';
        $subject='Covering Letter '.$item['letter_no'];$html='<h2>'.htmlspecialchars($item['title'],ENT_QUOTES,'UTF-8').'</h2><p>'.$subject.'</p><p>Period: '.$item['period_start'].' to '.$item['period_end'].'</p><table border="1" cellspacing="0" cellpadding="6"><tr><th>Invoice</th><th>Customer</th><th>Amount</th></tr>'.$lines.'</table><p>Total: ₹'.$item['total_amount'].'</p>';
    }else{$detail=ci_invoice_detail($db,$branch,ci_decode_ref($d['ref']??'','credit-invoice'));$i=$detail['invoice'];if((int)$i['status']===3)ci_fail('Cancelled invoices cannot be emailed.',409);
        $lines='';foreach($detail['items'] as $r)$lines.='<tr><td>'.htmlspecialchars((string)$r['slip_no'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)$r['product'],ENT_QUOTES,'UTF-8').'</td><td style="text-align:right">₹'.htmlspecialchars((string)$r['amount'],ENT_QUOTES,'UTF-8').'</td></tr>';
        $subject='Credit Invoice '.$i['document_no'];$html='<h2>'.$subject.'</h2><p>Customer: '.htmlspecialchars($i['customer_name'],ENT_QUOTES,'UTF-8').'</p><table border="1" cellspacing="0" cellpadding="6"><tr><th>Slip</th><th>Product</th><th>Amount</th></tr>'.$lines.'</table><p>Invoice total: ₹'.$i['total_amount'].'<br>Received: ₹'.$i['received_amount'].'<br>Balance: ₹'.$i['balance_amount'].'</p>';
    }
    // The SMTP sender transmits HTML. PDF is generated by the browser Print / Save as PDF action.
    send_mail($branch,$to,$subject,$html);return ['sent_to'=>$to];
}
try{
    $db=db();$method=request_method();$d=$method==='POST'?request_data():[];
    $op=$method==='GET'?(string)($_GET['view']??'bootstrap'):(string)($d['operation']??'');
    $action=$method==='GET'?ACTION_VIEW:match($op){'generate','generate_opening','covering_create'=>ACTION_CREATE,'collect'=>ACTION_RECEIVE_PAYMENT,'allocate'=>ACTION_ALLOCATE_PAYMENT,'edit'=>ACTION_UPDATE,'cancel'=>ACTION_CANCEL,'email_invoice','email_letter'=>ACTION_EMAIL,default=>ACTION_VIEW};
    $access=require_permission('credit-invoices.php',$action);$user=$access['user'];$menu=(int)$access['menu']['id'];
    [$branch,$company,$business]=ci_scope($db,$user);
    if($method==='GET'){
        if($op==='bootstrap'){
            $options=ci_bootstrap($db,$branch,$company,$user);
            // References are randomized. Preserve the incoming authorized customer token
            // in the matching option, rather than comparing fresh ciphertext strings.
            if(isset($_GET['customer_ref']) && $_GET['customer_ref']!==''){
                $ref=(string)$_GET['customer_ref'];$id=ci_customer_id($ref,$branch,$db);
                foreach($options['customers'] as &$customer){
                    if(ci_decode_ref($customer['ref'],'credit-customer')===$id){$customer['ref']=$ref;break;}
                }unset($customer);
            }
            json_success('Invoice options loaded.',$options);
        }
        if($op==='list'){
            $from=ci_date($_GET['from']??date('Y-m-d',strtotime('-1 year')),'Start Date');$to=ci_date($_GET['to']??ci_today(),'End Date');
            $group=empty($_GET['customer_ref'])?0:ci_customer_id($_GET['customer_ref'],$branch,$db);
            json_success('Credit invoices loaded.',ci_list($db,$branch,$from,$to,$group,(string)($_GET['bill_type']??'pending')));
        }
        if($op==='candidates'){
            $group=ci_customer_id($_GET['customer_ref']??'',$branch,$db);
            $from=ci_date($_GET['from']??'','Start Date');$to=ci_date($_GET['to']??'','End Date');
            $r=ci_candidates($db,$branch,$group,$from,$to,strtoupper((string)($_GET['scope']??'DATE')),ci_text($_GET['vehicle_no']??'','vehicle number',30));
            json_success('Unbilled credit slips loaded.',$r);
        }
        if($op==='invoice')json_success('Invoice loaded.',ci_invoice_detail($db,$branch,ci_decode_ref($_GET['ref']??'','credit-invoice')));
        if($op==='opening_accounts')json_success('Opening balance options loaded.',['customers'=>ci_opening($db,$branch)]);
        if($op==='letters'){
            $from=ci_date($_GET['from']??date('Y-m-d',strtotime('-1 year')),'Start Date');$to=ci_date($_GET['to']??ci_today(),'End Date');ci_range($from,$to);
            $group=empty($_GET['customer_ref'])?null:ci_customer_id($_GET['customer_ref'],$branch,$db);
            $sql='SELECT cl.id,cl.letter_no,cl.title,cl.letter_date,cl.period_start,cl.period_end,cl.total_amount,cl.status,COALESCE(ig.name,\'All Customers\') AS customer_name FROM credit_covering_letters cl LEFT JOIN indent_groups ig ON ig.id=cl.indent_group_id WHERE cl.branch_id=? AND cl.letter_date BETWEEN ? AND ?';$args=[$branch,$from,$to];
            if($group){$sql.=' AND cl.indent_group_id=?';$args[]=$group;}$sql.=' ORDER BY cl.letter_date DESC,cl.id DESC LIMIT 1001';
            $q=$db->prepare($sql);$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);if(count($rows)>1000)ci_fail('Narrow the covering letter date range.',413);
            foreach($rows as &$r){$r['ref']=ci_letter_ref((int)$r['id']);unset($r['id']);}unset($r);json_success('Covering letters loaded.',['rows'=>$rows]);
        }
        if($op==='letter')json_success('Covering letter loaded.',ci_letter($db,$branch,ci_decode_ref($_GET['ref']??'','credit-letter')));
        ci_fail('Unknown invoice request.',404);
    }
    if($method!=='POST')ci_fail('Unsupported request method.',405);
    $result=match($op){
        'generate'=>ci_generate($db,$branch,$company,$user,$d,$menu),
        'generate_opening'=>ci_opening_create($db,$branch,$company,$user,$d,$menu),
        'collect'=>ci_collect($db,$branch,$company,$user,$d,$menu),
        'allocate'=>ci_allocate_existing($db,$branch,$company,$user,$d,$menu),
        'edit'=>ci_edit($db,$branch,$company,$user,$d,$menu),
        'cancel'=>ci_cancel($db,$branch,$company,$user,$d,$menu),
        'covering_create'=>ci_create_letter($db,$branch,$company,$user,$d,$menu),
        'email_invoice'=>ci_email($db,$branch,$d,false),
        'email_letter'=>ci_email($db,$branch,$d,true),
        default=>ci_fail('Unknown invoice operation.',404)
    };
    json_success('Operation completed.',$result);
}catch(Throwable $e){
    if(isset($db)&&$db instanceof PDO&&$db->inTransaction())$db->rollBack();
    if($e instanceof RuntimeException&&(int)$e->getCode()>=400&&(int)$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());
    if($e instanceof PDOException&&$e->getCode()==='23000')json_error('Document already exists or linked slips have been billed by another user. Refresh and retry.',409);
    error_log('Credit Invoice API: '.$e->getMessage());json_error('Unable to complete invoice request. Check the PHP error log.',500);
}
