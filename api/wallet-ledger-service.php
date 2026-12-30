<?php
/** Wallet read model, reuses bank decimal helpers. No direct HTTP access. */
declare(strict_types=1);
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){http_response_code(404);exit;}
require_once __DIR__.'/edc-ledger-service.php';
function wl_wallets(PDO $db,int $branch):array {
 $rows=bl_rows($db,'SELECT id,wallet_name AS name,provider_name,wallet_code,bank_account_id,opening_due_amount AS opening,opening_due_date AS baseline_date,status FROM wallet_accounts WHERE branch_id=? ORDER BY wallet_name,id',[$branch]);
 $links=bl_setting($db,$branch,'bunk_edc_wallet_bank_master_links_v1');$banks=bl_banks($db,$branch);$out=[];
 foreach($rows as $r){$id=(int)$r['id'];$key=$r['bank_account_id']?'account:'.$r['bank_account_id']:($links['wallet'][(string)$id]??'');$mapped=null;foreach($banks as $b)if(in_array($key,$b['aliases'],true)&&$b['active']){$mapped=$b;break;}
  $r['id']=$id;$r['active']=(int)$r['status']===1;$r['bank_key']=$mapped['key']??null;$r['bank_name']=$mapped['name']??null;$out[$id]=$r;
 }return $out;
}
function wl_wallet(array $wallets,mixed $raw,bool $active=true):array{$id=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!isset($wallets[$id])||($active&&!$wallets[$id]['active']))bl_fail('Select a valid wallet in your branch.',403);return $wallets[$id];}
/** Read original finalized duty declarations exactly once, not a duplicated financial posting. */
function wl_automatic(PDO $db,int $branch,int $company,string $to,array $wallets):array{
 $methods=array_column(bl_rows($db,"SELECT id FROM payment_methods WHERE method_code='UPI' AND (company_id=? OR company_id IS NULL)",[$company]),'id');
 $snapshots=bl_rows($db,'SELECT es.id,es.work_shift_id,emp.name AS cashier,o.business_date,ws.shift_name,csc.closing_json FROM employee_shifts es JOIN operational_days o ON o.id=es.operational_day_id AND o.branch_id=? JOIN employees emp ON emp.id=es.employee_id AND emp.branch_id=o.branch_id JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=o.branch_id JOIN cashier_shift_closings csc ON csc.shift_id=es.id AND csc.status=2 WHERE o.business_date<=? AND es.status=2 ORDER BY o.business_date,es.id',[$branch,$to]);
 $rows=[];$issues=[];$seen=[];
 foreach($snapshots as $s){$date=$s['business_date'];if(isset($seen[$s['id']])){$issues[]=['date'=>$date,'message'=>'Multiple finalized snapshots for a duty.'];continue;}$seen[$s['id']]=true;$j=json_decode((string)$s['closing_json'],true);if(!is_array($j)){$issues[]=['date'=>$date,'message'=>'Unreadable finalized duty snapshot.'];continue;}
  foreach($methods as $method){$declared=el_saved_cents($j['tenders'][$method]??0);$sum=0;foreach(($j['tender_details'][$method]??[]) as $idx=>$e){if(!is_array($e))continue;$n=el_saved_cents($e['amount']??0);if($n<=0)continue;$sum=bl_add($sum,$n);$id=(int)($e['provider_id']??0);if(!isset($wallets[$id])){$issues[]=['date'=>$date,'message'=>'Unassigned Wallet declaration.'];continue;}
   $rows[]=['id'=>'duty:'.$s['id'].':'.$method.':'.$idx,'wallet_id'=>$id,'name'=>$wallets[$id]['name'],'date'=>$date,'kind'=>'automatic','narration'=>'Settlement amount declared - '.$s['cashier'],'pending'=>bl_decimal($n),'received'=>null,'shift_id'=>(int)$s['work_shift_id'],'shift'=>$s['shift_name'],'cashier'=>$s['cashier'],'shift_ref'=>encryptReference('employee-shift',(int)$s['id']),'notes'=>(string)($e['notes']??''),'reference'=>(string)($e['reference']??''),'txn_count'=>$e['slips']??null];
  }$creditIncluded=el_saved_cents($j['summary']['financial']['credit_tenders'][$method]??0);if(bl_add($sum,$creditIncluded)!==$declared)$issues[]=['date'=>$date,'message'=>'Wallet provider details do not match a finalized duty declaration.'];}
 }return ['rows'=>$rows,'issues'=>$issues];
}
function wl_manual_rows(PDO $db,int $branch,string $to,array $wallets):array{
 if(!bl_has($db,'wallet_transactions'))return [];$out=[];
 foreach(bl_rows($db,'SELECT t.*,ws.shift_name FROM wallet_transactions t LEFT JOIN work_shifts ws ON ws.id=t.shift_id AND ws.branch_id=t.branch_id WHERE t.branch_id=? AND t.transaction_date<=? AND t.status=1 ORDER BY t.transaction_date,t.id',[$branch,$to]) as $r){$id=(int)$r['wallet_id'];if(!isset($wallets[$id]))continue;$manual=$r['transaction_type']==='manual';$out[]=['id'=>'wallet:'.$r['id'],'wallet_id'=>$id,'name'=>$wallets[$id]['name'],'date'=>$r['transaction_date'],'kind'=>$r['transaction_type'],'narration'=>$manual?'Manual settlement':'Amount received','pending'=>$manual?$r['amount']:null,'received'=>$manual?null:$r['amount'],'shift_id'=>(int)($r['shift_id']??0),'shift'=>$r['shift_name']??'','cashier'=>'','shift_ref'=>null,'notes'=>$r['notes'],'reference'=>$manual?$r['batch_number']:$r['reference_no'],'txn_count'=>$r['txn_count'],'bank_transaction_id'=>$r['bank_transaction_id']];}
 return $out;
}
function wl_history(PDO $db,int $branch,int $company,string $to,array $wallets):array{$a=wl_automatic($db,$branch,$company,$to,$wallets);$a['rows']=array_merge($a['rows'],wl_manual_rows($db,$branch,$to,$wallets),el_credit_rows($db,$branch,$to,$wallets,'UPI','wallet_id','wallet_id'));usort($a['rows'],static fn($x,$y)=>[$x['date'],$x['received']!==null,$x['id']]<=>[$y['date'],$y['received']!==null,$y['id']]);return $a;}
/** Two ranges select display rows only. Running balances always include intervening posted records. */
function wl_report(array $wallet,array $history,string $pf,string $pt,string $rf,string $rt):array{
 // The common EDC report engine expects machine_id; adapt only the in-memory rows.
 foreach($history['rows'] as &$row)$row['machine_id']=$row['wallet_id'];unset($row);
 $report=el_report($wallet,$history,$pf,$pt,$rf,$rt);
 foreach($report['rows'] as &$row)unset($row['machine_id']);unset($row);
 $report['warnings']=array_map(static fn($message)=>str_replace(['EDC','machine'],['Wallet','wallet'],$message),$report['warnings']);
 return $report;
}
function wl_check_date(array $m,string $date):void{if($m['baseline_date']&&$date<=$m['baseline_date'])bl_fail('Transaction must be after the Wallet opening baseline date.',409);}
function wl_guard_opening(PDO $db,int $branch,int $company,array $old,string $date):void{
 $wallets=wl_wallets($db,$branch);$hist=wl_history($db,$branch,$company,date('Y-m-d'),$wallets);foreach($hist['rows'] as $m)if($m['wallet_id']===$old['id']&&($old['stored_date']!==null||$date>=$m['date']))bl_fail('Opening balance cannot overwrite recorded Wallet history. Set a first baseline before the first movement.',409);
}
