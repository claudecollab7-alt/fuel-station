<?php
/** Fuel Station ERP | Bank Accounts Ledger. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
require_once __DIR__ . '/bank-ledger-service.php';
try {
 $method=request_method();if(!in_array($method,['GET','POST'],true))bl_fail('Method not allowed.',405);
 $data=$method==='POST'?request_data():$_GET;$op=$method==='GET'?'report':($data['operation']??'');
 if(!in_array($op,['report','post','reverse','category_add','category_status'],true)||($method==='POST'&&$op==='report'))bl_fail('Unknown operation.');
 $access=require_permission('bunk-bank-accounts.php',in_array($op,['category_add','category_status'],true)?ACTION_UPDATE:ACTION_VIEW);
 $dsr=require_permission('dsr.php',$op==='post'?ACTION_POST:($op==='reverse'?ACTION_REVERSE:ACTION_VIEW));
 if(in_array($op,['post','reverse'],true))require_permission('bunk-bank-accounts.php',ACTION_UPDATE);
 $user=$access['user'];$branch=(int)($user['branch_id']??0);$actor=(int)$user['id'];$db=db();
 if($branch<1||(int)($user['role_type']??0)===2)bl_fail('Select an active branch login.',403);
 if($method==='POST')$db->beginTransaction();
 $scope=bl_rows($db,'SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1'.($method==='POST'?' FOR UPDATE':''),[$branch]);if(!$scope)bl_fail('Branch unavailable.',403);
 $company=(int)$scope[0]['company_id'];$banks=bl_banks($db,$branch);$categories=bl_categories($db,$branch);$installed=bl_has($db,'bank_transactions');$deposits=bl_has($db,'day_book_bank_deposits');
 $audit=static function(int $action,array $new,array $old=[],?int $id=null)use($actor,$branch,$company,$access):void{audit_log($actor,$action,['branch_id'=>$branch,'company_id'=>$company,'menu_id'=>(int)$access['menu']['id'],'record_id'=>$id,'old_data'=>$old,'new_data'=>$new]);};
 if($method==='GET'){
  $from=bl_date($data['from']??date('Y-m-d'));$to=bl_date($data['to']??$from);if($from>$to)bl_fail('Start date must not exceed end date.');
  if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>366)bl_fail('Select a range of at most 367 days.');
  $key=$data['bank']??'';if($key===''){$active=array_filter($banks,static fn($b)=>$b['active']);$key=array_key_first($active)??array_key_first($banks)??'';}
  $moves=bl_movements($db,$branch,$to,$banks);$report=null;$daily=[];
  if($key!=='')$report=bl_report(bl_bank($banks,$key,false),$moves[$key]??[],$from,$to);
  if(($data['view']??'')==='daily')foreach($banks as $k=>$bank)foreach($moves[$k]??[] as $m)if($m['date']>=$from)$daily[]=$m+['bank_name'=>$bank['name']];
  json_success('Bank ledger loaded.',['banks'=>array_values($banks),'bank'=>$key,'from'=>$from,'to'=>$to,'report'=>$report,'daily'=>$daily,'categories'=>$categories,'installed'=>$installed,'deposit_installed'=>$deposits,'actions'=>array_values(array_map('intval',$access['actions'])),'dsr_actions'=>array_values(array_map('intval',$dsr['actions']))]);
 }
 if(!$installed||!$deposits)bl_fail('Install migrations 10 and 11 first.',409);
 if($op==='category_add'||$op==='category_status'){
  if($op==='category_add'){
   $direction=$data['direction']??'';if(!in_array($direction,['incoming','outgoing'],true))bl_fail('Choose incoming or outgoing.');$name=bl_text($data['name']??'',150,true);
   foreach($categories as $c)if($c['direction']===$direction&&strcasecmp($c['name'],$name)===0)bl_fail('This transaction type already exists. Restore it if inactive.',409);
   $categories[]=['id'=>bin2hex(random_bytes(12)),'direction'=>$direction,'name'=>$name,'active'=>true];
  }else{$found=false;foreach($categories as &$c)if($c['id']===($data['id']??null)){$c['active']=($data['active']??null)===true;$found=true;break;}unset($c);if(!$found)bl_fail('Transaction type not found.',404);}
  bl_save_categories($db,$branch,$actor,$categories);$audit(ACTION_UPDATE,['operation'=>$op,'categories'=>$categories]);$db->commit();json_success('Transaction types updated.');
 }
 if($op==='reverse'){
  $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)bl_fail('Invalid transaction.');
  $r=bl_rows($db,"SELECT * FROM bank_transactions WHERE branch_id=? AND id=? AND status=1 AND transaction_type<>'cash_deposit' FOR UPDATE",[$branch,$id]);if(!$r)bl_fail('Posted transaction not found.',404);$old=$r[0];if(in_array($old['category_id']??'',['edc_settlement','wallet_settlement'],true))bl_fail('Reverse this receipt from its EDC or Wallet Ledger so both records are reversed together.',409);bl_open_day($db,$branch,$old['transaction_date']);
  day_lock_guard($db,$branch,(string)$old['transaction_date'],'Reversing this bank entry');
  foreach($banks as $b)if(in_array($old['bank_key'],$b['aliases'],true)||in_array($old['destination_bank_key'],$b['aliases'],true))bl_check_date($b,$old['transaction_date']);
  $q=$db->prepare('UPDATE bank_transactions SET status=2,reversed_by=?,reversed_at=NOW() WHERE branch_id=? AND id=? AND status=1');$q->execute([$actor,$branch,$id]);$audit(ACTION_REVERSE,['operation'=>'reverse_bank_transaction'],$old,(int)$id);$db->commit();json_success('Bank transaction reversed.');
 }
 $kind=$data['type']??'';if(!in_array($kind,['transfer','incoming','outgoing'],true))bl_fail('Choose transaction mode.');
 $bank=bl_bank($banks,$data['bank']??null);$date=bl_date($data['date']??null);$amount=bl_amount($data['amount']??null);$reference=bl_text($data['reference']??'',100);$notes=bl_text($data['notes']??'',255);
 $token=bl_text($data['request_token']??'',64,true);if(!preg_match('/^[a-f0-9]{32}$/D',$token))bl_fail('Invalid request token.');
 $dest=null;$cat=null;if($kind==='transfer'){$dest=bl_bank($banks,$data['destination']??null);if($dest['key']===$bank['key'])bl_fail('Choose a different destination bank.');}else{foreach($categories as $c)if($c['id']===($data['category']??null)&&$c['direction']===$kind&&$c['active']){$cat=$c;break;}if(!$cat)bl_fail('Choose an active transaction type.');}
 $existing=bl_rows($db,'SELECT * FROM bank_transactions WHERE branch_id=? AND request_token=?',[$branch,$token]);if($existing){$r=$existing[0];if($r['bank_key']!==$bank['key']||$r['transaction_type']!==$kind||$r['transaction_date']!==$date||$r['amount']!==$amount||$r['destination_bank_key']!==($dest['key']??null)||$r['category_id']!==($cat['id']??null)||($r['reference_no']??'')!==$reference||($r['notes']??'')!==$notes)bl_fail('Request token already used for another transaction.',409);$db->commit();json_success('Transaction already recorded.',['id'=>(int)$r['id']]);}
 bl_open_day($db,$branch,$date);bl_check_date($bank,$date);if($dest)bl_check_date($dest,$date);
 if($reference!==''){foreach(array_filter([$bank,$dest]) as $target){$aliases=$target['aliases'];$marks=implode(',',array_fill(0,count($aliases),'?'));if(bl_rows($db,"SELECT id FROM bank_transactions WHERE branch_id=? AND status=1 AND category_id IN ('edc_settlement','wallet_settlement') AND reference_no=? AND bank_key IN ($marks) LIMIT 1",array_merge([$branch,$reference],$aliases)))bl_fail('This bank reference is already linked to an EDC or Wallet receipt.',409);}}
 $q=$db->prepare('INSERT INTO bank_transactions (branch_id,transaction_date,bank_key,bank_name,destination_bank_key,destination_name,transaction_type,category_id,category_name,amount,reference_no,notes,request_token,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
 $q->execute([$branch,$date,$bank['key'],$bank['name'],$dest['key']??null,$dest['name']??null,$kind,$cat['id']??null,$cat['name']??null,$amount,$reference,$notes,$token,$actor]);$id=(int)$db->lastInsertId();$audit(ACTION_POST,['operation'=>'bank_transaction','type'=>$kind,'bank'=>$bank['key'],'destination'=>$dest['key']??null,'amount'=>$amount,'date'=>$date,'reference'=>$reference,'notes'=>$notes],[],$id);$db->commit();json_success('Bank transaction recorded.',['id'=>$id]);
}catch(PDOException $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Bank ledger SQL: '.$e->getMessage());json_error((string)$e->getCode()==='23000'?'Duplicate or invalid transaction.':'Unable to load or save bank ledger.',(string)$e->getCode()==='23000'?409:500);}
catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$code=$e->getCode();if($e instanceof RuntimeException&&is_int($code)&&$code>=400&&$code<500)json_error($e->getMessage(),$code);error_log('Bank ledger: '.$e->getMessage());json_error('Unable to complete bank ledger request.',500);}
