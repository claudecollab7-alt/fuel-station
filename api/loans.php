<?php
/** Fuel Station ERP · Loan Parties and Loan Ledger · branch-scoped */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function ln_error(string $message,int $code=422): never {throw new RuntimeException($message,$code);}
function ln_clean($value,string $label,int $max=190,bool $required=true): string {
    if(!is_string($value) && !is_numeric($value) && $value!==null) ln_error('Invalid '.$label.'.');
    $s=trim(preg_replace('/\s+/u',' ',(string)$value)??'');
    if(($required && $s==='')||mb_strlen($s)>$max)ln_error('Enter a valid '.$label.'.');
    return $s;
}
function ln_date($value): string {
    $v=trim((string)$value);
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    if(!$d||$d->format('Y-m-d')!==$v)ln_error('Enter a valid date (YYYY-MM-DD).');
    return $v;
}
function ln_amount($value): string {
    if(!is_scalar($value))ln_error('Enter a valid amount.');
    $raw=trim((string)$value);
    if(!preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/D',$raw))ln_error('Amount must be positive, with at most two decimal places.');
    $n=(float)$raw;
    if($n<=0||$n>999999999999.99)ln_error('Amount must be greater than zero.');
    return number_format($n,2,'.','');
}
function ln_branch(array $user): array {
    if((int)($user['role_type']??0)===2)ln_error('Loans require a business-branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1)ln_error('Your login has no branch assigned.',403);
    $s=db()->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1');
    $s->execute([$branch]);$company=(int)$s->fetchColumn();
    if($company<1)ln_error('Your business branch is inactive.',403);
    return [$branch,$company];
}
function ln_party(PDO $db,int $branch,int $id,bool $lock=false): array {
    if($id<1)ln_error('Invalid loan party.');
    $s=$db->prepare('SELECT * FROM loan_parties WHERE branch_id=? AND id=? LIMIT 1'.($lock?' FOR UPDATE':''));
    $s->execute([$branch,$id]);$row=$s->fetch(PDO::FETCH_ASSOC);
    if(!$row)ln_error('Loan party not found in this branch.',404);
    return $row;
}
function ln_day(PDO $db,int $branch,bool $lock=false,?string $date=null): array {
    $s=$db->prepare('SELECT id,business_date FROM operational_days WHERE branch_id=? AND status=1'.($date!==null?' AND business_date=?':'').' ORDER BY business_date DESC,id DESC LIMIT 1'.($lock?' FOR UPDATE':''));
    $s->execute($date!==null?[$branch,$date]:[$branch]);$d=$s->fetch(PDO::FETCH_ASSOC);
    if(!$d)ln_error('Open a business day before recording a loan.',409);
    return $d;
}
function ln_methods(PDO $db,int $company): array {
    $q=$db->prepare('SELECT id,method_code,method_name,requires_reference FROM payment_methods WHERE status=1 AND (company_id IS NULL OR company_id=?) ORDER BY method_name,id');
    $q->execute([$company]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function ln_permission(string $route,int $action): array { return require_permission($route,$action); }
function ln_audit(PDO $db,int $branch,int $company,int $actor,int $action,int $id,$before,$after): void {
    $q=$db->prepare("SELECT id FROM menus WHERE menu_path='loan-parties.php' LIMIT 1");$q->execute();$menu=(int)$q->fetchColumn();
    $db->prepare('INSERT INTO audit_logs(company_id,branch_id,user_id,menu_id,action_id,record_id,old_data,new_data,created_at) VALUES(?,?,?,?,?,?,?,?,NOW())')
       ->execute([$company,$branch,$actor,$menu?:null,$action,$id,$before===null?null:json_encode($before,JSON_UNESCAPED_UNICODE),$after===null?null:json_encode($after,JSON_UNESCAPED_UNICODE)]);
}
function ln_upload_image(int $branch,int $partyId): ?string {
    if(empty($_FILES['image'])||!is_array($_FILES['image'])||($_FILES['image']['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return null;
    $f=$_FILES['image'];if(($f['error']??-1)!==UPLOAD_ERR_OK)ln_error('Image upload failed.');
    if(!is_uploaded_file($f['tmp_name']) || (int)$f['size']>2*1024*1024 || (int)$f['size']<1)ln_error('Upload a JPG, PNG or WebP image below 2 MB.');
    $type=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!isset($extensions[$type]) || !@getimagesize($f['tmp_name']))ln_error('Only valid JPG, PNG or WebP images are allowed.');
    $dir=dirname(__DIR__).'/uploads/loan-parties';
    if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))ln_error('Cannot create loan-party upload folder.',500);
    if(!is_file($dir.'/.htaccess')) @file_put_contents($dir.'/.htaccess',"Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl)$\">\nRequire all denied\n</FilesMatch>\n");
    $filename='b'.$branch.'_p'.$partyId.'_'.bin2hex(random_bytes(12)).'.'.$extensions[$type];
    if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$filename))ln_error('Unable to store the image.',500);
    return 'uploads/loan-parties/'.$filename;
}
function ln_party_list(PDO $db,int $branch): array {
    $q=$db->prepare("SELECT p.id,p.party_name,p.mobile,p.notes,p.image_path,p.status,p.created_at,
      COALESCE(b.balance,0) AS balance,COALESCE(b.loan_count,0) AS loan_count,
      o.entry_date AS opening_entry_date, o.amount AS opening_amount, o.direction AS opening_direction
      FROM loan_parties p LEFT JOIN (
       SELECT party_id,SUM(CASE WHEN direction='TAKEN' THEN (amount+IF(entry_type='LOAN',COALESCE(interest_amount,0),0)) ELSE -(amount+IF(entry_type='LOAN',COALESCE(interest_amount,0),0)) END) AS balance,
       SUM(CASE WHEN entry_type='LOAN' THEN 1 ELSE 0 END) AS loan_count
       FROM loan_entries WHERE branch_id=? AND status=1 GROUP BY party_id
      ) b ON b.party_id=p.id LEFT JOIN loan_entries o ON o.branch_id=p.branch_id AND o.party_id=p.id AND o.opening_marker=1 AND o.entry_type='OPENING' AND o.status=1 WHERE p.branch_id=? ORDER BY p.party_name,p.id LIMIT 5000");
    $q->execute([$branch,$branch]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function ln_loan_list(PDO $db,int $branch,int $party): array {
    $q=$db->prepare("SELECT e.id,e.entry_date,e.amount,e.direction,e.due_date,e.notes,e.reference_no,
       e.status,pm.method_name AS mode,p.party_name
       FROM loan_entries e JOIN loan_parties p ON p.id=e.party_id AND p.branch_id=e.branch_id
       LEFT JOIN payment_methods pm ON pm.id=e.payment_method_id
       WHERE e.branch_id=? AND e.party_id=? AND e.entry_type='LOAN'
       ORDER BY e.entry_date DESC,e.id DESC LIMIT 2000");
    $q->execute([$branch,$party]);return $q->fetchAll(PDO::FETCH_ASSOC);
}
/** Loan Ledger for one validated party, or the whole logged-in branch (party=0). */
function ln_ledger(PDO $db,int $branch,int $party,string $start,string $end): array {
    $chosen = $party > 0 ? ln_party($db,$branch,$party) : ['party_name'=>'All Parties'];
    $scopeSql = $party > 0 ? ' AND e.party_id=?' : '';
    $openingSql = "SELECT COALESCE(SUM(CASE WHEN e.direction='TAKEN'
       THEN e.amount + IF(e.entry_type='LOAN',COALESCE(e.interest_amount,0),0)
       ELSE -(e.amount + IF(e.entry_type='LOAN',COALESCE(e.interest_amount,0),0)) END),0)
       FROM loan_entries e WHERE e.branch_id=? AND e.status=1 AND e.entry_date<?".$scopeSql;
    $params=[$branch,$start];if($party>0)$params[]=$party;
    $q=$db->prepare($openingSql);$q->execute($params);
    $openingCents=(int)round((float)$q->fetchColumn()*100);

    $sql="SELECT e.id,e.entry_date,e.entry_type,e.direction,e.amount,e.interest_amount,
       e.notes,e.reference_no,e.loan_id,COALESCE(pm.method_name,'') AS payment_method,
       p.party_name, original.entry_date AS original_date,
       COALESCE(original.reference_no,'') AS original_reference
       FROM loan_entries e
       JOIN loan_parties p ON p.id=e.party_id AND p.branch_id=e.branch_id
       LEFT JOIN payment_methods pm ON pm.id=e.payment_method_id
       LEFT JOIN loan_entries original ON original.id=e.loan_id AND original.branch_id=e.branch_id
          AND original.party_id=e.party_id AND original.entry_type='LOAN'
       WHERE e.branch_id=? AND e.status=1 AND e.entry_date BETWEEN ? AND ?".$scopeSql.
       " ORDER BY e.entry_date ASC,e.id ASC LIMIT 5001";
    $params=[$branch,$start,$end];if($party>0)$params[]=$party;
    $q=$db->prepare($sql);$q->execute($params);$items=$q->fetchAll(PDO::FETCH_ASSOC);
    if(count($items)>5000)ln_error('More than 5,000 ledger entries. Select a shorter date range or an individual party.',409);
    $fmt=static fn(int $cents):string=>number_format($cents/100,2,'.','');
    $rows=[['id'=>0,'entry_date'=>$start,'narration'=>'Opening Balance','taken'=>null,'given'=>null,'balance'=>$fmt($openingCents)]];
    $balance=$openingCents;$taken=0;$given=0;
    foreach($items as $entry){
        $principal=erp_calc_cents((float)$entry['amount']);
        $interest=$entry['entry_type']==='LOAN'?(int)round((float)($entry['interest_amount']??0)*100):0;
        $cents=erp_calc_loan_total_cents($principal,$interest);
        $isTaken=$entry['direction']==='TAKEN';
        $balance=erp_calc_balance_cents($balance,$isTaken?$cents:0,$isTaken?0:$cents);
        if($isTaken)$taken+=$cents;else $given+=$cents;
        $label=$entry['party_name'].' · ';
        if($entry['entry_type']==='LOAN'){
            $loanNo='LN-'.str_replace('-','',$entry['entry_date']).'-'.str_pad((string)$entry['id'],5,'0',STR_PAD_LEFT);
            $label.='Loan '.ucfirst(strtolower($entry['direction'])).' ('.$loanNo.')';
            if($interest>0)$label.=' · Interest ₹'.$fmt($interest);
        } elseif($entry['entry_type']==='PAYMENT'){
            $loanNo=($entry['loan_id'] && $entry['original_date'])
              ? 'LN-'.str_replace('-','',$entry['original_date']).'-'.str_pad((string)$entry['loan_id'],5,'0',STR_PAD_LEFT) : 'Loan';
            $label.='Loan Payment ('.$loanNo.')';
        } else {
            $label.='Opening Balance';
        }
        if($entry['payment_method']!=='')$label.=' · '.$entry['payment_method'];
        if($entry['reference_no']!==null && $entry['reference_no']!=='')$label.=' · Ref: '.$entry['reference_no'];
        if($entry['notes']!==null && $entry['notes']!=='')$label.=' · '.$entry['notes'];
        $rows[]=['id'=>(int)$entry['id'],'entry_date'=>$entry['entry_date'],'narration'=>$label,
          'taken'=>$isTaken?$fmt($cents):null,'given'=>$isTaken?null:$fmt($cents),'balance'=>$fmt($balance)];
    }
    $rows[]=['id'=>-1,'entry_date'=>$end,'narration'=>'Closing Balance','taken'=>null,'given'=>null,'balance'=>$fmt($balance)];
    return ['party'=>$chosen,'rows'=>$rows,'opening'=>$fmt($openingCents),
      'taken'=>$fmt($taken),'given'=>$fmt($given),'closing'=>$fmt($balance)];
}

try {
    $method=request_method();$data=$method==='POST'?request_data():[];
    $op=$method==='GET'?(string)($_GET['view']??'parties'):(string)($data['operation']??'');
    $action=match($op){'bulk_add','add_loan'=>ACTION_CREATE,'edit_party','set_status','set_opening'=>ACTION_UPDATE,'delete_party','reverse_loan'=>ACTION_DELETE,default=>ACTION_VIEW};
    $route=in_array($op,['ledger','ledger_options'],true)?'loan-ledger.php':'loan-parties.php';
    $access=ln_permission($route,$action);
    [$branch,$company]=ln_branch($access['user']);$actor=(int)$access['user']['id'];$db=db();
    if($method==='GET'){
      if($op==='parties'){
        $rows=ln_party_list($db,$branch);foreach($rows as &$item){$item['party_ref']=encryptReference('loan-party',(int)$item['id']);}unset($item);$active=0;$positive=0.;$negative=0.;foreach($rows as $p){$active+=(int)$p['status'];$n=(float)$p['balance'];$positive+=max(0,$n);$negative+=max(0,-$n);}
        $q=$db->prepare('SELECT business_date FROM operational_days WHERE branch_id=? AND status=1 ORDER BY business_date DESC LIMIT 1');$q->execute([$branch]);$day=$q->fetchColumn();
        json_success('Loan parties loaded.',['parties'=>$rows,'summary'=>['total'=>count($rows),'active'=>$active,'inactive'=>count($rows)-$active,'taken_balance'=>number_format($positive,2,'.',''),'given_balance'=>number_format($negative,2,'.','')], 'payment_methods'=>ln_methods($db,$company),'business_date'=>$day?:null,'allowed_actions'=>$access['actions']]);
      }
      // The ledger's party picker is a ledger VIEW operation, not Loan Parties VIEW.
      // Return only the branch-scoped fields needed by the report picker.
      if($op==='ledger_options'){
        $q=$db->prepare('SELECT id,party_name,status FROM loan_parties WHERE branch_id=? ORDER BY party_name,id LIMIT 5000');
        $q->execute([$branch]);$options=$q->fetchAll(PDO::FETCH_ASSOC);
        foreach($options as &$item){$item['party_ref']=encryptReference('loan-party',(int)$item['id']);}
        unset($item);
        $q=$db->prepare('SELECT business_date FROM operational_days WHERE branch_id=? AND status=1 ORDER BY business_date DESC,id DESC LIMIT 1');
        $q->execute([$branch]);$day=$q->fetchColumn();
        json_success('Loan ledger options loaded.',['parties'=>$options,'business_date'=>$day?:null,'allowed_actions'=>$access['actions']]);
      }
      if($op==='loan_list'){$party=(int)($_GET['party_id']??0);ln_party($db,$branch,$party);json_success('Loan list loaded.',['rows'=>ln_loan_list($db,$branch,$party),'allowed_actions'=>$access['actions']]);}
      if($op==='ledger'){
        // A single party always uses an encrypted reference. "All" is an explicit
        // branch-level report; no numeric party ID is accepted in the URL.
        $scope=$_GET['scope']??'';
        if(!is_string($scope))ln_error('Invalid ledger scope.');
        $party=0;
        if($scope==='all'){
            if(isset($_GET['ref']))ln_error('Choose either All Parties or an individual party.');
        } elseif($scope==='') {
            $ref=$_GET['ref']??null;
            if(!is_string($ref)||$ref===''||strlen($ref)>512)ln_error('Select a loan party or All Parties.');
            try{$party=decryptReference($ref,'loan-party');}catch(Throwable $exception){ln_error('Invalid loan-party reference.');}
            ln_party($db,$branch,$party); // enforce tenant isolation before report query
        } else ln_error('Invalid ledger scope.');
        $start=ln_date($_GET['from']??'');$end=ln_date($_GET['to']??'');
        if($start>$end)ln_error('Start date must not be after end date.');
        $result=ln_ledger($db,$branch,$party,$start,$end);$result['allowed_actions']=$access['actions'];json_success('Loan ledger loaded.',$result);
      }
      ln_error('Unknown loan request.',404);
    }
    if($method!=='POST')ln_error('Unsupported request method.',405);
    if($op==='bulk_add'){
       $names=$data['names']??null;if(!is_array($names)||count($names)<1||count($names)>50)ln_error('Enter 1 to 50 loan-party names.');
       $names=array_values(array_filter(array_map(fn($x)=>ln_clean($x,'party name'),$names),fn($s)=>$s!==''));
       if(!$names)ln_error('Enter at least one party name.');
       if(count(array_unique(array_map('mb_strtolower',$names)))!==count($names))ln_error('The list contains duplicate names.');
       $db->beginTransaction();try{$q=$db->prepare('INSERT INTO loan_parties(branch_id,party_name,created_by) VALUES(?,?,?)');foreach($names as $name)$q->execute([$branch,$name,$actor]);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException && $e->getCode()==='23000')ln_error('One or more party names are already registered in your branch.',409);throw $e;}
       json_success(count($names).' loan parties added.');
    }
    if($op==='edit_party'){
       $id=(int)($data['party_id']??0);$name=ln_clean($data['party_name']??'','party name');
       $mobile=ln_clean($data['mobile']??'','mobile number',20,false);if($mobile!==''&&!preg_match('/^[0-9+()\- ]{7,20}$/D',$mobile))ln_error('Enter a valid mobile number.');
       $notes=ln_clean($data['notes']??'','notes',500,false);
       $db->beginTransaction();try{$old=ln_party($db,$branch,$id,true);$newImage=ln_upload_image($branch,$id);
       $q=$db->prepare('UPDATE loan_parties SET party_name=?,mobile=?,notes=?,image_path=?,updated_by=? WHERE branch_id=? AND id=?');
       $q->execute([$name,$mobile?:null,$notes?:null,$newImage??$old['image_path'],$actor,$branch,$id]);
       ln_audit($db,$branch,$company,$actor,ACTION_UPDATE,$id,$old,['party_name'=>$name,'mobile'=>$mobile,'notes'=>$notes]);$db->commit();
       }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')ln_error('Another party already has this name.',409);throw $e;}
       json_success('Loan party updated.');
    }
    if($op==='set_status' || $op==='delete_party'){
       $id=(int)($data['party_id']??0);
       $status=$op==='delete_party'?0:(int)($data['status']??-1);if(!in_array($status,[0,1],true))ln_error('Invalid party status.');
       $db->beginTransaction();try{$old=ln_party($db,$branch,$id,true);
       $q=$db->prepare('UPDATE loan_parties SET status=?,updated_by=? WHERE branch_id=? AND id=?');$q->execute([$status,$actor,$branch,$id]);
       ln_audit($db,$branch,$company,$actor,$op==='delete_party'?ACTION_DELETE:ACTION_UPDATE,$id,['status'=>$old['status']],['status'=>$status]);$db->commit();
       }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
       json_success($status?'Party reactivated.':'Party moved to Inactive List. Loan history is preserved.');
    }
    if($op==='add_loan'){
       $id=(int)($data['party_id']??0);$direction=strtoupper((string)($data['direction']??''));if(!in_array($direction,['TAKEN','GIVEN'],true))ln_error('Choose Taken or Given.');
       $amount=ln_amount($data['amount']??null);$token=trim((string)($data['request_token']??''));if(!preg_match('/^[0-9a-fA-F-]{36}$/D',$token))ln_error('Invalid loan request token. Reload and try again.');$methodId=(int)($data['payment_method_id']??0);$due=trim((string)($data['due_date']??''));if($due!=='')$due=ln_date($due);
       $notes=ln_clean($data['notes']??'','notes',500,false);$reference=ln_clean($data['reference_no']??'','reference',100,false);
       $methods=ln_methods($db,$company);$method=null;foreach($methods as $m)if((int)$m['id']===$methodId)$method=$m;
       if(!$method)ln_error('Select a valid payment method.');if((int)$method['requires_reference'] && $reference==='')ln_error('Reference number is required for this payment method.');
       $db->beginTransaction();try{
          $party=ln_party($db,$branch,$id,true);if(!(int)$party['status'])ln_error('Reactivate this loan party before adding a loan.',409);
          $entryDate=isset($data['entry_date'])?ln_date($data['entry_date']):null;
          if($entryDate!==null&&$entryDate>(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d'))ln_error('Loan date cannot be in the future.');
          $day=ln_day($db,$branch,true,$entryDate);if($due!==''&&$due<$day['business_date'])ln_error('Due date cannot be before the loan date.');
          $q=$db->prepare("INSERT INTO loan_entries(branch_id,party_id,entry_date,entry_type,direction,amount,payment_method_id,reference_no,request_token,due_date,notes,created_by,status) VALUES(?,?,?,'LOAN',?,?,?,?,?,?,?,?,1)");
          $q->execute([$branch,$id,$day['business_date'],$direction,$amount,$methodId,$reference?:null,$token,$due?:null,$notes?:null,$actor]);$entryId=(int)$db->lastInsertId();
          ln_audit($db,$branch,$company,$actor,ACTION_CREATE,$entryId,null,['party_id'=>$id,'direction'=>$direction,'amount'=>$amount,'payment_method_id'=>$methodId]);$db->commit();
       }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')ln_error('This loan submission was already recorded. Check the Loan List.',409);throw $e;}
       json_success('Loan recorded.',['entry_id'=>$entryId]);
    }
    if($op==='set_opening'){
       $date=ln_date($data['entry_date']??'');$items=$data['entries']??null;
       if(!is_array($items)||!count($items)||count($items)>300)ln_error('Select at least one party and opening balance.');
       $prepared=[];$seen=[];
       foreach($items as $item){if(!is_array($item))ln_error('Invalid opening entry.');$id=(int)($item['party_id']??0);
         if($id<1||isset($seen[$id]))ln_error('Duplicate or invalid party in opening entries.');$seen[$id]=true;
         $amount=ln_amount($item['amount']??null);$direction=strtoupper((string)($item['direction']??''));
         if(!in_array($direction,['TAKEN','GIVEN'],true))ln_error('Choose Due (+) or Excess (-).');
         $prepared[]=[$id,$amount,$direction];
       }
       $db->beginTransaction();try{
         $day=ln_day($db,$branch,true);if($date>$day['business_date'])ln_error('Opening balance cannot be dated after the open business day.');
         foreach($prepared as [$id,$amount,$direction]){
           $party=ln_party($db,$branch,$id,true);if(!(int)$party['status'])ln_error('Cannot set the opening balance for an inactive party.',409);
           $q=$db->prepare("SELECT id,amount,direction,entry_date FROM loan_entries WHERE branch_id=? AND party_id=? AND entry_type='OPENING' FOR UPDATE");$q->execute([$branch,$id]);$old=$q->fetch(PDO::FETCH_ASSOC);
           day_lock_guard($db,$branch,$date,'Saving this opening balance');if($old)day_lock_guard($db,$branch,(string)$old['entry_date'],'Changing this opening balance');
           $q=$db->prepare("SELECT COUNT(*) FROM loan_entries WHERE branch_id=? AND party_id=? AND status=1 AND entry_type<>'OPENING' AND entry_date<=?");$q->execute([$branch,$id,$date]);
           if((int)$q->fetchColumn())ln_error('Opening date must be before all existing loan transactions for '.$party['party_name'].'.',409);
           if($old){$q=$db->prepare('UPDATE loan_entries SET entry_date=?,amount=?,direction=?,updated_by=?,updated_at=NOW() WHERE id=? AND branch_id=?');$q->execute([$date,$amount,$direction,$actor,$old['id'],$branch]);$entryId=(int)$old['id'];$action=ACTION_UPDATE;}
           else{$q=$db->prepare("INSERT INTO loan_entries(branch_id,party_id,entry_date,entry_type,direction,amount,opening_marker,status,created_by) VALUES(?,?,?,'OPENING',?,?,1,1,?)");$q->execute([$branch,$id,$date,$direction,$amount,$actor]);$entryId=(int)$db->lastInsertId();$action=ACTION_CREATE;}
           ln_audit($db,$branch,$company,$actor,$action,$entryId,$old?:null,['date'=>$date,'direction'=>$direction,'amount'=>$amount]);
         }
         $db->commit();
       }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
       json_success('Opening balance saved for '.count($prepared).' party(s).');
    }
    if($op==='reverse_loan'){
       $id=(int)($data['entry_id']??0);$db->beginTransaction();try{
         $q=$db->prepare("SELECT e.*,p.status AS party_status FROM loan_entries e JOIN loan_parties p ON p.id=e.party_id AND p.branch_id=e.branch_id WHERE e.branch_id=? AND e.id=? AND e.entry_type='LOAN' FOR UPDATE");$q->execute([$branch,$id]);$entry=$q->fetch(PDO::FETCH_ASSOC);
         if(!$entry|| (int)$entry['status']!==1)ln_error('Loan is missing or has already been reversed.',409);
         ln_day($db,$branch,true);day_lock_guard($db,$branch,(string)$entry['entry_date'],'Reversing this loan');
         $q=$db->prepare("SELECT COUNT(*) FROM loan_entries WHERE branch_id=? AND loan_id=? AND entry_type='PAYMENT' AND status=1");$q->execute([$branch,$id]);
         if((int)$q->fetchColumn()>0)ln_error('This loan has posted payments. Reverse them before reversing the loan.',409);
         $db->prepare('UPDATE loan_entries SET status=2,reversed_by=?,reversed_at=NOW() WHERE branch_id=? AND id=?')->execute([$actor,$branch,$id]);
         ln_audit($db,$branch,$company,$actor,ACTION_DELETE,$id,$entry,['status'=>2]);$db->commit();
       }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
       json_success('Loan reversed. Historical entry preserved.');
    }
    ln_error('Unknown loan operation.',405);
} catch(PDOException $e){error_log('Loans SQL: '.$e->getMessage());json_error('Database error. Check the Loans SQL migration and the error log.',500);}
  catch(RuntimeException $e){$code=(int)$e->getCode();json_error($e->getMessage(),$code>=400&&$code<=499?$code:422);}
