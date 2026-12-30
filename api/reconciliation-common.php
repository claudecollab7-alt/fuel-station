<?php
if (!isset($kind,$menu)) { http_response_code(404); exit; }
require_once dirname(__DIR__).'/include/bootstrap.php';
require_once __DIR__.'/wallet-ledger-service.php';
try {
 if(request_method()!=='GET')bl_fail('Read only.',405);
 $access=require_permission($menu,ACTION_VIEW);$u=$access['user'];$db=db();$branch=(int)($u['branch_id']??0);
 if($branch<1||(int)($u['role_type']??0)===2)bl_fail('Use an active branch login.',403);
 $scope=bl_rows($db,'SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1',[$branch]);if(!$scope)bl_fail('Branch unavailable.',403);$company=(int)$scope[0]['company_id'];
 if(isset($_GET['export_action'])){$a=(int)$_GET['export_action'];if(!in_array($a,[5,6,7,8,9],true))bl_fail('Invalid export.');require_permission($menu,$a);json_success('Verified');exit;}
 $masters=$kind==='card'?el_machines($db,$branch):($kind==='wallet'?wl_wallets($db,$branch):[]);
 if(($_GET['view']??'setup')==='setup'){json_success('Options',['options'=>$kind==='cheque'?[['id'=>1,'name'=>'Pending'],['id'=>2,'name'=>'Cleared'],['id'=>3,'name'=>'Failed / Bounced'],['id'=>4,'name'=>'Reversed']]:array_values($masters),'actions'=>$access['actions']]);exit;}
 $from=bl_date($_GET['from']??null);$to=bl_date($_GET['to']??null);if($from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)bl_fail('Choose a valid range of up to 366 days.');
 $id=filter_var($_GET['provider']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($id===false)bl_fail('Invalid selection.');$rows=[];$warnings=[];$dr=0;$cr=0;$opening=0;$closing=0;
 if($kind==='cheque'){
 if($id>4)bl_fail('Invalid status.');
 $items=bl_rows($db,"SELECT COALESCE(g.name,'Customer') party,pa.reference_no reference,pa.reference_date due,pa.amount,CASE WHEN c.status=2 AND pa.clearing_status<>3 THEN 4 ELSE pa.clearing_status END state FROM payment_allocations pa JOIN collections c ON c.id=pa.collection_id JOIN payment_methods pm ON pm.id=pa.payment_method_id LEFT JOIN indent_groups g ON g.id=c.indent_group_id AND g.branch_id=c.branch_id WHERE c.branch_id=? AND pm.method_code='CHEQUE' AND DATE(COALESCE(pa.reference_date,c.received_at)) BETWEEN ? AND ?",[$branch,$from,$to]);
 foreach($items as $r){if($id&&$id!=(int)$r['state'])continue;$rows[]=['party'=>$r['party'],'bank'=>'—','reference'=>$r['reference'],'amount'=>$r['amount'],'due'=>$r['due'],'status'=>[1=>'Pending',2=>'Cleared',3=>'Failed / Bounced',4=>'Reversed'][$r['state']]??'Unknown','notes'=>'—'];$dr=bl_add($dr,bl_cents($r['amount']));}
 $warnings[]='Cheque reconciliation covers customer payment allocations with recorded clearing status. Duty-only cheque declarations and office receipts are not included because no verified clearing-status link exists.';
 }else{
 if($id&&!isset($masters[$id]))bl_fail('Invalid provider.',403);$selected=$id?[$id=>$masters[$id]]:$masters;
 $history=$kind==='card'?el_history($db,$branch,$company,$to,$masters):wl_history($db,$branch,$company,$to,$masters);
 $known=true;$events=[];foreach($selected as $m){$rep=$kind==='card'?el_report($m,$history,$from,$to,$from,$to):wl_report($m,$history,$from,$to,$from,$to);if($rep['opening']===null||$rep['closing']===null)$known=false;else{$opening=bl_add($opening,bl_cents($rep['opening']));$closing=bl_add($closing,bl_cents($rep['closing']));}foreach($rep['warnings'] as $w)$warnings[]=$w;foreach($rep['rows'] as $r){if($r['included_in_baseline'])continue;$events[]=$r;}}
 if(!$selected)$known=false;if(!$known)$warnings[]='Opening balance or ledger history is incomplete. Running balances are unavailable.';
 usort($events,static fn($a,$b)=>[$a['date'],$a['received']!==null,$a['id']]<=>[$b['date'],$b['received']!==null,$b['id']]);$running=$opening;$rows[]=['date'=>$from,'narration'=>'Opening Balance','dr'=>null,'cr'=>null,'balance'=>$known?bl_decimal($opening):null];foreach($events as $r){$d=bl_cents((string)($r['pending']??'0'));$c=bl_cents((string)($r['received']??'0'));$dr=bl_add($dr,$d);$cr=bl_add($cr,$c);$running=bl_add(bl_add($running,$d),-$c);$rows[]=['date'=>$r['date'],'narration'=>$r['name'].' - '.$r['narration'],'dr'=>$r['pending'],'cr'=>$r['received'],'balance'=>$known?bl_decimal($running):null];} $rows[]=['date'=>'Balance Amount','narration'=>'','dr'=>bl_decimal($dr),'cr'=>bl_decimal($cr),'balance'=>$known?bl_decimal($closing):null];
 }
 json_success('Loaded',['rows'=>$rows,'total'=>bl_decimal($kind==='cheque'?$dr:$dr-$cr),'warnings'=>array_values(array_unique($warnings))]);
}catch(Throwable $e){$c=$e->getCode();if($e instanceof RuntimeException&&is_int($c)&&$c>=400&&$c<500)json_error($e->getMessage(),$c);error_log($e->getMessage());json_error('Unable to load reconciliation.',500);}
