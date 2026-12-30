<?php
/** Shared bank ledger read model. Include only from authenticated API endpoints. */
declare(strict_types=1);
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
function bl_fail(string $m,int $code=422): never {throw new RuntimeException($m,$code);}
function bl_rows(PDO $db,string $sql,array $args=[]): array {$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);}
function bl_has(PDO $db,string $table): bool {return (bool)bl_rows($db,'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]);}
function bl_setting(PDO $db,int $branch,string $key,array $default=[]): array {
 $r=bl_rows($db,'SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key=? ORDER BY id DESC LIMIT 1',[$branch,$key]);
 if(!$r)return $default;$v=json_decode((string)$r[0]['setting_value'],true);if(!is_array($v))bl_fail('Invalid bank settings. Contact administrator.',409);return $v;
}
function bl_date(mixed $raw): string {if(!is_string($raw)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$raw))bl_fail('Choose a valid date.');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$raw);if(!$d||$d->format('Y-m-d')!==$raw||$raw<'2000-01-01'||$raw>date('Y-m-d'))bl_fail('Choose a valid date up to today.');return $raw;}
function bl_text(mixed $raw,int $max,bool $required=false): string {if(!is_string($raw))bl_fail('Invalid text field.');$s=trim($raw);if(strlen($s)>$max||($required&&$s===''))bl_fail('Check required fields and text length.');return $s;}
function bl_amount(mixed $raw): string {if(!is_string($raw)||!preg_match('/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/D',$raw)||bl_cents($raw)<=0)bl_fail('Enter a positive amount with up to two decimals.');return bl_decimal(bl_cents($raw));}
function bl_cents(string $amount): int {if(!preg_match('/^-?\d{1,16}(?:\.\d{1,2})?$/D',$amount))bl_fail('Invalid recorded amount.',409);$neg=str_starts_with($amount,'-');$p=explode('.',ltrim($amount,'-'),2);$n=(int)($p[0].str_pad($p[1]??'',2,'0'));return $neg?-$n:$n;}
function bl_decimal(int $n): string {$s=(string)$n;$neg=$n<0;$s=str_pad(ltrim($s,'-'),3,'0',STR_PAD_LEFT);return ($neg?'-':'').substr($s,0,-2).'.'.substr($s,-2);}
function bl_add(int $a,int $b): int {return erp_calc_add_cents($a,$b);}
/** Stable account keys; linked masters use the real account ID with historical master aliases. */
function bl_banks(PDO $db,int $branch): array {
 $accounts=[];foreach(bl_rows($db,'SELECT id,bank_name,account_type,status,opening_balance,opening_balance_date FROM bank_accounts WHERE branch_id=? ORDER BY bank_name,id',[$branch]) as $a){$accounts[(int)$a['id']]=$a;}
 $master=bl_setting($db,$branch,'bunk_bank_master_v1');$virtual=bl_setting($db,$branch,'opening_bank_master_balances_v1',['balances'=>[]])['balances']??[];
 $out=[];$linked=[];foreach($master as $m){if(!is_array($m)||!preg_match('/^[a-f0-9]{16}$/D',(string)($m['id']??'')))continue;$mk='master:'.$m['id'];$id=(int)($m['bank_account_id']??0);$active=(int)($m['status']??1)===1;$v=$virtual[$m['id']]??[];
  if($id){if(!isset($accounts[$id])){if($active)bl_fail('Bank master points to a missing account.',409);continue;}$a=$accounts[$id];$key='account:'.$id;$linked[$id]=true;
   if(isset($out[$key])){$out[$key]['aliases'][]=$mk;$out[$key]['active']=$out[$key]['active']||($active&&(int)$a['status']===1);continue;}
   $out[$key]=['key'=>$key,'aliases'=>[$key,$mk],'opening_key'=>$mk,'name'=>(string)$m['name'],'account_type'=>(string)$m['account_type'],'account_id'=>$id,'active'=>$active&&(int)$a['status']===1,'date'=>$a['opening_balance_date']?:($v['date']??null),'opening'=>$a['opening_balance_date']?(string)$a['opening_balance']:($v['amount']??null)];
  }else{$out[$mk]=['key'=>$mk,'aliases'=>[$mk],'opening_key'=>$mk,'name'=>(string)$m['name'],'account_type'=>(string)$m['account_type'],'account_id'=>null,'active'=>$active,'date'=>$v['date']??null,'opening'=>$v['amount']??null];}
 }
 foreach($accounts as $id=>$a){if(isset($linked[$id]))continue;$key='account:'.$id;$out[$key]=['key'=>$key,'aliases'=>[$key],'opening_key'=>$key,'name'=>$a['bank_name'],'account_type'=>$a['account_type'],'account_id'=>$id,'active'=>(int)$a['status']===1,'date'=>$a['opening_balance_date']?:null,'opening'=>$a['opening_balance_date']?(string)$a['opening_balance']:null];}
 return $out;
}
function bl_bank(array $banks,mixed $key,bool $active=true): array {if(!is_string($key)||!isset($banks[$key])||($active&&!$banks[$key]['active']))bl_fail('Select a valid bank in your branch.',403);return $banks[$key];}
function bl_check_date(array $bank,string $date): void {if($bank['date']&&$date<=$bank['date'])bl_fail('Transaction date must be after the bank opening balance date (end-of-day baseline).',409);}
function bl_open_day(PDO $db,int $branch,string $date): array {$r=bl_rows($db,'SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? FOR UPDATE',[$branch,$date]);if(!$r||(int)$r[0]['status']!==1)bl_fail('Open the DSR day before posting or reversing transactions.',409);return $r[0];}
function bl_categories(PDO $db,int $branch): array {
 $defaults=['incoming'=>['Interest Credited','Reward Credited'],'outgoing'=>['Amount Adjustment','ATM Withdrawal','Bank Charges Debited','Lubes Purchase','Penalty Charges','Salary','Tanker EMI']];$result=[];
 foreach($defaults as $direction=>$names)foreach($names as $name)$result[]=['id'=>substr(hash('sha256',$direction.'|'.$name),0,24),'direction'=>$direction,'name'=>$name,'active'=>true];
 return bl_setting($db,$branch,'bank_ledger_categories_v1',$result);
}
function bl_save_categories(PDO $db,int $branch,int $actor,array $cats): void {$q=$db->prepare("INSERT INTO app_settings (branch_id,setting_key,setting_value,description,updated_by) VALUES (?,'bank_ledger_categories_v1',?,'Bank ledger transaction types',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by),updated_at=NOW()");$q->execute([$branch,json_encode($cats,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$actor]);}
/** Query each transfer once, and map it to one incoming and one outgoing ledger entry. */
function bl_movements(PDO $db,int $branch,string $to,array $banks): array {
 $out=[];foreach($banks as $key=>$b)$out[$key]=[];$aliases=[];foreach($banks as $key=>$b)foreach($b['aliases'] as $a)$aliases[$a]=$key;
 if(bl_has($db,'bank_transactions'))foreach(bl_rows($db,'SELECT * FROM bank_transactions WHERE branch_id=? AND transaction_date<=? AND status=1 ORDER BY transaction_date,id',[$branch,$to]) as $r){
  $src=$aliases[$r['bank_key']]??null;$dst=$aliases[$r['destination_bank_key']??'']??null;$kind=$r['transaction_type'];$common=['id'=>'txn:'.$r['id'],'date'=>$r['transaction_date'],'reference'=>$r['reference_no']??'','notes'=>$r['notes']??'','source'=>'bank_transaction','cash_deposit'=>$kind==='cash_deposit','recorded_at'=>$r['created_at']];
  if($src!==null){$incoming=in_array($kind,['incoming','cash_deposit'],true);$label=$kind==='transfer'?'Transfer to '.($banks[$dst]['name']??$r['destination_name']):($kind==='cash_deposit'?'Cash Deposit':$r['category_name']);$out[$src][]=$common+['narration'=>$label,'incoming'=>$incoming?$r['amount']:null,'outgoing'=>$incoming?null:$r['amount']];}
  if($kind==='transfer'&&$dst!==null){$out[$dst][]=$common+['narration'=>'Transfer from '.($banks[$src]['name']??$r['bank_name']),'incoming'=>$r['amount'],'outgoing'=>null];}
 }
 if(bl_has($db,'day_book_bank_deposits'))foreach(bl_rows($db,'SELECT d.id,d.bank_account_id,d.amount,d.transaction_id,d.notes,d.created_at,o.business_date FROM day_book_bank_deposits d JOIN operational_days o ON o.id=d.operational_day_id AND o.branch_id=d.branch_id WHERE d.branch_id=? AND o.business_date<=? AND d.status=1 ORDER BY o.business_date,d.id',[$branch,$to]) as $r){$key='account:'.$r['bank_account_id'];if(isset($out[$key]))$out[$key][]=['id'=>'deposit:'.$r['id'],'date'=>$r['business_date'],'narration'=>'Cash Deposit','incoming'=>$r['amount'],'outgoing'=>null,'reference'=>$r['transaction_id'],'notes'=>$r['notes'],'source'=>'day_book_deposit','recorded_at'=>$r['created_at']];}
 // Cheques received from credit customers go into the bank account chosen on the payment (on the payment's business date).
 foreach(bl_rows($db,"SELECT pa.id,pa.amount,pa.cheque_bank_account_id,pa.cheque_no,pa.cheque_date,c.receipt_no,c.received_at,od.business_date,COALESCE(ig.name,'Customer') AS customer FROM payment_allocations pa JOIN collections c ON c.id=pa.collection_id JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id JOIN payment_methods pm ON pm.id=pa.payment_method_id AND pm.method_code='CHEQUE' LEFT JOIN indent_groups ig ON ig.id=c.indent_group_id WHERE c.branch_id=? AND c.status=1 AND pa.clearing_status IN (1,2) AND pa.cheque_bank_account_id IS NOT NULL AND od.business_date<=? ORDER BY od.business_date,pa.id",[$branch,$to]) as $r){
  $key='account:'.$r['cheque_bank_account_id'];if(!isset($out[$key]))continue;
  $out[$key][]=['id'=>'cheque:'.$r['id'],'date'=>$r['business_date'],'reference'=>(string)($r['cheque_no']??''),'notes'=>'Credit payment '.$r['receipt_no'].($r['cheque_date']?' - cheque dated '.$r['cheque_date']:''),'source'=>'credit_cheque','cash_deposit'=>false,'recorded_at'=>$r['received_at'],'narration'=>'Cheque received - '.$r['customer'],'incoming'=>$r['amount'],'outgoing'=>null];
 }
 foreach($out as &$rows)usort($rows,static fn($a,$b)=>[$a['date'],$a['recorded_at'],$a['source'],(int)substr(strrchr($a['id'],':'),1)]<=>[$b['date'],$b['recorded_at'],$b['source'],(int)substr(strrchr($b['id'],':'),1)]);unset($rows);return $out;
}
function bl_report(array $bank,array $moves,string $from,string $to): array {
 $base=$bank['date'];$running=$base&&$bank['opening']!==null&&$base<=$to?bl_cents((string)$bank['opening']):null;$opening=$running;
 if($base&&$base>$from)$opening=null;$inc=0;$out=0;$rows=[];
 foreach($moves as $m){$i=$m['incoming']===null?0:bl_cents((string)$m['incoming']);$o=$m['outgoing']===null?0:bl_cents((string)$m['outgoing']);
  if($m['date']<$from){if($running!==null&&$m['date']>$base){$running=erp_calc_checked_balance_cents($running,$i,$o);$opening=$running;}continue;}
  $inc=bl_add($inc,$i);$out=bl_add($out,$o);
  if($running!==null&&$m['date']>$base)$running=erp_calc_checked_balance_cents($running,$i,$o);
  $m['balance']=$running!==null&&$m['date']>$base?bl_decimal($running):null;$m['included_in_baseline']=$base!==null&&$m['date']<=$base;$rows[]=$m;
 }
 return ['opening'=>$opening===null?null:bl_decimal($opening),'baseline_date'=>$base,'baseline_amount'=>$bank['opening'],'closing'=>$running===null?null:bl_decimal($running),'incoming'=>bl_decimal($inc),'outgoing'=>bl_decimal($out),'rows'=>$rows];
}
/** Prevent rewriting a baseline over posted history. First-time baseline is allowed before earliest movement. */
function bl_guard_opening(PDO $db,int $branch,array $row,string $date): void {
 $banks=bl_banks($db,$branch);$bank=null;foreach($banks as $b)if($b['opening_key']===$row['key']||$b['key']===$row['key']||in_array($row['key'],$b['aliases'],true)){$bank=$b;break;}if(!$bank)return;
 $moves=bl_movements($db,$branch,date('Y-m-d'),$banks)[$bank['key']]??[];if(!$moves)return;
 if($row['stored_date']!==null||$date>=$moves[0]['date'])bl_fail('Opening balance cannot be reset over posted bank movements. Use an authorized correction workflow.',409);
}
