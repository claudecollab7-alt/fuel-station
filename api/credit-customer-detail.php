<?php
/** Fuel Station ERP — branch-scoped Credit Customer details. No duplicate sale/ledger tables. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';
function cd_fail(string $s,int $code=422): never { throw new RuntimeException($s,$code); }
function cd_id(mixed $v,string $label='record'): int {
    if(!is_scalar($v)||!ctype_digit((string)$v)||(int)$v<1)cd_fail('Invalid '.$label.'.');
    return (int)$v;
}
function cd_text(mixed $v,string $label,int $limit): string {
    if(!is_scalar($v)&&$v!==null) cd_fail('Invalid '.$label.'.');
    $s=trim((string)$v);
    if(mb_strlen($s)>$limit||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',$s))cd_fail($label.' must be at most '.$limit.' characters.');
    return $s;
}
function cd_decimal(mixed $v,string $label,int $digits=2,float $max=999999999.99): string {
    $s=trim((string)$v);
    if(!preg_match('/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,'.$digits.'})?$/D',$s)|| (float)$s>$max)cd_fail('Invalid '.$label.'.');
    return number_format((float)$s,$digits,'.','');
}
function cd_date(mixed $v): string {
    $v=(string)$v;$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    if(!$d||$d->format('Y-m-d')!==$v||$v<'2020-01-01')cd_fail('Invalid date.');
    return $v;
}
function cd_today(): string { return (new DateTimeImmutable('now',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->format('Y-m-d'); }
function cd_branch(PDO $db,array $user): array {
    if((int)($user['role_type']??0)===2)cd_fail('Use a branch login.',403);
    $id=(int)($user['branch_id']??0);if(!$id)cd_fail('No branch in this login.',403);
    $q=$db->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1');
    $q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);if(!$row)cd_fail('Branch unavailable.',403);
    return [(int)$row['id'],(int)$row['company_id']];
}
function cd_group(PDO $db,int $branch,int $group,bool $lock=false): array {
    $q=$db->prepare('SELECT * FROM indent_groups WHERE id=? AND branch_id=? LIMIT 1'.($lock?' FOR UPDATE':''));
    $q->execute([$group,$branch]);$r=$q->fetch(PDO::FETCH_ASSOC);
    if(!$r)cd_fail('Credit customer does not belong to this branch.',404);
    return $r;
}
function cd_migration(PDO $db): void {
    // Profile fields and discount JSON live on the existing indent_groups account.
    // Only slip-book issuance, deposits, and the previously-approved ledger baseline need other tables.
    $q=$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('credit_customer_slip_books','credit_security_deposits','credit_account_opening_balances')");
    if((int)$q->fetchColumn()!==3)cd_fail('Import the Customer Detail SQL and the earlier Credit Ledger opening-balance migration.',409);
    $q=$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='indent_groups' AND column_name IN ('contact_mobile','billing_cycle','address','email','gstin','pan','aadhaar','authorised_name','authorised_designation','authorised_mobile','state_name','district','code_number','is_personal','service_charge_pct','discount_settings')");
    if((int)$q->fetchColumn()!==16)cd_fail('Import the current Customer Details SQL and earlier Credit Customers SQL for missing account fields.',409);
}
function cd_discounts(array $account): array {
    $raw=$account['discount_settings']??null;
    if($raw===null || trim((string)$raw)==='')return [];
    try {$parsed=json_decode((string)$raw,true,512,JSON_THROW_ON_ERROR);}
    catch(JsonException $e) {cd_fail('Saved customer discount settings contain invalid JSON.',409);}
    if(!is_array($parsed)||!array_is_list($parsed))cd_fail('Saved customer discount settings are invalid.',409);
    return $parsed;
}
function cd_auth(string $operation): int {
    return match($operation) {
      'profile','credit_limit','service_charge','vehicle'=>ACTION_UPDATE,
      'deactivate'=>ACTION_DELETE,
      'discounts'=>ACTION_APPLY_DISCOUNT,
      'issue_book'=>ACTION_ASSIGN,
      'deposit'=>ACTION_RECEIVE_PAYMENT,
      default=>0
    };
}
function cd_money(float $n): string {return number_format($n,2,'.','');}
function cd_detail(PDO $db,int $branch,int $company,int $group,array $access): array {
    $g=cd_group($db,$branch,$group);
    $profile=array_intersect_key($g,array_flip(['address','email','gstin','pan','aadhaar','authorised_name','authorised_designation','authorised_mobile','state_name','district','code_number','is_personal','service_charge_pct']));
    $q=$db->prepare('SELECT opening_date,opening_amount,balance_side FROM credit_account_opening_balances WHERE indent_group_id=?');$q->execute([$group]);$opening=$q->fetch(PDO::FETCH_ASSOC)?:null;
    $cutoff=$opening?(string)$opening['opening_date']:null;
    $brought=$opening?(float)$opening['opening_amount']*((int)$opening['balance_side']===2?-1:1):0;
    $sql='SELECT COUNT(*) AS count, COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) AS amount FROM indent_issues ii
          JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN operational_days od ON od.id=ii.operational_day_id
          WHERE ic.indent_group_id=? AND od.branch_id=? AND ii.status=1';
    $params=[$group,$branch];if($cutoff){$sql.=' AND od.business_date>?';$params[]=$cutoff;}
    $q=$db->prepare($sql);$q->execute($params);$debits=$q->fetch(PDO::FETCH_ASSOC)?:[];
    $sql='SELECT COUNT(*) AS count,COALESCE(SUM(amount),0) AS amount FROM collections WHERE indent_group_id=? AND branch_id=? AND status=1';
    $params=[$group,$branch];
    $check=$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='collections' AND column_name='temporary_credit_id'");
    if((int)$check->fetchColumn())$sql.=' AND temporary_credit_id IS NULL';
    if($cutoff){$sql.=' AND received_at > ?';$params[]=$cutoff.' 23:59:59';}
    $q=$db->prepare($sql);$q->execute($params);$paid=$q->fetch(PDO::FETCH_ASSOC)?:[];
    // Cash Given (cash paid out to the customer) is owed back like a slip.
    $cashGiven=0.;
    if(credit_cash_given_ready($db)){
        $sql='SELECT COALESCE(SUM(cg.amount),0) FROM credit_cash_given cg JOIN operational_days od ON od.id=cg.operational_day_id WHERE cg.indent_group_id=? AND cg.branch_id=? AND cg.status=1';
        $params=[$group,$branch];if($cutoff){$sql.=' AND od.business_date>?';$params[]=$cutoff;}
        $q=$db->prepare($sql);$q->execute($params);$cashGiven=(float)$q->fetchColumn();
    }
    $outstanding=$brought+(float)($debits['amount']??0)+$cashGiven-(float)($paid['amount']??0);
    $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM credit_security_deposits WHERE indent_group_id=? AND branch_id=? AND status=1');$q->execute([$group,$branch]);$deposit=(string)$q->fetchColumn();
    $q=$db->prepare('SELECT id,name,vehicle_no,mobile,status FROM indent_customers WHERE indent_group_id=? ORDER BY id');$q->execute([$group]);$beneficiaries=$q->fetchAll(PDO::FETCH_ASSOC);
    $vehicles=[];foreach($beneficiaries as $r) {if(trim((string)$r['vehicle_no'])!=='')$vehicles[]=$r;}
    $q=$db->prepare('SELECT id,series,number_start,number_end,vehicle_no,issued_on FROM credit_customer_slip_books WHERE indent_group_id=? AND branch_id=? ORDER BY id DESC LIMIT 100');$q->execute([$group,$branch]);$books=$q->fetchAll(PDO::FETCH_ASSOC);
    // Match posted slip numbers only: a saved book allocation does not create a sale.
    $q=$db->prepare('SELECT ii.issue_no FROM indent_issues ii JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN operational_days od ON od.id=ii.operational_day_id
        WHERE ic.indent_group_id=? AND od.branch_id=? AND ii.status=1 ORDER BY ii.id DESC LIMIT 10000');
    $q->execute([$group,$branch]);$usedNos=$q->fetchAll(PDO::FETCH_COLUMN);
    foreach($books as &$b) {$used=0;foreach($usedNos as $no){
       $no=(string)$no;$series=(string)$b['series'];
       if(str_starts_with($no,$series)){
         $part=substr($no,strlen($series));$part=ltrim($part,'-/ ');
         if(ctype_digit($part) && (int)$part >= (int)$b['number_start'] && (int)$part <=(int)$b['number_end'])$used++;
       }
    }$b['issued_count']=(int)$b['number_end']-(int)$b['number_start']+1;$b['used_count']=$used;$b['pending_count']=max(0,$b['issued_count']-$used);}unset($b);
    $discounts=cd_discounts($g);
    $q=$db->prepare('SELECT id,name FROM fuel_types WHERE company_id=? AND status=1 ORDER BY name');$q->execute([$company]);$fuels=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT id,name FROM lube_products WHERE company_id=? AND status=1 ORDER BY name');$q->execute([$company]);$lubes=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT id,method_code,method_name,requires_reference FROM payment_methods WHERE status=1 AND (company_id=? OR company_id IS NULL) ORDER BY method_name');$q->execute([$company]);$methods=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT d.id,d.deposit_date,d.amount,d.reference_no,d.status,pm.method_name FROM credit_security_deposits d JOIN payment_methods pm ON pm.id=d.payment_method_id WHERE d.branch_id=? AND d.indent_group_id=? ORDER BY d.id DESC LIMIT 100');$q->execute([$branch,$group]);$deposits=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT DATE_FORMAT(od.business_date,\'%Y-%m\') AS month, COALESCE(SUM(ROUND(ii.quantity*ii.rate,2)),0) AS amount FROM indent_issues ii
      JOIN indent_customers ic ON ic.id=ii.indent_customer_id JOIN operational_days od ON od.id=ii.operational_day_id
      WHERE ic.indent_group_id=? AND od.branch_id=? AND ii.status=1 AND od.business_date>=? GROUP BY DATE_FORMAT(od.business_date,\'%Y-%m\')');
    $first=(new DateTimeImmutable('first day of this month',new DateTimeZone((string)env_value('APP_TIMEZONE','Asia/Kolkata'))))->modify('-5 months');
    $q->execute([$group,$branch,$first->format('Y-m-d')]);$monthlyMap=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$monthlyMap[(string)$r['month']]=(string)$r['amount'];
    $months=[];for($i=0;$i<6;$i++){$m=$first->modify('+'.$i.' months');$key=$m->format('Y-m');$months[]=['month'=>$key,'label'=>$m->format('M Y'),'amount'=>$monthlyMap[$key]??'0.00'];}
    return ['customer'=>$g,'profile'=>$profile,'opening'=>$opening,'summary'=>[
         'outstanding'=>cd_money($outstanding),'posted_slips'=>(int)($debits['count']??0),'posted_sales'=>(string)($debits['amount']??'0'),
         'collections'=>(string)($paid['amount']??'0'),'cash_given'=>cd_money($cashGiven),'opening'=>cd_money($brought),'deposit'=>$deposit,
         'vehicle_count'=>count($vehicles)],
         'vehicles'=>$vehicles,'books'=>$books,'discounts'=>$discounts,'fuels'=>$fuels,'lubes'=>$lubes,'methods'=>$methods,'deposits'=>$deposits,'months'=>$months,
         'allowed_actions'=>array_map('intval',$access['actions']),'business_date'=>cd_today()];
}
function cd_save(PDO $db,int $branch,int $company,int $group,array $raw,string $op,array $access): never {
  $actor=(int)$access['user']['id'];$db->beginTransaction();
  try {
    $account=cd_group($db,$branch,$group,true);
    if($op==='deactivate'){
      if((int)$account['status']===0)cd_fail('Customer is already inactive.',409);
      $db->prepare('UPDATE indent_groups SET status=0 WHERE id=? AND branch_id=?')->execute([$group,$branch]);
    } elseif($op==='credit_limit'){
      $limit=cd_decimal($raw['credit_limit']??'','Credit limit');
      $db->prepare('UPDATE indent_groups SET credit_limit=? WHERE id=? AND branch_id=?')->execute([$limit,$group,$branch]);
    } elseif($op==='service_charge'){
      $pct=cd_decimal($raw['service_charge_pct']??'','Service charge percent',3,100);
      $db->prepare('UPDATE indent_groups SET service_charge_pct=? WHERE id=? AND branch_id=?')->execute([$pct,$group,$branch]);
    } elseif($op==='profile') {
      $name=cd_text($raw['name']??'','Customer name',150);if(!$name)cd_fail('Customer name required.');
      $mobile=cd_text($raw['contact_mobile']??'','Mobile',20);
      $cycle=cd_text($raw['billing_cycle']??'Monthly','Billing cycle',30);
      if(!in_array($cycle,['Daily','Weekly','Fortnightly','Monthly','Quarterly'],true))cd_fail('Invalid billing cycle.');
      $days=filter_var($raw['credit_days']??0,FILTER_VALIDATE_INT);if($days===false||$days<0||$days>365)cd_fail('Follow-up days must be 0–365.');
      $fields=['address'=>500,'email'=>190,'gstin'=>15,'pan'=>10,'aadhaar'=>12,'authorised_name'=>150,'authorised_designation'=>100,'authorised_mobile'=>20,'state_name'=>80,'district'=>100,'code_number'=>50];
      $p=[];foreach($fields as $key=>$max)$p[$key]=cd_text($raw[$key]??'',$key,$max);
      if($p['email']!==''&&!filter_var($p['email'],FILTER_VALIDATE_EMAIL))cd_fail('Invalid email.');
      if($p['gstin']!==''&&!preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D',strtoupper($p['gstin'])))cd_fail('Invalid GSTIN.');
      if($p['pan']!==''&&!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/D',strtoupper($p['pan'])))cd_fail('Invalid PAN.');
      if($p['aadhaar']!==''&&!preg_match('/^\d{12}$/D',$p['aadhaar']))cd_fail('Aadhaar must have 12 digits.');
      $p['gstin']=strtoupper($p['gstin']);$p['pan']=strtoupper($p['pan']);
      $personal=in_array($raw['is_personal']??0,[1,'1',true],true)?1:0;
      $q=$db->prepare('SELECT id FROM indent_groups WHERE branch_id=? AND LOWER(name)=LOWER(?) AND id<>?');$q->execute([$branch,$name,$group]);if($q->fetchColumn())cd_fail('Customer name already exists.',409);
      $db->prepare('UPDATE indent_groups SET name=?,contact_mobile=?,billing_cycle=?,credit_days=? WHERE id=? AND branch_id=?')->execute([$name,$mobile?:null,$cycle,$days,$group,$branch]);
      $q=$db->prepare('SELECT id,name FROM indent_customers WHERE indent_group_id=? ORDER BY id LIMIT 2');$q->execute([$group]);$ben=$q->fetchAll(PDO::FETCH_ASSOC);
      if(count($ben)===1&&(string)$ben[0]['name']===(string)$account['name'])$db->prepare('UPDATE indent_customers SET name=?,mobile=? WHERE id=?')->execute([$name,$mobile?:null,$ben[0]['id']]);
      $keys=array_keys($fields);
      $assignments=implode(',',array_map(fn($x)=>'`'.$x.'`=?',$keys));
      $db->prepare("UPDATE indent_groups SET $assignments,is_personal=? WHERE id=? AND branch_id=?")
       ->execute(array_merge(array_values($p),[$personal,$group,$branch]));
    } elseif($op==='discounts'){
      $rows=$raw['rows']??null;if(!is_array($rows)||count($rows)>100)cd_fail('Invalid discount rows.');
      $clean=[];$seen=[];
      foreach($rows as $r){if(!is_array($r))cd_fail('Invalid discount record.');
         $kind=(string)($r['product_kind']??'');if(!in_array($kind,['FUEL','LUBE'],true))cd_fail('Invalid discount product category.');
         $id=cd_id($r['product_id']??null,'discount product');$type=(string)($r['discount_type']??'');if(!in_array($type,['AMOUNT','PERCENT'],true))cd_fail('Invalid discount type.');
         $amount=cd_decimal($r['discount_value']??'0','Discount',3,$type==='PERCENT'?100:999999);
         $sql=$kind==='FUEL'?'SELECT id FROM fuel_types WHERE id=? AND company_id=?':'SELECT id FROM lube_products WHERE id=? AND company_id=?';
         $check=$db->prepare($sql);$check->execute([$id,$company]);if(!$check->fetchColumn())cd_fail('Product not in your company.');
         $key=$kind.':'.$id;if(isset($seen[$key]))cd_fail('Duplicate discount product.');$seen[$key]=true;
         $clean[]=['product_kind'=>$kind,'product_id'=>$id,'discount_type'=>$type,'discount_value'=>$amount];
      }
      // Preferences are stored on this exact credit account; posted slips remain immutable.
      $settings=json_encode($clean,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
      $db->prepare('UPDATE indent_groups SET discount_settings=? WHERE id=? AND branch_id=?')
         ->execute([$settings,$group,$branch]);
    } elseif($op==='issue_book'){
      $series=cd_text($raw['series']??'','Book series',25);if($series===''||!preg_match('/^[A-Za-z0-9_-]+$/D',$series))cd_fail('Book series must contain letters, digits, - or _.');
      $start=filter_var($raw['start']??null,FILTER_VALIDATE_INT);$end=filter_var($raw['end']??null,FILTER_VALIDATE_INT);
      if($start===false||$end===false||$start<1||$end<$start||$end-$start>9999)cd_fail('Enter a valid book range up to 10,000 slips.');
      $vehicle=cd_text($raw['vehicle_no']??'','Vehicle number',30);$date=cd_date($raw['issued_on']??'');if($date>cd_today())cd_fail('Future issue date not allowed.');
      day_lock_guard($db,$branch,$date,'Issuing this slip book');
      $branchLock=$db->prepare('SELECT id FROM branches WHERE id=? FOR UPDATE');$branchLock->execute([$branch]);
      $q=$db->prepare('SELECT id FROM credit_customer_slip_books WHERE branch_id=? AND series=? AND number_start<=? AND number_end>=? LIMIT 1');
      $q->execute([$branch,$series,$end,$start]);if($q->fetchColumn())cd_fail('Book number range overlaps an existing issued range.',409);
      $db->prepare('INSERT INTO credit_customer_slip_books(branch_id,indent_group_id,series,number_start,number_end,vehicle_no,issued_on,created_by) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$branch,$group,$series,$start,$end,$vehicle?:null,$date,$actor]);
    } elseif($op==='vehicle'){
      $vehicle=mb_strtoupper(cd_text($raw['vehicle_no']??'','Vehicle number',30));if(!$vehicle)cd_fail('Vehicle number required.');
      $person=cd_text($raw['name']??'','Driver or beneficiary name',150);if(!$person)$person=(string)$account['name'];
      $mobile=cd_text($raw['mobile']??'','Mobile',20);
      $q=$db->prepare('SELECT ic.id FROM indent_customers ic JOIN indent_groups ig ON ig.id=ic.indent_group_id WHERE ic.indent_group_id=? AND ig.branch_id=? AND UPPER(ic.vehicle_no)=?');$q->execute([$group,$branch,$vehicle]);if($q->fetchColumn())cd_fail('This vehicle is already registered to the customer.',409);
      $db->prepare('INSERT INTO indent_customers(indent_group_id,name,vehicle_no,mobile,status) VALUES (?,?,?,?,1)')->execute([$group,$person,$vehicle,$mobile?:null]);
    } elseif($op==='deposit'){
      $amount=cd_decimal($raw['amount']??'','Deposit amount');if((float)$amount<=0)cd_fail('Deposit amount must be positive.');
      $date=cd_date($raw['date']??'');if($date>cd_today())cd_fail('Future deposit not allowed.');
      $dayQ=$db->prepare('SELECT id FROM operational_days WHERE branch_id=? AND business_date=? AND status=1 FOR UPDATE');$dayQ->execute([$branch,$date]);$day=(int)$dayQ->fetchColumn();if(!$day)cd_fail('Open the selected business day before recording a deposit.',409);
      $method=cd_id($raw['method_id']??null,'payment method');$q=$db->prepare('SELECT id,requires_reference FROM payment_methods WHERE id=? AND status=1 AND (company_id=? OR company_id IS NULL)');$q->execute([$method,$company]);$m=$q->fetch(PDO::FETCH_ASSOC);if(!$m)cd_fail('Invalid payment method.');
      $ref=cd_text($raw['reference_no']??'','Reference number',100);if((int)$m['requires_reference'] && $ref==='')cd_fail('Payment reference required for this mode.');
      $db->prepare('INSERT INTO credit_security_deposits(branch_id,indent_group_id,operational_day_id,payment_method_id,deposit_date,amount,reference_no,status,created_by) VALUES (?,?,?,?,?,?,?,1,?)')
        ->execute([$branch,$group,$day,$method,$date,$amount,$ref?:null,$actor]);
    } else cd_fail('Unknown operation.');
    audit_log($actor,cd_auth($op),['company_id'=>$company,'branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],'record_id'=>$group,'new_data'=>['operation'=>$op,'group_id'=>$group]]);
    $db->commit();json_success('Saved successfully.',['ref'=>encryptReference('credit-customer',$group)]);
  } catch(Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
}
try {
  $method=request_method();if(!in_array($method,['GET','POST'],true))cd_fail('Method not allowed.',405);
  $raw=$method==='POST'?request_data():[];$op=(string)($raw['operation']??'');
  $action=$method==='POST'?cd_auth($op):ACTION_VIEW;if(!$action)cd_fail('Unsupported operation.');
  $access=require_permission('credit-customers.php',$action);
  $db=db();[$branch,$company]=cd_branch($db,$access['user']);cd_migration($db);
  // Account reference is opaque and authenticated; the account lookup below also
  // checks the authenticated branch. Never trust a decrypted ID as authorization.
  $reference = $method === 'POST' ? (string)($raw['ref'] ?? '') : (string)($_GET['ref'] ?? '');
  if ($reference === '' || strlen($reference) > 350) cd_fail('Invalid customer reference.', 400);
  try {
      $group = decryptReference($reference, 'credit-customer');
  } catch (Throwable $error) {
      cd_fail('Invalid customer reference.', 400);
  }
  if($method==='GET')json_success('Credit customer detail loaded.',cd_detail($db,$branch,$company,$group,$access));
  cd_save($db,$branch,$company,$group,$raw,$op,$access);
} catch(Throwable $e) {
  if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500)json_error($e->getMessage(),$e->getCode());
  if($e instanceof PDOException && (string)$e->getCode()==='23000')json_error('A duplicate or linked record prevented the change.',409);
  error_log('Credit Customer Detail: '.$e->getMessage());json_error('Credit customer detail request failed. Check the server log.',500);
}
