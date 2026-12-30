<?php
/** Lubes operations: office sales, purchases, reports and supplier credit ledger. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function lo_fail(string $message,int $status=422):never { throw new RuntimeException($message,$status); }
function lo_day($value):string {
    $s=trim((string)$value);$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);
    if(!$d || $d->format('Y-m-d')!==$s) lo_fail('Enter a valid date.');return $s;
}
function lo_amount($value,string $name,float $max=99999999,int $dp=2):float {
    if(!is_scalar($value)||!is_numeric((string)$value))lo_fail('Invalid '.$name.'.');
    $n=(float)$value;if(!is_finite($n)||$n<0||$n>$max||abs($n-round($n,$dp))>0.000001)lo_fail('Invalid '.$name.'.');return round($n,$dp);
}
function lo_str($value,string $name,int $max=190,bool $needed=true):string {
    $s=trim((string)$value);if(($needed&&$s==='')||mb_strlen($s)>$max)lo_fail('Enter a valid '.$name.'.');return $s;
}
function lo_ref($ref):int {
    try{$id=(int)decryptReference((string)$ref,'lube-product');}catch(Throwable $e){lo_fail('Invalid product reference.');}
    if($id<1)lo_fail('Invalid product reference.');return $id;
}
function lo_scope(array $user):array {
    if((int)($user['role_type']??0)===2)lo_fail('Lubes operations require a business login.',403);
    $branch=(int)($user['branch_id']??0);if($branch<1)lo_fail('No branch assigned to this login.',403);
    $s=db()->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1 LIMIT 1');
    $s->execute([$branch]);$company=(int)$s->fetchColumn();if($company<1)lo_fail('Your branch is inactive.',403);
    return [$branch,$company];
}
function lo_supplier(PDO $db,int $branch,int $id,bool $lock=false):array {
    $s=$db->prepare('SELECT * FROM lube_suppliers WHERE id=:i AND branch_id=:b LIMIT 1'.($lock?' FOR UPDATE':''));
    $s->execute([':i'=>$id,':b'=>$branch]);$r=$s->fetch(PDO::FETCH_ASSOC);
    if(!$r)lo_fail('Supplier not found for your branch.',404);return $r;
}
function lo_product(PDO $db,int $branch,int $id,bool $lock=false):array {
    $s=$db->prepare('SELECT p.id,p.name,p.status,p.selling_price,p.tax_rate,p.pieces_per_box FROM lube_products p JOIN branches b ON b.company_id=p.company_id WHERE b.id=:b AND p.id=:i LIMIT 1'.($lock?' FOR UPDATE':''));
    $s->execute([':b'=>$branch,':i'=>$id]);$r=$s->fetch(PDO::FETCH_ASSOC);
    if(!$r)lo_fail('Product not found for your business.',404);if(!(int)$r['status'])lo_fail('Cannot transact an inactive product.');return $r;
}
function lo_stock_locked(PDO $db,int $branch,int $id,int $loc):array {
    $db->prepare('INSERT IGNORE INTO lube_location_stock(branch_id,product_id,location_type,quantity,average_cost) VALUES(?,?,?,?,0)')->execute([$branch,$id,$loc,0]);
    $s=$db->prepare('SELECT quantity,average_cost FROM lube_location_stock WHERE branch_id=? AND product_id=? AND location_type=? FOR UPDATE');$s->execute([$branch,$id,$loc]);
    return $s->fetch(PDO::FETCH_ASSOC) ?: ['quantity'=>0,'average_cost'=>0];
}
function lo_movement(PDO $db,int $branch,int $product,int $loc,string $day,int $kind,string $reference,float $delta,float $unitCost,int $actor,string $note=''):void {
    $row=lo_stock_locked($db,$branch,$product,$loc);$after=erp_calc_stock_after((float)$row['quantity'],$delta);
    if($after<0)lo_fail('Insufficient '.($loc===2?'Table':'Godown').' stock for this sale or transfer.');
    $db->prepare('UPDATE lube_location_stock SET quantity=? WHERE branch_id=? AND product_id=? AND location_type=?')->execute([$after,$branch,$product,$loc]);
    $db->prepare('INSERT INTO lube_stock_movements(branch_id,product_id,location_type,movement_date,movement_type,reference_no,quantity_delta,quantity_after,unit_cost,notes,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
      ->execute([$branch,$product,$loc,$day,$kind,$reference,$delta,$after,round($unitCost,4),$note?:null,$actor]);
}
function lo_date_range():array {
    $from=lo_day($_GET['from']??date('Y-m-01'));$to=lo_day($_GET['to']??date('Y-m-d'));
    if($from>$to)lo_fail('Start Date must be before End Date.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>730)lo_fail('Select a date range within two years.');
    return [$from,$to];
}
function lo_supplier_balance(PDO $db,int $branch,int $supplier,string $until):float {
    $s=lo_supplier($db,$branch,$supplier);
    $q=$db->prepare("SELECT COALESCE(SUM(grand_total),0) FROM lube_purchases WHERE branch_id=:b AND payment_mode='Credit' AND purchase_date<=:day AND (supplier_id=:sid OR (supplier_id IS NULL AND supplier_name=:name))");
    $q->execute([':b'=>$branch,':day'=>$until,':sid'=>$supplier,':name'=>$s['name']]);$p=(float)$q->fetchColumn();
    $q=$db->prepare('SELECT COALESCE(SUM(CASE WHEN entry_type=1 THEN amount WHEN entry_type IN(2,3) THEN -amount ELSE 0 END),0) FROM lube_supplier_transactions WHERE branch_id=? AND supplier_id=? AND entry_date<=?');
    $q->execute([$branch,$supplier,$until]);return round($p+(float)$q->fetchColumn(),2);
}
/** Financial report: aggregate balances as of the day before the selected range. */
function lo_credit_report(PDO $db,int $branch,int $supplierId,string $from,string $to):array {
    $supplier=$supplierId>0?lo_supplier($db,$branch,$supplierId):null;
    $prior=(new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
    if ($supplier) {
        $opening=lo_supplier_balance($db,$branch,$supplierId,$prior);
    } else {
        $q=$db->prepare("SELECT COALESCE(SUM(grand_total),0) FROM lube_purchases WHERE branch_id=? AND payment_mode='Credit' AND purchase_date<=?");
        $q->execute([$branch,$prior]); $opening=(float)$q->fetchColumn();
        $q=$db->prepare('SELECT COALESCE(SUM(CASE WHEN entry_type=1 THEN amount ELSE -amount END),0) FROM lube_supplier_transactions WHERE branch_id=? AND entry_date<=?');
        $q->execute([$branch,$prior]);$opening=round($opening+(float)$q->fetchColumn(),2);
    }
    $purchaseSql="SELECT p.id,p.purchase_date AS entry_date,3 AS sort_key,'purchase' AS kind,p.invoice_no AS reference,
        p.supplier_id,COALESCE(s.name,p.supplier_name) AS supplier_name,
        p.grand_total AS debit,0 AS credit,CONCAT('Credit Purchase · ',p.invoice_no) AS narration,
        p.payment_mode AS mode
        FROM lube_purchases p LEFT JOIN lube_suppliers s ON s.id=p.supplier_id AND s.branch_id=p.branch_id
        WHERE p.branch_id=:b AND p.payment_mode='Credit' AND p.purchase_date BETWEEN :f AND :t";
    $args=[':b'=>$branch,':f'=>$from,':t'=>$to];
    if($supplier){$purchaseSql.=' AND (p.supplier_id=:sid OR (p.supplier_id IS NULL AND p.supplier_name=:name))';$args[':sid']=$supplierId;$args[':name']=$supplier['name'];}
    $q=$db->prepare($purchaseSql.' ORDER BY p.purchase_date,p.id LIMIT 10001');$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
    $txSql="SELECT t.id,t.entry_date,
        CASE t.entry_type WHEN 1 THEN 1 WHEN 2 THEN 2 ELSE 4 END AS sort_key,
        CASE t.entry_type WHEN 1 THEN 'opening_due' WHEN 2 THEN 'opening_excess' ELSE 'payment' END AS kind,
        CAST(t.id AS CHAR) AS reference,t.supplier_id,s.name AS supplier_name,
        CASE WHEN t.entry_type=1 THEN t.amount ELSE 0 END AS debit,
        CASE WHEN t.entry_type IN(2,3) THEN t.amount ELSE 0 END AS credit,
        COALESCE(t.narration,CASE t.entry_type WHEN 1 THEN 'Opening Due' WHEN 2 THEN 'Opening Excess' ELSE 'Supplier Payment' END) AS narration,
        t.payment_mode AS mode
        FROM lube_supplier_transactions t JOIN lube_suppliers s ON s.id=t.supplier_id AND s.branch_id=t.branch_id
        WHERE t.branch_id=:b AND t.entry_date BETWEEN :f AND :t";
    $args=[':b'=>$branch,':f'=>$from,':t'=>$to];
    if($supplier){$txSql.=' AND t.supplier_id=:sid';$args[':sid']=$supplierId;}
    $q=$db->prepare($txSql.' ORDER BY t.entry_date,t.id LIMIT 10001');$q->execute($args);
    $rows=array_merge($rows,$q->fetchAll(PDO::FETCH_ASSOC));
    if(count($rows)>10000)lo_fail('Too many ledger transactions. Select a shorter date range.');
    usort($rows,static fn($a,$b)=>[$a['entry_date'],(int)$a['sort_key'],(int)$a['id']]<=>[$b['entry_date'],(int)$b['sort_key'],(int)$b['id']]);
    $balance=$opening; $purchases=0.0;$payments=0.0;$dueAdjust=0.0;$excessAdjust=0.0;
    foreach($rows as &$r){
        $r['debit']=round((float)$r['debit'],2);$r['credit']=round((float)$r['credit'],2);
        $balance=erp_calc_balance($balance,$r['debit'],$r['credit']);$r['balance']=$balance;
        if($r['kind']==='purchase')$purchases+=$r['debit'];
        elseif($r['kind']==='payment')$payments+=$r['credit'];
        elseif($r['kind']==='opening_due')$dueAdjust+=$r['debit'];
        elseif($r['kind']==='opening_excess')$excessAdjust+=$r['credit'];
    }unset($r);
    $paymentsSql="SELECT t.id,t.entry_date,t.supplier_id,s.name AS supplier_name,t.amount,t.payment_mode,
       t.bank_name,t.cheque_no,t.cheque_date,t.reference_no,t.narration,t.created_at
       FROM lube_supplier_transactions t JOIN lube_suppliers s ON s.id=t.supplier_id AND s.branch_id=t.branch_id
       WHERE t.branch_id=:b AND t.entry_type=3 AND t.entry_date BETWEEN :f AND :t";
    $args=[':b'=>$branch,':f'=>$from,':t'=>$to];
    if($supplier){$paymentsSql.=' AND t.supplier_id=:sid';$args[':sid']=$supplierId;}
    $q=$db->prepare($paymentsSql.' ORDER BY t.entry_date DESC,t.id DESC LIMIT 10000');$q->execute($args);
    $paymentRows=$q->fetchAll(PDO::FETCH_ASSOC);
    if(count($paymentRows)>10000)lo_fail('Too many payments. Select a shorter date range.');
    return [
       'supplier'=>$supplier,
       'opening'=>$opening,'closing'=>$balance,'rows'=>$rows,'payments'=>$paymentRows,
       'summary'=>['opening'=>$opening,'purchases'=>round($purchases,2),'paid'=>round($payments,2),
           'closing'=>$balance,'opening_due_added'=>round($dueAdjust,2),'opening_excess_added'=>round($excessAdjust,2)],
    ];
}

function lo_products_list(PDO $db,int $branch):array {
    $s=$db->prepare('SELECT p.id,p.name,p.selling_price,p.tax_rate,p.pieces_per_box,COALESCE(g.quantity,0) AS godown,COALESCE(t.quantity,0) AS table_qty FROM lube_products p JOIN branches b ON b.company_id=p.company_id AND b.id=:b LEFT JOIN lube_location_stock g ON g.branch_id=b.id AND g.product_id=p.id AND g.location_type=1 LEFT JOIN lube_location_stock t ON t.branch_id=b.id AND t.product_id=p.id AND t.location_type=2 WHERE p.status=1 ORDER BY p.display_order,p.id');
    $s->execute([':b'=>$branch]);$out=[];foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r){$out[]=['ref'=>encryptReference('lube-product',(int)$r['id']),'name'=>$r['name'],'mrp'=>(float)$r['selling_price'],'gst_rate'=>(float)$r['tax_rate'],'pieces_per_box'=>(int)$r['pieces_per_box'],'godown'=>(float)$r['godown'],'table_stock'=>(float)$r['table_qty']];}return $out;
}
function lo_suppliers_list(PDO $db,int $branch):array {
    $s=$db->prepare('SELECT id,name,mobile,gstin,address,status FROM lube_suppliers WHERE branch_id=? ORDER BY name');$s->execute([$branch]);
    return array_map(static function($r){$r['id']=(int)$r['id'];$r['status']=(int)$r['status'];return $r;},$s->fetchAll(PDO::FETCH_ASSOC));
}
function lo_sales_rows(PDO $db,int $branch,string $from,string $to):array {
    $s=$db->prepare('SELECT s.id,s.sale_date,s.sale_ref,s.grand_total,s.created_by,u.name AS sold_by,l.id AS line_id,p.name AS product_name,l.sold_qty,l.selling_rate,l.line_total,l.payment_mode,l.gst_rate FROM lube_sales s JOIN lube_sale_lines l ON l.sale_id=s.id JOIN lube_products p ON p.id=l.product_id LEFT JOIN users u ON u.id=s.created_by WHERE s.branch_id=? AND s.sale_date BETWEEN ? AND ? ORDER BY s.sale_date DESC,s.id DESC,l.id DESC LIMIT 10000');
    $s->execute([$branch,$from,$to]);return $s->fetchAll(PDO::FETCH_ASSOC);
}
function lo_purchase_rows(PDO $db,int $branch,string $from,string $to):array {
    $s=$db->prepare('SELECT p.id,p.invoice_no,p.purchase_date,p.supplier_name,p.payment_mode,p.taxable,p.gst_amount,p.round_off,p.grand_total,p.notes,p.purchase_kind FROM lube_purchases p WHERE p.branch_id=? AND p.purchase_date BETWEEN ? AND ? ORDER BY p.purchase_date DESC,p.id DESC LIMIT 5000');
    $s->execute([$branch,$from,$to]);return $s->fetchAll(PDO::FETCH_ASSOC);
}

try {
 $method=request_method();$data=$method==='POST'?request_data():[];
 $op=$method==='GET'?(string)($_GET['view']??'bootstrap'):(string)($data['operation']??'');
 $route=match($op){'sale','sales','sales_report'=>'lubes-sales.php','purchase','purchases'=>'lubes-purchase.php','supplier','supplier_update','supplier_status','supplier_payment','supplier_opening','suppliers','supplier_ledger'=>'lubes-credit-ledger.php',default=>'lubes-inventory.php'};
 if($op==='bootstrap' && $method==='GET') {
   $context=(string)($_GET['context']??'inventory');
   $route=match($context){'sales'=>'lubes-sales.php','purchase'=>'lubes-purchase.php',default=>'lubes-inventory.php'};
 }
 if($op==='sales_report')$route='lubes-sales-report.php';
 $action=$method==='GET'?ACTION_VIEW:match($op){'supplier_payment'=>ACTION_MAKE_PAYMENT,'supplier_update','supplier_status'=>ACTION_UPDATE,default=>ACTION_CREATE};
 // Payment permission must be explicitly present in the Credit Ledger menu.
 $access=require_permission($route,$action);
 [$branch,$company]=lo_scope($access['user']);$actor=(int)$access['user']['id'];$db=db();
 if($method==='GET'){
   if($op==='bootstrap')json_success('Lubes options loaded.',['products'=>lo_products_list($db,$branch),'suppliers'=>lo_suppliers_list($db,$branch),'allowed_actions'=>$access['actions']]);
   if($op==='suppliers'){
     $suppliers=lo_suppliers_list($db,$branch);foreach($suppliers as &$r){$r['balance']=lo_supplier_balance($db,$branch,(int)$r['id'],date('Y-m-d'));}unset($r);
     json_success('Suppliers loaded.',['suppliers'=>$suppliers,'allowed_actions'=>$access['actions']]);
   }
   if($op==='sales'||$op==='sales_report'){
     [$from,$to]=lo_date_range();$rows=lo_sales_rows($db,$branch,$from,$to);
     // Never calculate totals from a LIMIT-capped result set.
     $q=$db->prepare('SELECT COALESCE(SUM(l.line_total),0) total, COALESCE(SUM(l.sold_qty),0) qty, COUNT(*) line_count
        FROM lube_sales s JOIN lube_sale_lines l ON l.sale_id=s.id
        WHERE s.branch_id=? AND s.sale_date BETWEEN ? AND ?');
     $q->execute([$branch,$from,$to]);$stats=$q->fetch(PDO::FETCH_ASSOC);
     json_success('Sales loaded.',['rows'=>$rows,
        'summary'=>['total'=>round((float)$stats['total'],2),'qty'=>round((float)$stats['qty'],3),'lines'=>(int)$stats['line_count']],
        'details_truncated'=>(int)$stats['line_count']>count($rows),
        'allowed_actions'=>$access['actions']]);}
   if($op==='purchases'){
     [$from,$to]=lo_date_range();$rows=lo_purchase_rows($db,$branch,$from,$to);
     $q=$db->prepare('SELECT COALESCE(SUM(grand_total),0) total,COUNT(*) item_count
         FROM lube_purchases WHERE branch_id=? AND purchase_date BETWEEN ? AND ?');
     $q->execute([$branch,$from,$to]);$stats=$q->fetch(PDO::FETCH_ASSOC);
     json_success('Purchases loaded.',['rows'=>$rows,'total'=>round((float)$stats['total'],2),
       'records'=>(int)$stats['item_count'],'details_truncated'=>(int)$stats['item_count']>count($rows),
       'allowed_actions'=>$access['actions']]);}
   if($op==='supplier_ledger'){[$from,$to]=lo_date_range();$sid=(int)($_GET['supplier_id']??0);$report=lo_credit_report($db,$branch,$sid,$from,$to);$report['allowed_actions']=$access['actions'];json_success('Supplier ledger loaded.',$report);}
   lo_fail('Unknown Lubes request.',404);
 }
 if($method!=='POST')lo_fail('Method not allowed.',405);
 if($op==='supplier'){
   $name=lo_str($data['name']??'','supplier name');$mobile=lo_str($data['mobile']??'','mobile number',25,false);$gst=lo_str($data['gstin']??'','GSTIN',20,false);$address=lo_str($data['address']??'','address',255,false);
   try{$s=$db->prepare('INSERT INTO lube_suppliers(branch_id,name,mobile,gstin,address,created_by) VALUES(?,?,?,?,?,?)');$s->execute([$branch,$name,$mobile?:null,$gst?:null,$address?:null,$actor]);}
   catch(PDOException $e){if($e->getCode()==='23000')lo_fail('Supplier name already exists.',409);throw $e;}
   json_success('Supplier saved.',['id'=>(int)$db->lastInsertId()]);
 }
 if($op==='supplier_update'||$op==='supplier_status'){
   $sid=(int)($data['supplier_id']??0);if($sid<1)lo_fail('Select a supplier.');$old=lo_supplier($db,$branch,$sid);
   if($op==='supplier_status'){
     $status=(int)($data['status']??-1);if(!in_array($status,[0,1],true))lo_fail('Invalid status.');
     $db->prepare('UPDATE lube_suppliers SET status=? WHERE id=? AND branch_id=?')->execute([$status,$sid,$branch]);
     json_success($status?'Supplier activated.':'Supplier deactivated. Purchase history has been preserved.');
   }
   $name=lo_str($data['name']??'','supplier name');$mobile=lo_str($data['mobile']??'','mobile',25,false);
   $gst=lo_str($data['gstin']??'','GSTIN',20,false);$address=lo_str($data['address']??'','address',255,false);
   // Renaming could orphan legacy invoices linked only by supplier_name; keep their association intact.
   $db->beginTransaction();try{
     lo_supplier($db,$branch,$sid,true);
     $db->prepare('UPDATE lube_suppliers SET name=?,mobile=?,gstin=?,address=? WHERE id=? AND branch_id=?')->execute([$name,$mobile?:null,$gst?:null,$address?:null,$sid,$branch]);
     $db->prepare('UPDATE lube_purchases SET supplier_name=? WHERE branch_id=? AND supplier_id=?')->execute([$name,$branch,$sid]);
     $db->prepare('UPDATE lube_purchases SET supplier_id=?,supplier_name=? WHERE branch_id=? AND supplier_id IS NULL AND supplier_name=?')->execute([$sid,$name,$branch,$old['name']]);
     $db->commit();
   }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')lo_fail('This supplier name already exists or would duplicate an invoice.',409);throw $e;}
   json_success('Supplier updated.');
 }
 if($op==='supplier_opening'||$op==='supplier_payment'){
   $sid=(int)($data['supplier_id']??0);if($sid<1)lo_fail('Select a supplier.');lo_supplier($db,$branch,$sid);
   $day=lo_day($data['entry_date']??'');day_lock_guard($db,$branch,$day,'Saving this supplier entry');$amount=lo_amount($data['amount']??0,'amount');if($amount<=0)lo_fail('Enter an amount greater than zero.');
   $isPayment=$op==='supplier_payment';$kind=$isPayment?3:(int)($data['entry_type']??0);
   if(!in_array($kind,[1,2,3],true)||(!$isPayment&&$kind===3))lo_fail('Choose opening Due or Excess.');
   $mode=$isPayment?lo_str($data['payment_mode']??'','payment mode',25):'';
   if($isPayment&&!in_array($mode,['Cash','UPI','Card','Bank','Cheque','NEFT','RTGS','IMPS'],true))lo_fail('Invalid payment mode.');
   $bank=lo_str($data['bank_name']??'','bank/card name',100,false);$cheque=lo_str($data['cheque_no']??'','cheque number',50,false);
   $ref=lo_str($data['reference_no']??'','payment reference',80,false);
   if($mode!=='Cheque')$cheque='';
   if(!in_array($mode,['Cheque','Bank','Card','NEFT','RTGS','IMPS'],true))$bank='';
   $cdate=$cheque!==''?lo_day($data['cheque_date']??''):null;
   if($mode==='Cheque'&&($bank===''||$cheque===''||!$cdate))lo_fail('Bank, cheque number and cheque date are required.');
   if(in_array($mode,['Bank','Card','NEFT','RTGS','IMPS'],true)&&$bank==='')lo_fail('Enter bank/card name for this payment.');
   $note=lo_str($data['narration']??'','notes',255,false);
   $token=$isPayment?lo_str($data['request_token']??'','request token',36):'';
   if($isPayment&&!preg_match('/^[a-fA-F0-9-]{20,36}$/',$token))lo_fail('Invalid payment request token.');
   $db->beginTransaction();
   try {
     lo_supplier($db,$branch,$sid,true);
     if($isPayment){
       $prior=$db->prepare('SELECT id FROM lube_supplier_transactions WHERE branch_id=? AND request_token=? LIMIT 1');
       $prior->execute([$branch,$token]);$prevId=(int)$prior->fetchColumn();
       if($prevId>0){$db->commit();json_success('Payment already saved.',['id'=>$prevId,'already_saved'=>true]);}
       $before=lo_supplier_balance($db,$branch,$sid,$day);
       if($before+0.00001<$amount)lo_fail('Payment exceeds the supplier outstanding on this date.');
       $s=$db->prepare('INSERT INTO lube_supplier_transactions(branch_id,supplier_id,entry_date,entry_type,amount,payment_mode,bank_name,cheque_no,cheque_date,reference_no,request_token,narration,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
       $s->execute([$branch,$sid,$day,3,$amount,$mode,$bank?:null,$cheque?:null,$cdate,$ref?:null,$token,$note?:null,$actor]);
       $id=(int)$db->lastInsertId();
     } else {
       // Set (replace) the balance for this vendor/date; never append duplicate opening balances.
       $s=$db->prepare('SELECT id FROM lube_supplier_transactions WHERE branch_id=? AND supplier_id=? AND entry_date=? AND entry_type IN(1,2) ORDER BY id FOR UPDATE');
       $s->execute([$branch,$sid,$day]);$oldIds=$s->fetchAll(PDO::FETCH_COLUMN);
       if(count($oldIds)>1)lo_fail('Multiple opening entries already exist on this date. Reconcile them before updating.');
       if($oldIds){
         $id=(int)$oldIds[0];
         $s=$db->prepare('UPDATE lube_supplier_transactions SET entry_type=?,amount=?,narration=? WHERE id=? AND branch_id=?');
         $s->execute([$kind,$amount,$note?:null,$id,$branch]);
       } else {
         $s=$db->prepare('INSERT INTO lube_supplier_transactions(branch_id,supplier_id,entry_date,entry_type,amount,narration,created_by) VALUES(?,?,?,?,?,?,?)');
         $s->execute([$branch,$sid,$day,$kind,$amount,$note?:null,$actor]);$id=(int)$db->lastInsertId();
       }
     }
     $db->commit();
   }catch(Throwable $e){if($db->inTransaction())$db->rollBack();
     if($e instanceof PDOException && $e->getCode()==='23000' && $isPayment)lo_fail('This payment has already been submitted; refresh the ledger.',409);
     throw $e;}
   audit_log($actor,$isPayment?ACTION_MAKE_PAYMENT:ACTION_CREATE,['branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],'record_id'=>$id,'new_data'=>['supplier_id'=>$sid,'amount'=>$amount,'entry_type'=>$kind,'date'=>$day]]);
   json_success($isPayment?'Supplier payment recorded.':'Opening balance saved.',['id'=>$id]);
 }
 if($op==='sale'){
   $day=lo_day($data['sale_date']??'');day_lock_guard($db,$branch,$day,'Saving this lube sale');$token=lo_str($data['request_token']??'','unique request token',36);
   if(!preg_match('/^[a-fA-F0-9-]{20,36}$/',$token))lo_fail('Invalid sale request token.');
   $raw=$data['items']??[];if(!is_array($raw)||count($raw)<1||count($raw)>200)lo_fail('Enter one or more sale items.');
   $note=lo_str($data['notes']??'','notes',255,false);
   $items=[];foreach($raw as $r){if(!is_array($r))lo_fail('Invalid sale item.');$id=lo_ref($r['ref']??'');if(isset($items[$id]))lo_fail('Same product selected twice.');
     $qty=lo_amount($r['qty']??0,'sold quantity',9999999,3);if($qty<=0)lo_fail('Sold quantity must be greater than zero.');
     $rate=lo_amount($r['rate']??0,'selling price',9999999);if($rate<=0)lo_fail('Selling price must be greater than zero.');
     $mode=lo_str($r['payment_mode']??'','payment mode',25);if(!in_array($mode,['Cash','UPI','Card','Bank'],true))lo_fail('Invalid sale payment mode.');
     $items[$id]=['qty'=>$qty,'rate'=>$rate,'mode'=>$mode];}
   ksort($items,SORT_NUMERIC);
   $db->beginTransaction();try {
     $s=$db->prepare('SELECT id,sale_ref FROM lube_sales WHERE branch_id=? AND request_token=? LIMIT 1');$s->execute([$branch,$token]);
     if($prior=$s->fetch(PDO::FETCH_ASSOC)){ $db->commit();json_success('Sale already saved.',['sale_id'=>(int)$prior['id'],'reference'=>$prior['sale_ref']]); }
     $clean=[];$sum=0;$taxSum=0;
     foreach($items as $id=>$item){$p=lo_product($db,$branch,$id,true);$stock=lo_stock_locked($db,$branch,$id,2);
       if((float)$stock['quantity']+0.00001<$item['qty'])lo_fail('Insufficient Table stock for '.$p['name'].'. Available: '.$stock['quantity']);
       // Selling Price/MRP is customer payable (GST-inclusive), not taxable before GST.
       $total=erp_calc_line_amount($item['qty'],$item['rate']);$taxable=erp_calc_inclusive_taxable($total,(float)$p['tax_rate']);$tax=erp_calc_money_difference($total,$taxable);
       $clean[]=['id'=>$id,'qty'=>$item['qty'],'rate'=>$item['rate'],'mode'=>$item['mode'],'taxable'=>$taxable,'gst'=>$tax,'gst_rate'=>(float)$p['tax_rate'],'total'=>$total,'cost'=>(float)$stock['average_cost']];$sum+=$total;$taxSum+=$tax;
     }
     $ref='LS-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
     $s=$db->prepare('INSERT INTO lube_sales(branch_id,sale_date,sale_ref,request_token,taxable,gst_amount,grand_total,notes,created_by) VALUES(?,?,?,?,?,?,?,?,?)');
     $s->execute([$branch,$day,$ref,$token,round($sum-$taxSum,2),round($taxSum,2),round($sum,2),$note?:null,$actor]);$sid=(int)$db->lastInsertId();
     $s=$db->prepare('INSERT INTO lube_sale_lines(sale_id,product_id,sold_qty,selling_rate,taxable,gst_rate,gst_amount,line_total,payment_mode) VALUES(?,?,?,?,?,?,?,?,?)');
     foreach($clean as $r){$s->execute([$sid,$r['id'],$r['qty'],$r['rate'],$r['taxable'],$r['gst_rate'],$r['gst'],$r['total'],$r['mode']]);
       lo_movement($db,$branch,$r['id'],2,$day,5,$ref,-$r['qty'],$r['cost'],$actor,$note);}
     $db->commit();
   }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')lo_fail('Sale already saved. Refresh sales history.',409);throw $e;}
   audit_log($actor,ACTION_CREATE,['branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],'record_id'=>$sid,'new_data'=>['reference'=>$ref,'total'=>round($sum,2)]]);
   json_success('Office sale saved and Table stock reduced.',['sale_id'=>$sid,'reference'=>$ref,'total'=>round($sum,2)]);
 }
 if($op==='purchase'){
   $supplier=(int)($data['supplier_id']??0);if($supplier<1)lo_fail('Select a supplier from the supplier master.');$sup=lo_supplier($db,$branch,$supplier);if(!(int)$sup['status'])lo_fail('Supplier is inactive.');
   $inv=lo_str($data['invoice_no']??'','invoice number',100);$day=lo_day($data['purchase_date']??'');day_lock_guard($db,$branch,$day,'Saving this lube purchase');
   $mode=lo_str($data['payment_mode']??'','payment mode',30);if(!in_array($mode,['Cash','UPI','Card','Bank','Credit'],true))lo_fail('Invalid payment mode.');
   $loc=(int)($data['location_type']??1);if(!in_array($loc,[1,2],true))lo_fail('Invalid stock location.');
   $note=lo_str($data['notes']??'','notes',255,false);$round=(!empty($data['round_off']));
   $cgst=$data['cgst_rate']??'';$sgst=$data['sgst_rate']??'';$custom=($cgst!==''||$sgst!=='');
   if($custom){$cgst=lo_amount($cgst??0,'CGST rate',50);$sgst=lo_amount($sgst??0,'SGST rate',50);if($cgst+$sgst>100)lo_fail('Combined GST rate cannot exceed 100%.');}
   $raw=$data['items']??[];if(!is_array($raw)||count($raw)<1||count($raw)>200)lo_fail('Enter purchased lubricant quantities.');$items=[];
   foreach($raw as $r){if(!is_array($r))lo_fail('Invalid purchase row.');$id=lo_ref($r['ref']??'');if(isset($items[$id]))lo_fail('Same product used twice in purchase.');
     $boxes=filter_var(trim((string)($r['boxes']??''))===''?0:$r['boxes'],FILTER_VALIDATE_INT);if($boxes===false||$boxes<0||$boxes>100000)lo_fail('Invalid box count.');
     $pieces=lo_amount(trim((string)($r['pieces']??''))===''?0:$r['pieces'],'loose pieces',9999999,3);$rate=lo_amount(trim((string)($r['rate']??''))===''?0:$r['rate'],'purchase rate',9999999,4);$discount=lo_amount(trim((string)($r['discount']??''))===''?0:$r['discount'],'discount',99999999);
     $items[$id]=compact('boxes','pieces','rate','discount');}
   ksort($items,SORT_NUMERIC);
   $db->beginTransaction();try{
     // Locks supplier row first to serialize credit balance operations.
     lo_supplier($db,$branch,$supplier,true);
     $clean=[];$net=0;$tax=0;
     foreach($items as $id=>$r){$p=lo_product($db,$branch,$id,true);$qty=erp_calc_pack_quantity($r['boxes'],(int)$p['pieces_per_box'],$r['pieces']);
       if($qty<=0)lo_fail('Enter purchase quantity for '.$p['name']);if($r['rate']<=0)lo_fail('Enter purchase price for '.$p['name']);
       $gross=erp_calc_line_amount($qty,$r['rate']);if($r['discount']>$gross)lo_fail('Discount cannot exceed amount for '.$p['name']);
       $taxable=erp_calc_discounted($gross,$r['discount']);$rate=$custom?$cgst+$sgst:(float)$p['tax_rate'];$gst=erp_calc_tax($taxable,$rate);
       $clean[]=['id'=>$id,'boxes'=>$r['boxes'],'pieces'=>$r['pieces'],'qty'=>$qty,'rate'=>$r['rate'],'discount'=>$r['discount'],'taxable'=>$taxable,'gst'=>$gst,'tax_rate'=>$rate];$net+=$taxable;$tax+=$gst;
     }
     $invoice=erp_calc_invoice_total($net,$tax,$round);$net=$invoice['net'];$tax=$invoice['tax'];$pre=$invoice['pre'];$total=$invoice['total'];$roundDifference=$invoice['round_difference'];
     $s=$db->prepare('INSERT INTO lube_purchases(branch_id,supplier_id,supplier_name,invoice_no,purchase_date,purchase_kind,location_type,payment_mode,taxable,gst_amount,grand_total,round_off,notes,created_by) VALUES(?,?,?,?,?,2,?,?,?,?,?,?,?,?)');
     $s->execute([$branch,$supplier,$sup['name'],$inv,$day,$loc,$mode,$net,$tax,$total,$roundDifference,$note?:null,$actor]);$pid=(int)$db->lastInsertId();
     $s=$db->prepare('INSERT INTO lube_purchase_lines(purchase_id,product_id,boxes,loose_pieces,total_pieces,purchase_rate,discount_amount,taxable,gst_rate,gst_amount,line_total) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
     foreach($clean as $r){$s->execute([$pid,$r['id'],$r['boxes'],$r['pieces'],$r['qty'],$r['rate'],$r['discount'],$r['taxable'],$r['tax_rate'],$r['gst'],round($r['taxable']+$r['gst'],2)]);
       // Average cost of both branch locations is recalculated from their combined stock.
       $g=lo_stock_locked($db,$branch,$r['id'],1);$t=lo_stock_locked($db,$branch,$r['id'],2);$prior=(float)$g['quantity']+(float)$t['quantity'];
       $oldCost=$prior>0?((float)$g['average_cost']*(float)$g['quantity']+(float)$t['average_cost']*(float)$t['quantity'])/$prior:0;
       $avg=erp_calc_weighted_purchase_cost($prior,$oldCost,$r['taxable'],$r['qty']);
       $db->prepare('UPDATE lube_location_stock SET average_cost=? WHERE branch_id=? AND product_id=?')->execute([$avg,$branch,$r['id']]);
       lo_movement($db,$branch,$r['id'],$loc,$day,2,'PUR-'.$pid,$r['qty'],$r['taxable']/$r['qty'],$actor,$note);
     }
     $db->commit();
   }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')lo_fail('This supplier invoice already exists; stock was not added twice.',409);throw $e;}
   audit_log($actor,ACTION_CREATE,['branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],'record_id'=>$pid,'new_data'=>['invoice'=>$inv,'supplier'=>$supplier,'total'=>$total]]);
   json_success('Purchase saved; Godown/Table stock and supplier credit updated.',['purchase_id'=>$pid,'total'=>$total]);
 }
 lo_fail('Unsupported Lubes operation.',405);
} catch(Throwable $e) {
 if(isset($db)&&$db instanceof PDO&&$db->inTransaction())$db->rollBack();
 if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<=499)json_error($e->getMessage(),$e->getCode());
 if($e instanceof PDOException && $e->getCode()==='23000')json_error('Duplicate record or related record constraint.',409);
 error_log('Lubes operations API: '.$e->getMessage());json_error('Unable to complete Lubes request. Check PHP error log.',500);
}
