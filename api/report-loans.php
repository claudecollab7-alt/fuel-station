<?php
/** Fuel Station ERP · Loan Parties and Loan Ledger · branch-scoped */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function ln_error(string $message,int $code=422): never {throw new RuntimeException($message,$code);}
function ln_date($value): string {
    $v=trim((string)$value);
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    if(!$d||$d->format('Y-m-d')!==$v)ln_error('Enter a valid date (YYYY-MM-DD).');
    return $v;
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
    $balance=$openingCents;$taken=0;$given=0;$repaid=0;
    foreach($items as $entry){
        $principal=erp_calc_cents((float)$entry['amount']);
        $interest=$entry['entry_type']==='LOAN'?(int)round((float)($entry['interest_amount']??0)*100):0;
        $cents=erp_calc_loan_total_cents($principal,$interest);
        $isTaken=$entry['direction']==='TAKEN';if($entry['entry_type']==='PAYMENT'&&!$isTaken)$repaid+=$cents;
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
      'taken'=>$fmt($taken),'given'=>$fmt($given),'repaid'=>$fmt($repaid),'closing'=>$fmt($balance)];
}

try {
    if(request_method()!=='GET') ln_error('Unsupported request method.',405);
    $access=require_permission('report-loans.php',ACTION_VIEW);
    [$branch,$company]=ln_branch($access['user']);$db=db();
    if(isset($_GET['export_action'])) {
        $action=filter_var($_GET['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($action,[5,6,7,8,9],true)) ln_error('Invalid export action.');
        require_permission('report-loans.php',$action);
        json_success('Export authorized.');
    }
    $op=$_GET['view']??'ledger_options';
      if($op==='ledger_options'){
        $q=$db->prepare('SELECT id,party_name,status FROM loan_parties WHERE branch_id=? ORDER BY party_name,id LIMIT 5000');
        $q->execute([$branch]);$options=$q->fetchAll(PDO::FETCH_ASSOC);
        foreach($options as &$item){$item['party_ref']=encryptReference('loan-party',(int)$item['id']);}
        unset($item);
        $q=$db->prepare('SELECT business_date FROM operational_days WHERE branch_id=? AND status=1 ORDER BY business_date DESC,id DESC LIMIT 1');
        $q->execute([$branch]);$day=$q->fetchColumn();
        json_success('Loan ledger options loaded.',['parties'=>$options,'business_date'=>$day?:null,'allowed_actions'=>$access['actions']]);
      }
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
    ln_error('Unknown report request.',404);
} catch(PDOException $e){error_log('Loan report: '.$e->getMessage());json_error('Unable to load loan report.',500);}
catch(RuntimeException $e){$code=$e->getCode();json_error($e->getMessage(),$code>=400&&$code<=499?$code:422);}
