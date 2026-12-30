<?php
/** Fuel Station ERP | Lubes physical stock counting & audited stock settlement. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function lpi_fail(string $message,int $code=422):never {
    json_error($message,$code);
}
function lpi_qty($raw,string $field):float {
    if (!is_scalar($raw) || !preg_match('/^(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,3})?$/D',trim((string)$raw))) {
        lpi_fail('Invalid '.$field.'. Enter a positive quantity or zero (up to 3 decimal places).');
    }
    return round((float)$raw,3);
}
function lpi_date(string $raw):string {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
    if(!$d || $d->format('Y-m-d')!==$raw)lpi_fail('Invalid inspection date.');
    return $raw;
}
function lpi_branch(array $user):array {
    if ((int)($user['role_type']??0)===2)lpi_fail('Business login is required.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1)lpi_fail('Your account has no assigned branch.',403);
    $s=db()->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1 LIMIT 1');
    $s->execute([$branch]);$row=$s->fetch(PDO::FETCH_ASSOC);
    if(!$row)lpi_fail('Your branch is inactive.',403);
    return [(int)$row['id'],(int)$row['company_id']];
}
function lpi_location($raw):int {
    $v=filter_var($raw,FILTER_VALIDATE_INT);
    if(!in_array($v,[1,2],true))lpi_fail('Select Godown or Bunk/Table location.');
    return $v;
}
function lpi_products(PDO $db,int $branch,int $company,int $loc):array {
    $s=$db->prepare('SELECT p.id,p.name,p.sku,p.image_path,p.status,
        COALESCE(stock.quantity,0) AS system_quantity,
        COALESCE(stock.average_cost,0) AS unit_cost
      FROM lube_products p
      LEFT JOIN lube_location_stock stock ON stock.branch_id=:branch AND stock.product_id=p.id AND stock.location_type=:loc
      WHERE p.company_id=:company
      ORDER BY p.display_order,p.id');
    $s->execute([':branch'=>$branch,':loc'=>$loc,':company'=>$company]);
    $items=[];
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r){
        $items[]=['ref'=>encryptReference('lube-product',(int)$r['id']),'name'=>$r['name'],'sku'=>$r['sku'],
          'photo'=>$r['image_path'],'status'=>(int)$r['status'],
          'system_quantity'=>(float)$r['system_quantity'],'unit_cost'=>(float)$r['unit_cost']];
    }
    return $items;
}

$method=request_method();
if($method==='GET') {
    $access=require_permission('lubes-physical-inspection.php',ACTION_VIEW);
    [$branch,$company]=lpi_branch($access['user']);
    $view=(string)($_GET['view']??'items');
    if($view==='items'){
        $loc=lpi_location($_GET['location']??2);
        $items=lpi_products(db(),$branch,$company,$loc);
        $total=array_sum(array_column($items,'system_quantity'));
        json_success('Physical inspection products loaded.',[
          'items'=>$items,'summary'=>['products'=>count($items),'system_quantity'=>round($total,3)],
          'allowed_actions'=>$access['actions'],'location'=>$loc]);
    }
    if($view==='history'){
        $from=lpi_date((string)($_GET['from']??date('Y-m-01')));
        $to=lpi_date((string)($_GET['to']??date('Y-m-d')));
        if($from>$to)lpi_fail('Start Date must be before End Date.');
        $s=db()->prepare('SELECT h.id,h.inspection_date,h.location_type,h.notes,h.created_at,u.name AS inspector,
           COUNT(il.id) AS products_count,
           COALESCE(SUM(CASE WHEN il.actual_quantity<>il.system_quantity THEN 1 ELSE 0 END),0) AS adjusted_count,
           COALESCE(SUM(CASE WHEN il.actual_quantity<il.system_quantity THEN il.system_quantity-il.actual_quantity ELSE 0 END),0) AS shortage,
           COALESCE(SUM(CASE WHEN il.actual_quantity>il.system_quantity THEN il.actual_quantity-il.system_quantity ELSE 0 END),0) AS excess
           FROM lube_stock_inspections h LEFT JOIN lube_stock_inspection_lines il ON il.inspection_id=h.id
           LEFT JOIN users u ON u.id=h.created_by
           WHERE h.branch_id=? AND h.inspection_date BETWEEN ? AND ?
           GROUP BY h.id,h.inspection_date,h.location_type,h.notes,h.created_at,u.name
           ORDER BY h.inspection_date DESC,h.id DESC LIMIT 2000');
        $s->execute([$branch,$from,$to]);
        json_success('Inspection history loaded.',['rows'=>$s->fetchAll(PDO::FETCH_ASSOC),'allowed_actions'=>$access['actions']]);
    }
    if($view==='detail'){
        $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
        if(!$id||$id<1)lpi_fail('Select an inspection.');
        $s=db()->prepare('SELECT h.id,h.inspection_date,h.location_type,h.notes,h.created_at,u.name AS inspector FROM lube_stock_inspections h LEFT JOIN users u ON u.id=h.created_by WHERE h.id=? AND h.branch_id=?');
        $s->execute([$id,$branch]);$header=$s->fetch(PDO::FETCH_ASSOC);
        if(!$header)lpi_fail('Inspection not found for your branch.',404);
        $s=db()->prepare('SELECT p.name,p.sku,l.system_quantity,l.actual_quantity,(l.actual_quantity-l.system_quantity) AS variance,l.unit_cost FROM lube_stock_inspection_lines l
          JOIN lube_products p ON p.id=l.product_id WHERE l.inspection_id=? ORDER BY p.display_order,p.id');
        $s->execute([$id]);json_success('Inspection details loaded.',['header'=>$header,'lines'=>$s->fetchAll(PDO::FETCH_ASSOC)]);
    }
    lpi_fail('Unknown inspection operation.',404);
}
if($method!=='POST')lpi_fail('Method not allowed.',405);
$data=request_data();
if((string)($data['operation']??'')!=='settle')lpi_fail('Unsupported inspection action.');
$access=require_permission('lubes-physical-inspection.php',ACTION_UPDATE);
[$branch,$company]=lpi_branch($access['user']);
$actor=(int)$access['user']['id'];
$loc=lpi_location($data['location']??2);
$date=lpi_date((string)($data['inspection_date']??''));
if($date!==date('Y-m-d'))lpi_fail('Stock settlement is only allowed for today to preserve chronological stock history.');
day_lock_guard(db(),(int)$branch,$date,'Saving this stock settlement');
$token=trim((string)($data['request_token']??''));
if(!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',$token))lpi_fail('Invalid submission token. Refresh the page and retry.');
$notes=trim((string)($data['notes']??''));
if(mb_strlen($notes)>255)lpi_fail('Notes must be within 255 characters.');
$submitted=$data['items']??null;
if(!is_array($submitted)||!count($submitted)||count($submitted)>500)lpi_fail('Count between 1 and 500 lubricants per settlement.');
$records=[];
foreach($submitted as $item){
    if(!is_array($item))lpi_fail('Invalid inspection row.');
    try{$id=(int)decryptReference((string)($item['ref']??''),'lube-product');}catch(Throwable $e){lpi_fail('Invalid product reference.');}
    if($id<1||isset($records[$id]))lpi_fail('A lubricant appears more than once.');
    $records[$id]=['expected'=>lpi_qty($item['expected']??null,'system stock'), 'actual'=>lpi_qty($item['actual']??null,'physical stock')];
}
ksort($records,SORT_NUMERIC);
$db=db();
$s=$db->prepare('SELECT id FROM lube_stock_inspections WHERE branch_id=? AND request_token=? LIMIT 1');
$s->execute([$branch,$token]);$existing=(int)$s->fetchColumn();
if($existing>0)json_success('This inspection was already saved.',['id'=>$existing,'already_saved'=>true]);
try {
    $db->beginTransaction();
    $s=$db->prepare('INSERT INTO lube_stock_inspections(branch_id,location_type,inspection_date,request_token,notes,created_by) VALUES(?,?,?,?,?,?)');
    $s->execute([$branch,$loc,$date,$token,$notes?:null,$actor]);
    $inspectionId=(int)$db->lastInsertId();
    $getProduct=$db->prepare('SELECT id FROM lube_products WHERE id=? AND company_id=? LIMIT 1 FOR UPDATE');
    $ensureStock=$db->prepare('INSERT IGNORE INTO lube_location_stock(branch_id,product_id,location_type,quantity,average_cost) VALUES(?,?,?,0,0)');
    $getStock=$db->prepare('SELECT quantity,average_cost FROM lube_location_stock WHERE branch_id=? AND product_id=? AND location_type=? FOR UPDATE');
    $setStock=$db->prepare('UPDATE lube_location_stock SET quantity=? WHERE branch_id=? AND product_id=? AND location_type=?');
    $addLine=$db->prepare('INSERT INTO lube_stock_inspection_lines(inspection_id,product_id,system_quantity,actual_quantity,unit_cost) VALUES(?,?,?,?,?)');
    $addMove=$db->prepare('INSERT INTO lube_stock_movements(branch_id,product_id,location_type,movement_date,movement_type,reference_no,quantity_delta,quantity_after,unit_cost,notes,created_by) VALUES(?,?,?,?,4,?,?,?,?,?,?)');
    $changed=0;$shortage=0;$excess=0;
    foreach($records as $id=>$input){
        $getProduct->execute([$id,$company]);
        if(!$getProduct->fetchColumn())throw new DomainException('A counted product does not belong to your business.');
        $ensureStock->execute([$branch,$id,$loc]);
        $getStock->execute([$branch,$id,$loc]);$stock=$getStock->fetch(PDO::FETCH_ASSOC);
        if(!$stock)throw new RuntimeException('Unable to lock location stock.');
        $current=round((float)$stock['quantity'],3);
        if(abs($current-$input['expected'])>0.0001)throw new DomainException('Stock changed during inspection. Refresh the list and recount before settling.');
        $variance=erp_calc_stock_variance($input['actual'],$current);$unitCost=(float)$stock['average_cost'];
        $addLine->execute([$inspectionId,$id,$current,$input['actual'],$unitCost]);
        if(abs($variance)>0.0001){
            $setStock->execute([$input['actual'],$branch,$id,$loc]);
            $addMove->execute([$branch,$id,$loc,$date,'INS-'.$inspectionId,$variance,$input['actual'],$unitCost,$notes?:'Physical stock inspection',$actor]);
            $changed++;
            if($variance<0)$shortage-= $variance;else $excess+=$variance;
        }
    }
    $db->commit();
} catch(Throwable $error) {
    if($db->inTransaction())$db->rollBack();
    if($error instanceof PDOException && $error->getCode()==='23000'){
        $s=$db->prepare('SELECT id FROM lube_stock_inspections WHERE branch_id=? AND request_token=? LIMIT 1');
        $s->execute([$branch,$token]);$prior=(int)$s->fetchColumn();
        if($prior>0)json_success('Inspection was already saved.',['id'=>$prior,'already_saved'=>true]);
    }
    if($error instanceof DomainException)lpi_fail($error->getMessage(),409);
    throw $error;
}
audit_log($actor,ACTION_UPDATE,['branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],'record_id'=>$inspectionId,
  'new_data'=>['location'=>$loc,'counted'=>count($records),'adjusted'=>$changed,'shortage'=>round($shortage,3),'excess'=>round($excess,3)]]);
json_success('Physical stock inspection settled and stock ledger updated.',[
  'id'=>$inspectionId,'counted'=>count($records),'adjusted'=>$changed,'shortage'=>round($shortage,3),'excess'=>round($excess,3)]);
