<?php
/** EDC read model, reuses bank decimal helpers. No direct HTTP access. */
declare(strict_types=1);
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){http_response_code(404);exit;}
require_once __DIR__.'/bank-ledger-service.php';
function el_machines(PDO $db,int $branch):array {
 $rows=bl_rows($db,'SELECT id,machine_name AS name,provider_name,terminal_id,bank_account_id,opening_due_amount AS opening,opening_due_date AS baseline_date,status FROM swiping_machines WHERE branch_id=? ORDER BY machine_name,id',[$branch]);
 $links=bl_setting($db,$branch,'bunk_edc_wallet_bank_master_links_v1');$banks=bl_banks($db,$branch);$out=[];
 foreach($rows as $r){$id=(int)$r['id'];$key=$r['bank_account_id']?'account:'.$r['bank_account_id']:($links['edc'][(string)$id]??'');$mapped=null;foreach($banks as $b)if(in_array($key,$b['aliases'],true)&&$b['active']){$mapped=$b;break;}
  $r['id']=$id;$r['active']=(int)$r['status']===1;$r['bank_key']=$mapped['key']??null;$r['bank_name']=$mapped['name']??null;$out[$id]=$r;
 }return $out;
}
function el_machine(array $machines,mixed $raw,bool $active=true):array{$id=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!isset($machines[$id])||($active&&!$machines[$id]['active']))bl_fail('Select a valid EDC machine in your branch.',403);return $machines[$id];}
function el_saved_cents(mixed $v):int{if(is_int($v)||is_float($v)){if(!is_finite((float)$v)||abs((float)$v)>9999999999999)bl_fail('Invalid saved tender amount.',409);$v=number_format((float)$v,2,'.','');}if(!is_string($v))bl_fail('Invalid saved tender amount.',409);return bl_cents($v);}
/** Read original finalized duty declarations exactly once, not a duplicated financial posting. */
function el_automatic(PDO $db,int $branch,int $company,string $to,array $machines):array{
 $methods=array_column(bl_rows($db,"SELECT id FROM payment_methods WHERE method_code='CARD' AND (company_id=? OR company_id IS NULL)",[$company]),'id');
 $snapshots=bl_rows($db,'SELECT es.id,es.work_shift_id,emp.name AS cashier,o.business_date,ws.shift_name,csc.closing_json FROM employee_shifts es JOIN operational_days o ON o.id=es.operational_day_id AND o.branch_id=? JOIN employees emp ON emp.id=es.employee_id AND emp.branch_id=o.branch_id JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=o.branch_id JOIN cashier_shift_closings csc ON csc.shift_id=es.id AND csc.status=2 WHERE o.business_date<=? AND es.status=2 ORDER BY o.business_date,es.id',[$branch,$to]);
 $rows=[];$issues=[];$seen=[];
 foreach($snapshots as $s){$date=$s['business_date'];if(isset($seen[$s['id']])){$issues[]=['date'=>$date,'message'=>'Multiple finalized snapshots for a duty.'];continue;}$seen[$s['id']]=true;$j=json_decode((string)$s['closing_json'],true);if(!is_array($j)){$issues[]=['date'=>$date,'message'=>'Unreadable finalized duty snapshot.'];continue;}
  foreach($methods as $method){$declared=el_saved_cents($j['tenders'][$method]??0);$sum=0;foreach(($j['tender_details'][$method]??[]) as $idx=>$e){if(!is_array($e))continue;$n=el_saved_cents($e['amount']??0);if($n<=0)continue;$sum=bl_add($sum,$n);$id=(int)($e['provider_id']??0);if(!isset($machines[$id])){$issues[]=['date'=>$date,'message'=>'Unassigned EDC declaration.'];continue;}
   $rows[]=['id'=>'duty:'.$s['id'].':'.$method.':'.$idx,'machine_id'=>$id,'name'=>$machines[$id]['name'],'date'=>$date,'kind'=>'automatic','narration'=>'Settlement amount declared - '.$s['cashier'],'pending'=>bl_decimal($n),'received'=>null,'shift_id'=>(int)$s['work_shift_id'],'shift'=>$s['shift_name'],'cashier'=>$s['cashier'],'shift_ref'=>encryptReference('employee-shift',(int)$s['id']),'notes'=>(string)($e['notes']??''),'reference'=>(string)($e['reference']??''),'txn_count'=>$e['slips']??null];
  }$creditIncluded=el_saved_cents($j['summary']['financial']['credit_tenders'][$method]??0);if(bl_add($sum,$creditIncluded)!==$declared)$issues[]=['date'=>$date,'message'=>'EDC provider details do not match a finalized duty declaration.'];}
 }return ['rows'=>$rows,'issues'=>$issues];
}
function el_manual_rows(PDO $db,int $branch,string $to,array $machines):array{
 if(!bl_has($db,'edc_transactions'))return [];$out=[];
 foreach(bl_rows($db,'SELECT t.*,ws.shift_name FROM edc_transactions t LEFT JOIN work_shifts ws ON ws.id=t.shift_id AND ws.branch_id=t.branch_id WHERE t.branch_id=? AND t.transaction_date<=? AND t.status=1 ORDER BY t.transaction_date,t.id',[$branch,$to]) as $r){$id=(int)$r['machine_id'];if(!isset($machines[$id]))continue;$manual=$r['transaction_type']==='manual';$out[]=['id'=>'edc:'.$r['id'],'machine_id'=>$id,'name'=>$machines[$id]['name'],'date'=>$r['transaction_date'],'kind'=>$r['transaction_type'],'narration'=>$manual?'Manual settlement':'Amount received','pending'=>$manual?$r['amount']:null,'received'=>$manual?null:$r['amount'],'shift_id'=>(int)($r['shift_id']??0),'shift'=>$r['shift_name']??'','cashier'=>'','shift_ref'=>null,'notes'=>$r['notes'],'reference'=>$manual?$r['batch_number']:$r['reference_no'],'txn_count'=>$r['txn_count'],'bank_transaction_id'=>$r['bank_transaction_id']];}
 return $out;
}
/** Credit-customer payments taken by Card or Wallet add to what the machine/wallet owes the bunk. Read straight from the receipts, once. */
function el_credit_rows(PDO $db,int $branch,string $to,array $accounts,string $methodCode,string $column,string $key):array{
 $out=[];
 foreach(bl_rows($db,"SELECT pa.id,pa.amount,pa.reference_no,pa.$column AS pid,od.business_date,c.receipt_no,COALESCE(ig.name,'Customer') AS customer,COALESCE(e.name,'') AS cashier FROM payment_allocations pa JOIN collections c ON c.id=pa.collection_id JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id JOIN payment_methods pm ON pm.id=pa.payment_method_id LEFT JOIN indent_groups ig ON ig.id=c.indent_group_id LEFT JOIN employees e ON e.id=c.received_by WHERE c.branch_id=? AND c.status=1 AND pa.clearing_status IN (1,2) AND pm.method_code=? AND pa.$column IS NOT NULL AND od.business_date<=? ORDER BY od.business_date,pa.id",[$branch,$methodCode,$to]) as $r){
  $id=(int)$r['pid'];if(!isset($accounts[$id]))continue;
  $out[]=['id'=>'credit:'.$r['id'],$key=>$id,'name'=>$accounts[$id]['name'],'date'=>$r['business_date'],'kind'=>'credit','narration'=>'Credit payment - '.$r['customer'],'pending'=>$r['amount'],'received'=>null,'shift_id'=>0,'shift'=>'','cashier'=>$r['cashier'],'shift_ref'=>null,'notes'=>(string)$r['receipt_no'],'reference'=>(string)($r['reference_no']??''),'txn_count'=>1];
 }
 return $out;
}
function el_history(PDO $db,int $branch,int $company,string $to,array $machines):array{$a=el_automatic($db,$branch,$company,$to,$machines);$a['rows']=array_merge($a['rows'],el_manual_rows($db,$branch,$to,$machines),el_credit_rows($db,$branch,$to,$machines,'CARD','card_machine_id','machine_id'));usort($a['rows'],static fn($x,$y)=>[$x['date'],$x['received']!==null,$x['id']]<=>[$y['date'],$y['received']!==null,$y['id']]);return $a;}
/** Two ranges select display rows only. Running balances always include intervening posted records. */
function el_report(array $machine,array $history,string $pf,string $pt,string $rf,string $rt):array{
 $from=min($pf,$rf);$to=max($pt,$rt);$base=$machine['baseline_date'];$baseKnown=$base&&$machine['opening']!==null&&$base<=$to;$running=$baseKnown?bl_cents((string)$machine['opening']):null;$opening=$baseKnown&&$base<=$from?$running:null;$rows=[];$p=0;$r=0;$issues=[];$automatic=[];$manual=[];
 foreach($history['rows'] as $m){if($m['machine_id']!==$machine['id']||$m['date']>$to)continue;$k=$m['date'].':'.$m['shift_id'];if($m['kind']==='automatic')$automatic[$k]=true;elseif($m['kind']==='manual')$manual[$k]=true;}
 foreach($history['issues'] as $i)if($i['date']<=$to&&(!$base||$i['date']>$base))$issues[$i['message']]=true;
 foreach(array_intersect_key($automatic,$manual) as $k=>$v)if(!$base||substr($k,0,10)>$base)$issues['Manual settlement overlaps a finalized duty on the same machine, date and shift. Review before relying on balances.']=true;
 foreach($history['rows'] as $m){if($m['machine_id']!==$machine['id']||$m['date']>$to)continue;$pc=$m['pending']===null?0:bl_cents((string)$m['pending']);$rc=$m['received']===null?0:bl_cents((string)$m['received']);$after=$baseKnown&&$m['date']>$base;
  if($after)$running=erp_calc_checked_balance_cents($running,$pc,$rc);if($m['date']<$from){if($after&&$base<=$from)$opening=$running;continue;}
  $show=$m['pending']!==null?($m['date']>=$pf&&$m['date']<=$pt):($m['date']>=$rf&&$m['date']<=$rt);
  if(!$show)continue;$p=bl_add($p,$pc);$r=bl_add($r,$rc);$m['balance']=$after?bl_decimal($running):null;$m['included_in_baseline']=$base&&$m['date']<=$base;$rows[]=$m;
 }
 if($issues){$running=$opening=null;foreach($rows as &$row)$row['balance']=null;unset($row);}
 return ['opening'=>$opening===null?null:bl_decimal($opening),'closing'=>$running===null?null:bl_decimal($running),'pending'=>bl_decimal($p),'received'=>bl_decimal($r),'period_difference'=>bl_decimal($p-$r),'baseline_date'=>$base,'baseline_amount'=>$machine['opening'],'from'=>$from,'to'=>$to,'rows'=>$rows,'warnings'=>array_keys($issues)];
}
function el_check_date(array $m,string $date):void{if($m['baseline_date']&&$date<=$m['baseline_date'])bl_fail('Transaction must be after the EDC opening baseline date.',409);}
function el_guard_opening(PDO $db,int $branch,int $company,array $old,string $date):void{
 $machines=el_machines($db,$branch);$hist=el_history($db,$branch,$company,date('Y-m-d'),$machines);foreach($hist['rows'] as $m)if($m['machine_id']===$old['id']&&($old['stored_date']!==null||$date>=$m['date']))bl_fail('Opening balance cannot overwrite recorded EDC history. Set a first baseline before the first movement.',409);
}
