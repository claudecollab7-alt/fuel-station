<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
const FR_ROUTE='report-franchise.php';
const FR_KEY='franchise_purchase_margins_v1';
function fr_fail(string $m,int $c=422): never {throw new RuntimeException($m,$c);}
function fr_rows(PDO $db,string $sql,array $args=[]): array {$s=$db->prepare($sql);$s->execute($args);return $s->fetchAll(PDO::FETCH_ASSOC);}
function fr_date($v): string {
    if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))fr_fail('Invalid date.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    if(!$d||$d->format('Y-m-d')!==$v||$v<'2000-01-01')fr_fail('Invalid date.');
    return $v;
}
function fr_range(array $v): array {$a=fr_date($v['from']??null);$b=fr_date($v['to']??null);if($a>$b||(new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->days>365)fr_fail('Choose a valid period of up to 366 days.');return [$a,$b];}
function fr_num($v,int $scale,float $max): string {
    if(!is_scalar($v)||!preg_match('/^\d{1,10}(?:\.\d{1,'.$scale.'})?$/D',(string)$v)||(float)$v>$max)fr_fail('Invalid amount or rate.');
    return number_format((float)$v,$scale,'.','');
}
function fr_id($v): int {$n=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($n===false)fr_fail('Invalid record.');return $n;}
function fr_setting(PDO $db,int $b): array {
    $r=fr_rows($db,'SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key=?',[$b,FR_KEY]);
    $h=$r?json_decode($r[0]['setting_value'],true,512,JSON_THROW_ON_ERROR):[];
    if(!is_array($h))fr_fail('Invalid franchise settings.',409);
    return $h;
}
function fr_fuels(PDO $db,int $b,int $c,bool $active=false): array {
    $sql='SELECT DISTINCT f.id,f.name FROM fuel_types f JOIN fuel_tanks t ON t.fuel_type_id=f.id WHERE t.branch_id=? AND f.company_id=?'.($active?' AND f.status=1 AND t.status=1':'').' ORDER BY f.name,f.id';
    $rows=fr_rows($db,$sql,[$b,$c]);
    if(!$active)return $rows;
    $s=fr_rows($db,'SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key=?',[$b,'bunk_fuel_ids_v1']);
    if(!$s)return $rows;
    $ids=json_decode($s[0]['setting_value'],true,512,JSON_THROW_ON_ERROR);
    if(!is_array($ids))fr_fail('Invalid selected fuel configuration.',409);
    return array_values(array_filter($rows,fn($r)=>in_array((int)$r['id'],array_map('intval',$ids),true)));
}
function fr_revision(array $h,array $f): string {return hash('sha256',json_encode([$h,$f],JSON_THROW_ON_ERROR));}
function fr_audit(array $access,int $b,int $c,int $action,$old,$new,?int $id=null): void {
    audit_log((int)$access['user']['id'],$action,['branch_id'=>$b,'company_id'=>$c,'menu_id'=>(int)$access['menu']['id'],'record_id'=>$id,'old_data'=>$old,'new_data'=>$new]);
}
function fr_money($n): int {return (int)round((float)$n*100);}
function fr_add(?float $a,?float $b): ?float {return $a===null||$b===null?null:round($a+$b,2);}
try{
    $access=require_permission(FR_ROUTE,ACTION_VIEW);$u=$access['user'];$db=db();
    $b=(int)($u['branch_id']??0);$c=(int)($u['company_id']??0);
    if(!$b||!$c||(int)($u['role_type']??0)===2||!fr_rows($db,'SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1',[$b,$c]))fr_fail('Use an active branch login.',403);
    $method=request_method();
    if(!in_array($method,['GET','POST'],true))fr_fail('Method not allowed.',405);
    $v=$method==='GET'?$_GET:request_data();
    $op=$v['operation']??'setup';
    if($op==='export'){
        $a=(int)($v['action']??0);if(!in_array($a,[5,6,7,8,9],true))fr_fail('Invalid export.');
        require_permission(FR_ROUTE,$a);json_success('Export verified.');exit;
    }
    if($method==='GET'&&$op==='setup'){
        $h=fr_setting($db,$b);$fuels=fr_fuels($db,$b,$c,true);
        json_success('Loaded',['fuels'=>fr_fuels($db,$b,$c),'active_fuels'=>$fuels,'history'=>$h,'revision'=>fr_revision($h,$fuels),'actions'=>array_map('intval',$access['actions'])]);exit;
    }
    if($method==='GET'&&$op==='report'){
        [$from,$to]=fr_range($v);$fuel=empty($v['fuel'])?0:fr_id($v['fuel']);
        $h=fr_setting($db,$b);ksort($h);
        $sql='SELECT p.id,p.invoice_date date,p.invoice_no invoice,p.vehicle_no vehicle,f.id fuel_id,f.name fuel,SUM(pi.quantity) quantity,SUM(COALESCE(pi.line_amount,ROUND(pi.quantity*pi.rate*(1+pi.tax_rate/100),2))) amount FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.id AND pi.item_type=1 JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id JOIN fuel_types f ON f.id=t.fuel_type_id AND f.company_id=? WHERE p.branch_id=? AND p.status=2 AND p.invoice_date BETWEEN ? AND ? GROUP BY p.id,p.invoice_date,p.invoice_no,p.vehicle_no,f.id,f.name ORDER BY p.invoice_date,p.id,f.id LIMIT 50001';
        $raw=fr_rows($db,$sql,[$c,$b,$from,$to]);if(count($raw)>50000)fr_fail('Narrow the period.');
        $tot=[];foreach($raw as $r)$tot[$r['id']]=($tot[$r['id']]??0)+fr_money($r['amount']);
        $out=[];$missing=0;
        foreach($raw as $r){
            if($fuel&&(int)$r['fuel_id']!==$fuel)continue;
            $rate=null;foreach($h as $date=>$cfg){if($date>$r['date'])break;$rate=$cfg;}
            $m=$rate['rates'][$r['fuel_id']]??null;
            $r['total']=$tot[$r['id']]/100;$r['amount']=(float)$r['amount'];$r['quantity']=(float)$r['quantity'];
            $r['lfr']=$m?round($r['quantity']/1000*(float)$m['lfr'],2):null;
            $r['margin']=$m?round($r['quantity']/1000*(float)$m['margin'],2):null;
            $base=($rate['base']??'')==='lfr'?$r['lfr']:(($rate['base']??'')==='margin'?$r['margin']:fr_add($r['lfr'],$r['margin']));
            $r['tds']=$m&&isset($rate['tds'],$rate['base'])&&$base!==null?round($base*(float)$rate['tds']/100,2):null;
            if(!$m)$missing++;$r['sl']=count($out)+1;$out[]=$r;
        }
        // Distinguish a legitimate empty period from a filter or purchase data issue.
        // Use exactly the same branch, company and posted fuel criteria as Fuel Purchase.
        $emptyReason='';
        if(!$out){
            if($raw){
                $emptyReason='No posted purchases match the selected fuel in this date range.';
            }else{
                $stats=fr_rows($db,'SELECT COUNT(*) purchase_count, COALESCE(SUM(status=1),0) draft_count, COALESCE(SUM(status=2),0) posted_count FROM purchases WHERE branch_id=?',[$b])[0];
                $valid=fr_rows($db,'SELECT MIN(p.invoice_date) first_date, MAX(p.invoice_date) last_date FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.id AND pi.item_type=1 JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id JOIN fuel_types f ON f.id=t.fuel_type_id AND f.company_id=? WHERE p.branch_id=? AND p.status=2',[$c,$b])[0];
                if(!(int)$stats['purchase_count']){
                    $emptyReason='No fuel purchase invoices have been entered for this branch. Add and post a fuel purchase in Purchases > Fuel Purchases.';
                }elseif(!$valid['first_date']){
                    $emptyReason=(int)$stats['draft_count']>0&&!(int)$stats['posted_count']
                        ?'Purchase invoices exist only as drafts or cancelled records. Only posted fuel purchases appear here.'
                        :'No posted fuel purchase with valid fuel item and tank details exists for this branch. Check the Fuel Purchase report.';
                }else{
                    $emptyReason='No posted fuel purchases in the selected period. Available posted fuel invoice dates: '.$valid['first_date'].' to '.$valid['last_date'].'.';
                }
            }
        }
        json_success('Loaded',['rows'=>$out,'missing'=>$missing,'empty_reason'=>$emptyReason]);exit;
    }
    if($method==='GET'&&$op==='ledger'){
        [$from,$to]=fr_range($v);
        $opening=fr_rows($db,"SELECT COALESCE(SUM(CASE WHEN entry_type='paid' THEN amount ELSE -amount END),0) balance FROM franchise_tds_entries WHERE branch_id=? AND entry_date<? AND status=1",[$b,$from]);
        $balance=fr_money($opening[0]['balance']);$start=$balance;
        $list=fr_rows($db,'SELECT id,entry_date,entry_type,amount,transaction_id,notes FROM franchise_tds_entries WHERE branch_id=? AND entry_date BETWEEN ? AND ? AND status=1 ORDER BY entry_date,id LIMIT 50001',[$b,$from,$to]);if(count($list)>50000)fr_fail('Narrow the period.');
        $paid=$returned=0;
        foreach($list as &$r){$n=fr_money($r['amount']);$is=$r['entry_type']==='paid';$paid+=$is?$n:0;$returned+=$is?0:$n;$balance+=$is?$n:-$n;$r['incoming']=$is?0:$n/100;$r['outgoing']=$is?$n/100:0;$r['balance']=$balance/100;}unset($r);
        json_success('Loaded',['rows'=>$list,'opening'=>$start/100,'paid'=>$paid/100,'returned'=>$returned/100,'balance'=>$balance/100]);exit;
    }
    if($method!=='POST')fr_fail('Unknown report operation.',404);
    if(!in_array($op,['save_margin','add','edit','delete'],true))fr_fail('Unknown operation.',404);
    $action=match($op){'add'=>ACTION_CREATE,'delete'=>ACTION_DELETE,default=>ACTION_UPDATE};
    require_permission(FR_ROUTE,$action);
    $db->beginTransaction();
    if(!fr_rows($db,'SELECT id FROM branches WHERE id=? AND company_id=? AND status=1 FOR UPDATE',[$b,$c]))fr_fail('Branch unavailable.',403);
    if($op==='save_margin'){
        $h=fr_setting($db,$b);$f=fr_fuels($db,$b,$c,true);
        if(!hash_equals(fr_revision($h,$f),(string)($v['revision']??'')))fr_fail('Settings changed. Reopen the form.',409);
        $date=fr_date($v['effective']??null);$base=$v['base']??'';
        if(!in_array($base,['lfr','margin','both'],true))fr_fail('Select the TDS calculation base.');
        $rates=$v['rates']??null;if(!is_array($rates)||!count($f)||count($rates)!==count($f))fr_fail('Fuel list changed or empty.');
        $new=[];foreach($f as $r){$id=(int)$r['id'];if(!isset($rates[$id])||!is_array($rates[$id]))fr_fail('Missing fuel rate.');$new[$id]=['lfr'=>fr_num($rates[$id]['lfr']??null,4,999999),'margin'=>fr_num($rates[$id]['margin']??null,4,999999)];}
        $old=$h;$h[$date]=['rates'=>$new,'tds'=>fr_num($v['tds']??null,4,100),'base'=>$base];ksort($h);
        $db->prepare('INSERT INTO app_settings(branch_id,setting_key,setting_value,description,updated_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by),updated_at=NOW()')->execute([$b,FR_KEY,json_encode($h,JSON_THROW_ON_ERROR),'Effective-date franchise purchase margin rates per KL',(int)$u['id']]);
        fr_audit($access,$b,$c,$action,$old,$h);
    }else{
        $id=$op==='add'?null:fr_id($v['id']??null);$old=null;
        if($id){$old=fr_rows($db,'SELECT * FROM franchise_tds_entries WHERE id=? AND branch_id=? AND status=1 FOR UPDATE',[$id,$b])[0]??null;if(!$old)fr_fail('Entry not found.',404);}
        if($op==='delete'){
            $db->prepare('UPDATE franchise_tds_entries SET status=0,updated_by=? WHERE id=? AND branch_id=?')->execute([(int)$u['id'],$id,$b]);$new=['status'=>0];
        }else{
            $date=fr_date($v['date']??null);$type=$v['type']??'';
            if(!in_array($type,['paid','return'],true))fr_fail('Invalid transaction type.');
            $amount=fr_num($v['amount']??null,2,9999999999);if((float)$amount<=0)fr_fail('Amount must be positive.');
            $txn=trim((string)($v['transaction_id']??''));$notes=trim((string)($v['notes']??''));
            if(strlen($txn)>120||strlen($notes)>2000)fr_fail('Reference or notes too long.');
            $new=['entry_date'=>$date,'entry_type'=>$type,'amount'=>$amount,'transaction_id'=>$txn,'notes'=>$notes];
            if($op==='add'){
                $token=(string)($v['token']??'');if(!preg_match('/^[a-f0-9]{32}$/D',$token))fr_fail('Invalid submission token.');
                $prior=fr_rows($db,'SELECT id FROM franchise_tds_entries WHERE branch_id=? AND request_token=?',[$b,$token]);
                if($prior){$db->commit();json_success('Already saved.');exit;}
                $db->prepare('INSERT INTO franchise_tds_entries(branch_id,entry_date,entry_type,amount,transaction_id,notes,request_token,created_by) VALUES(?,?,?,?,?,?,?,?)')->execute([$b,$date,$type,$amount,$txn,$notes,$token,(int)$u['id']]);$id=(int)$db->lastInsertId();
            }else $db->prepare('UPDATE franchise_tds_entries SET entry_date=?,entry_type=?,amount=?,transaction_id=?,notes=?,updated_by=? WHERE id=? AND branch_id=?')->execute([$date,$type,$amount,$txn,$notes,(int)$u['id'],$id,$b]);
        }
        fr_audit($access,$b,$c,$action,$old,$new,$id);
    }
    $db->commit();json_success('Saved successfully.');
}catch(Throwable $e){
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());
    error_log('Franchise report: '.$e->getMessage());json_error('Unable to complete franchise request. Verify the SQL installer and error log.',500);
}
