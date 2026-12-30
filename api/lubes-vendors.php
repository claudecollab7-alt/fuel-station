<?php
/** All Vendors / Suppliers – uses existing branch-scoped Lubes tables. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function lv_error(string $message, int $status = 422): never { throw new RuntimeException($message, $status); }
function lv_clean($value, string $label, int $limit = 190, bool $required = true): string {
    if (!is_scalar($value) && $value !== null) lv_error('Invalid ' . $label . '.');
    $s = trim(preg_replace('/\s+/u', ' ', (string)$value) ?? '');
    if (($required && $s === '') || mb_strlen($s) > $limit) lv_error('Enter a valid ' . $label . '.');
    return $s;
}
function lv_scope(array $user): array {
    if ((int)($user['role_type'] ?? 0) === 2) lv_error('Vendor management requires a business login.', 403);
    $branch = (int)($user['branch_id'] ?? 0);
    if ($branch < 1) lv_error('This login has no assigned branch.', 403);
    $s = db()->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1 LIMIT 1');
    $s->execute([$branch]); $company = (int)$s->fetchColumn();
    if ($company < 1) lv_error('Your assigned business branch is inactive.', 403);
    return [$branch, $company];
}
function lv_vendor(PDO $db, int $branch, int $id, bool $lock = false): array {
    if ($id < 1) lv_error('Invalid vendor ID.');
    $s = $db->prepare('SELECT id,branch_id,name,mobile,gstin,address,status,created_at,updated_at FROM lube_suppliers WHERE branch_id=? AND id=? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''));
    $s->execute([$branch,$id]); $row = $s->fetch(PDO::FETCH_ASSOC);
    if (!$row) lv_error('Vendor not found in your branch.', 404);
    return $row;
}
function lv_day($value): string {
    $s=trim((string)$value);$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);
    if (!$d || $d->format('Y-m-d') !== $s) lv_error('Enter a valid opening balance date.');
    return $s;
}
function lv_money($value): float {
    if (!is_scalar($value) || !is_numeric((string)$value)) lv_error('Enter a valid opening balance amount.');
    $n = (float)$value;
    if (!is_finite($n) || $n <= 0 || $n > 99999999 || abs($n-round($n,2)) > 0.000001) lv_error('Opening balance must be a positive amount with up to 2 decimals.');
    return round($n,2);
}
function lv_stats(PDO $db,int $branch): array {
    $q=$db->prepare('SELECT id,name,mobile,gstin,address,status,created_at,updated_at FROM lube_suppliers WHERE branch_id=? ORDER BY name,id');
    $q->execute([$branch]);$vendors=$q->fetchAll(PDO::FETCH_ASSOC);
    // One aggregate per table; avoid a separate ledger query for each vendor.
    $q=$db->prepare("SELECT supplier_id,supplier_name,COUNT(*) AS purchases,COALESCE(SUM(grand_total),0) AS purchase_total,
           COALESCE(SUM(CASE WHEN payment_mode='Credit' THEN grand_total ELSE 0 END),0) AS credit_total
           FROM lube_purchases WHERE branch_id=? GROUP BY supplier_id,supplier_name");
    $q->execute([$branch]);$purchases=$q->fetchAll(PDO::FETCH_ASSOC);
    $q=$db->prepare('SELECT supplier_id,COALESCE(SUM(CASE WHEN entry_type=1 THEN amount ELSE 0 END),0) AS due,
           COALESCE(SUM(CASE WHEN entry_type=2 THEN amount ELSE 0 END),0) AS excess,
           COALESCE(SUM(CASE WHEN entry_type=3 THEN amount ELSE 0 END),0) AS payments
           FROM lube_supplier_transactions WHERE branch_id=? GROUP BY supplier_id');
    $q->execute([$branch]);$transactions=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r) $transactions[(int)$r['supplier_id']]=$r;
    $byId=[];$byName=[];
    foreach($vendors as $i=>$v){$id=(int)$v['id'];$byId[$id]=$i;$byName[mb_strtolower((string)$v['name'])]=$i;
        $vendors[$i]['id']=$id;$vendors[$i]['status']=(int)$v['status'];
        $vendors[$i]['purchase_count']=0;$vendors[$i]['purchase_total']=0.0;$vendors[$i]['credit_purchases']=0.0;
    }
    foreach($purchases as $r){
        $i=null;$sid=(int)($r['supplier_id']??0);
        if($sid && isset($byId[$sid])) $i=$byId[$sid];
        elseif(!$sid) $i=$byName[mb_strtolower((string)$r['supplier_name'])]??null;
        if($i===null)continue;
        $vendors[$i]['purchase_count']+=(int)$r['purchases'];
        $vendors[$i]['purchase_total']+= (float)$r['purchase_total'];
        $vendors[$i]['credit_purchases']+=(float)$r['credit_total'];
    }
    $outstanding=0;$total=0;$active=0;
    foreach($vendors as &$v){$tx=$transactions[$v['id']]??[];
        $v['opening_due']=(float)($tx['due']??0);
        $v['opening_excess']=(float)($tx['excess']??0);
        $v['payments']=(float)($tx['payments']??0);
        $v['balance']=round($v['credit_purchases']+$v['opening_due']-$v['opening_excess']-$v['payments'],2);
        $outstanding+=max(0,$v['balance']);$total++;$active+=(int)$v['status'];
        $v['purchase_total']=round($v['purchase_total'],2);$v['credit_purchases']=round($v['credit_purchases'],2);
    }unset($v);
    return ['vendors'=>$vendors,'summary'=>['total'=>$total,'active'=>$active,'inactive'=>$total-$active,'outstanding'=>round($outstanding,2)]];
}

try {
    $method=request_method();$data=$method==='POST'?request_data():[];
    $op=$method==='GET'?(string)($_GET['view']??'list'):(string)($data['operation']??'');
    $action=$method==='GET'?ACTION_VIEW:match($op){'bulk_add'=>ACTION_CREATE,'save'=>ACTION_UPDATE,'status'=>ACTION_UPDATE,'opening'=>ACTION_CREATE,'delete'=>ACTION_DELETE,default=>ACTION_VIEW};
    $access=require_permission('lubes-vendors.php',$action);
    [$branch,$company]=lv_scope($access['user']);$actor=(int)$access['user']['id'];$db=db();
    if($method==='GET'){
        if($op==='list'){$result=lv_stats($db,$branch);$result['allowed_actions']=$access['actions'];json_success('Vendors loaded.',$result);}
        if($op==='detail'){
            $id=(int)($_GET['id']??0);$supplier=lv_vendor($db,$branch,$id);
            $s=$db->prepare('SELECT id,invoice_no,purchase_date,payment_mode,grand_total,notes,purchase_kind,supplier_name FROM lube_purchases WHERE branch_id=? AND (supplier_id=? OR (supplier_id IS NULL AND supplier_name=?)) ORDER BY purchase_date DESC,id DESC LIMIT 500');
            $s->execute([$branch,$id,$supplier['name']]);$purchases=$s->fetchAll(PDO::FETCH_ASSOC);
            $s=$db->prepare('SELECT id,entry_date,entry_type,amount,payment_mode,reference_no,narration FROM lube_supplier_transactions WHERE branch_id=? AND supplier_id=? ORDER BY entry_date DESC,id DESC LIMIT 500');
            $s->execute([$branch,$id]);$entries=$s->fetchAll(PDO::FETCH_ASSOC);
            $all=lv_stats($db,$branch);foreach($all['vendors'] as $row){if((int)$row['id']===$id){$supplier=array_merge($supplier,$row);break;}}
            json_success('Vendor details loaded.',['vendor'=>$supplier,'purchases'=>$purchases,'ledger_entries'=>$entries,'allowed_actions'=>$access['actions']]);
        }
        lv_error('Unknown vendor request.',404);
    }
    if($method!=='POST')lv_error('Unsupported method.',405);
    if($op==='bulk_add'){
        $raw=$data['names']??null;if(!is_array($raw)||count($raw)<1||count($raw)>50)lv_error('Provide 1 to 50 vendor names.');
        $names=[];$seen=[];
        foreach($raw as $n){$name=lv_clean($n,'vendor name');$key=mb_strtolower($name);if(isset($seen[$key]))lv_error('Duplicate vendor in the list: '.$name);$seen[$key]=true;$names[]=$name;}
        $db->beginTransaction();try{$s=$db->prepare('INSERT INTO lube_suppliers(branch_id,name,created_by) VALUES(?,?,?)');
            foreach($names as $name)$s->execute([$branch,$name,$actor]);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')lv_error('One or more vendor names already exist in this branch.',409);throw $e;}
        json_success(count($names).' vendor(s) added.',['count'=>count($names)]);
    }
    if($op==='save'){
        $id=(int)($data['supplier_id']??0);$old=lv_vendor($db,$branch,$id);
        $name=lv_clean($data['name']??'','vendor name');$mobile=lv_clean($data['mobile']??'','mobile number',25,false);
        $gstin=lv_clean($data['gstin']??'','GSTIN',20,false);$address=lv_clean($data['address']??'','address',255,false);
        $db->beginTransaction();try{lv_vendor($db,$branch,$id,true);
            $db->prepare('UPDATE lube_suppliers SET name=?,mobile=?,gstin=?,address=? WHERE branch_id=? AND id=?')
                ->execute([$name,$mobile?:null,$gstin?:null,$address?:null,$branch,$id]);
            // Explicitly linked invoices retain their historical supplier_id; rename names for display consistency.
            $db->prepare('UPDATE lube_purchases SET supplier_name=? WHERE branch_id=? AND supplier_id=?')->execute([$name,$branch,$id]);
            $db->prepare('UPDATE lube_purchases SET supplier_id=?,supplier_name=? WHERE branch_id=? AND supplier_id IS NULL AND supplier_name=?')->execute([$id,$name,$branch,$old['name']]);
            $db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')lv_error('Vendor name is already used or purchase reference conflicts.',409);throw $e;}
        json_success('Vendor updated.');
    }
    if($op==='status'){
        $id=(int)($data['supplier_id']??0);$status=(int)($data['status']??-1);
        if(!in_array($status,[0,1],true))lv_error('Invalid vendor status.');
        lv_vendor($db,$branch,$id);
        $db->prepare('UPDATE lube_suppliers SET status=? WHERE branch_id=? AND id=?')->execute([$status,$branch,$id]);
        json_success($status?'Vendor reactivated.':'Vendor deactivated.');
    }
    if($op==='opening'){
        $id=(int)($data['supplier_id']??0);$date=lv_day($data['entry_date']??'');day_lock_guard($db,$branch,$date,'Saving this vendor opening balance');$amount=lv_money($data['amount']??null);
        $kind=(int)($data['entry_type']??0);if(!in_array($kind,[1,2],true))lv_error('Choose Due (+) or Excess (−).');
        $narration=lv_clean($data['narration']??'','notes',255,false);
        $db->beginTransaction();try{
            $vendor=lv_vendor($db,$branch,$id,true);if(!(int)$vendor['status'])lv_error('Vendor is inactive.');
            $q=$db->prepare('SELECT id FROM lube_supplier_transactions WHERE branch_id=? AND supplier_id=? AND entry_date=? AND entry_type IN(1,2) ORDER BY id FOR UPDATE');
            $q->execute([$branch,$id,$date]);$existing=$q->fetchAll(PDO::FETCH_COLUMN);
            if(count($existing)>1)lv_error('Multiple opening entries exist on this date; reconcile them before updating.');
            if($existing){$db->prepare('UPDATE lube_supplier_transactions SET entry_type=?,amount=?,narration=? WHERE id=? AND branch_id=?')->execute([$kind,$amount,$narration?:null,(int)$existing[0],$branch]);}
            else {$db->prepare('INSERT INTO lube_supplier_transactions(branch_id,supplier_id,entry_date,entry_type,amount,narration,created_by) VALUES(?,?,?,?,?,?,?)')->execute([$branch,$id,$date,$kind,$amount,$narration?:null,$actor]);}
            $db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        json_success('Opening balance recorded.');
    }
    if($op==='delete'){
        $id=(int)($data['supplier_id']??0);
        $db->beginTransaction();try{
            $vendor=lv_vendor($db,$branch,$id,true);
            $q=$db->prepare('SELECT COUNT(*) FROM lube_purchases WHERE branch_id=? AND (supplier_id=? OR (supplier_id IS NULL AND supplier_name=?))');
            $q->execute([$branch,$id,$vendor['name']]);$purchaseCount=(int)$q->fetchColumn();
            $q=$db->prepare('SELECT COUNT(*) FROM lube_supplier_transactions WHERE branch_id=? AND supplier_id=?');
            $q->execute([$branch,$id]);$ledgerCount=(int)$q->fetchColumn();
            if($purchaseCount||$ledgerCount){
                $db->prepare('UPDATE lube_suppliers SET status=0 WHERE branch_id=? AND id=?')->execute([$branch,$id]);$kind='deactivated';
            }else{$db->prepare('DELETE FROM lube_suppliers WHERE branch_id=? AND id=?')->execute([$branch,$id]);$kind='deleted';}
            $db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')lv_error('This vendor has linked records; deactivate it instead.',409);throw $e;}
        json_success($kind==='deleted'?'Unused vendor deleted.':'Vendor deactivated; linked purchases and ledger history are preserved.',['result'=>$kind]);
    }
    lv_error('Unknown vendor operation.',405);
} catch(Throwable $e){
    if(isset($db)&&$db instanceof PDO&&$db->inTransaction())$db->rollBack();
    if($e instanceof RuntimeException&&(int)$e->getCode()>=400&&(int)$e->getCode()<500)json_error($e->getMessage(),(int)$e->getCode());
    if($e instanceof PDOException&&$e->getCode()==='23000')json_error('Duplicate or linked records prevent this operation.',409);
    error_log('Lubes vendors API: '.$e->getMessage());json_error('Unable to complete Vendor request. Check the PHP error log.',500);
}
