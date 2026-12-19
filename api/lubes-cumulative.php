<?php
/** Fuel Station ERP | Cumulative Lubes Sales and opening report baselines. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function lc_error(string $message, int $status=422): never { json_error($message,$status); }
function lc_date($v): string {
    $s=trim((string)$v);
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);
    if(!$d || $d->format('Y-m-d')!==$s)lc_error('Select a valid date.');
    return $s;
}
function lc_scope(array $user): array {
    if((int)($user['role_type']??0)===2)lc_error('This module requires a business login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1)lc_error('Your login has no assigned branch.',403);
    $s=db()->prepare('SELECT b.id,b.company_id FROM branches b INNER JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1 LIMIT 1');
    $s->execute([$branch]);$r=$s->fetch(PDO::FETCH_ASSOC);
    if(!$r)lc_error('Your assigned branch is not active.',403);
    return [(int)$r['id'],(int)$r['company_id']];
}
function lc_location($v): int {
    $n=filter_var($v,FILTER_VALIDATE_INT);
    if(!in_array($n,[0,1,2],true))lc_error('Select Bunk/Table, Godown or All Locations.');
    return $n;
}
function lc_quantity($value): float {
    if(!is_scalar($value) || !preg_match('/^(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,3})?$/D',trim((string)$value)))lc_error('Opening quantity must be 0 or a positive number with up to 3 decimals.');
    return round((float)$value,3);
}
function lc_products(PDO $db,int $branch,int $company): array {
    $s=$db->prepare('SELECT p.id,p.name,p.sku,p.selling_price,p.status,
       COALESCE(g.quantity,0) AS godown_qty,COALESCE(t.quantity,0) AS table_qty
      FROM lube_products p
      LEFT JOIN lube_location_stock g ON g.branch_id=? AND g.product_id=p.id AND g.location_type=1
      LEFT JOIN lube_location_stock t ON t.branch_id=? AND t.product_id=p.id AND t.location_type=2
      WHERE p.company_id=? ORDER BY p.display_order,p.id');
    $s->execute([$branch,$branch,$company]);return $s->fetchAll(PDO::FETCH_ASSOC);
}
/** Fail clearly when a pre-existing core schema lacks newer movement fields.
 * Earlier 08_lubes_inventory.sql used CREATE TABLE IF NOT EXISTS, which does not
 * migrate the original lube_stock_movements table. */
function lc_assert_movement_schema(PDO $db): void {
    static $checked = false;
    if ($checked) return;
    $required = ['location_type','movement_date','reference_no','quantity_delta','quantity_after','unit_cost','notes','created_by','created_at'];
    $stmt = $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lube_stock_movements'");
    $existing = array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);
    $missing = array_values(array_filter($required, static fn($column) => !isset($existing[$column])));
    if ($missing) {
        lc_error('The original lube_stock_movements table needs the compatibility migration sql/11b_lubes_movement_compatibility.sql. Back up the database and run that migration before using Cumulative Lubes Sales.', 409);
    }
    $checked = true;
}
function lc_movement_totals(PDO $db,int $branch,int $company,string $from,string $to):array {
    lc_assert_movement_schema($db);
    // Includes after-report movements in since_start: needed to reconstruct historical opening
    // from the CURRENT physical stock when no manually recorded reporting baseline exists.
    $s=$db->prepare('SELECT m.product_id,m.location_type,
      SUM(m.quantity_delta) AS since_start,
      SUM(CASE WHEN m.movement_date<=? THEN m.quantity_delta ELSE 0 END) AS period_net,
      SUM(CASE WHEN m.movement_date<=? AND m.movement_type IN (1,2) THEN m.quantity_delta ELSE 0 END) AS purchases,
      SUM(CASE WHEN m.movement_date<=? AND m.movement_type=5 THEN -m.quantity_delta ELSE 0 END) AS sales,
      SUM(CASE WHEN m.movement_date<=? AND m.movement_type=3 THEN m.quantity_delta ELSE 0 END) AS transfers,
      SUM(CASE WHEN m.movement_date<=? AND m.movement_type=4 THEN m.quantity_delta ELSE 0 END) AS adjustments,
      SUM(CASE WHEN m.movement_date<=? AND m.movement_type NOT IN (1,2,3,4,5) THEN m.quantity_delta ELSE 0 END) AS other_changes
      FROM lube_stock_movements m JOIN lube_products p ON p.id=m.product_id AND p.company_id=?
      WHERE m.branch_id=? AND m.movement_date>=?
      GROUP BY m.product_id,m.location_type');
    $s->execute([$to,$to,$to,$to,$to,$to,$company,$branch,$from]);
    $out=[];foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r){$out[(int)$r['product_id']][(int)$r['location_type']]=$r;}
    return $out;
}
function lc_baselines(PDO $db,int $branch,string $from):array {
    $s=$db->prepare('SELECT product_id,location_type,opening_date,quantity FROM lube_report_openings WHERE branch_id=? AND opening_date<? ORDER BY opening_date DESC,id DESC');
    $s->execute([$branch,$from]);$out=[];
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r){$pid=(int)$r['product_id'];$loc=(int)$r['location_type'];if(!isset($out[$pid][$loc]))$out[$pid][$loc]=$r;}
    return $out;
}
function lc_sales_totals(PDO $db,int $branch,int $company,string $from,string $to):array {
    $s=$db->prepare('SELECT sl.product_id,COALESCE(SUM(sl.line_total),0) AS amount,COALESCE(SUM(sl.sold_qty),0) AS quantity
       FROM lube_sales s JOIN lube_sale_lines sl ON sl.sale_id=s.id
       JOIN lube_products p ON p.id=sl.product_id AND p.company_id=?
       WHERE s.branch_id=? AND s.sale_date BETWEEN ? AND ? GROUP BY sl.product_id');
    $s->execute([$company,$branch,$from,$to]);$out=[];
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r)$out[(int)$r['product_id']]=$r;
    return $out;
}
function lc_report(PDO $db,int $branch,int $company,string $from,string $to,int $location):array {
    $products=lc_products($db,$branch,$company);
    $totals=lc_movement_totals($db,$branch,$company,$from,$to);
    $snapshots=lc_baselines($db,$branch,$from);
    $sales=lc_sales_totals($db,$branch,$company,$from,$to);
    $between=$db->prepare('SELECT COALESCE(SUM(quantity_delta),0) FROM lube_stock_movements
        WHERE branch_id=? AND product_id=? AND location_type=? AND movement_date>? AND movement_date<?');
    $rows=[];$summ=['opening_qty'=>0,'purchase_qty'=>0,'sales_qty'=>0,'transfers_qty'=>0,'adjustments_qty'=>0,'closing_qty'=>0,'sales_amount'=>0,'baseline_count'=>0,'products'=>0];
    foreach($products as $p){
        $id=(int)$p['id'];$locs=$location===0?[1,2]:[$location];
        $open=0;$purchase=0;$sold=0;$transfer=0;$adjust=0;$other=0;$close=0;$isSnapshot=false;
        foreach($locs as $loc){
            $cur=(float)($loc===1?$p['godown_qty']:$p['table_qty']);
            $m=$totals[$id][$loc]??[];
            $netSince=(float)($m['since_start']??0);
            $opening=$cur-$netSince;
            if(isset($snapshots[$id][$loc])){
                $base=$snapshots[$id][$loc];
                $between->execute([$branch,$id,$loc,$base['opening_date'],$from]);
                $opening=(float)$base['quantity']+(float)$between->fetchColumn();
                $isSnapshot=true;
            }
            $periodNet=(float)($m['period_net']??0);
            $ending=erp_calc_stock_running($opening,$periodNet);
            $open+=$opening;$close+=$ending;
            $purchase+=(float)($m['purchases']??0);
            $sold+=(float)($m['sales']??0);
            $transfer+=(float)($m['transfers']??0);
            $adjust+=(float)($m['adjustments']??0);
            $other+=(float)($m['other_changes']??0);
        }
        $amount=$location===1?0:(float)($sales[$id]['amount']??0);
        $row=['ref'=>encryptReference('lube-product',$id),'name'=>$p['name'],'sku'=>$p['sku'],
           'opening_qty'=>round($open,3),'purchases'=>round($purchase,3),'sales'=>round($sold,3),
           'transfers'=>round($transfer,3),'adjustments'=>round($adjust+$other,3),
           'closing_qty'=>round($close,3),'sales_amount'=>round($amount,2),
           'baseline_used'=>$isSnapshot];
        $rows[]=$row;
        $summ['opening_qty']+=$open;$summ['purchase_qty']+=$purchase;$summ['sales_qty']+=$sold;
        $summ['transfers_qty']+=$transfer;$summ['adjustments_qty']+=$adjust+$other;$summ['closing_qty']+=$close;
        $summ['sales_amount']+=$amount;
        $summ['baseline_count']+=(int)$isSnapshot;
    }
    $summ['products']=count($rows);
    foreach($summ as $key=>$value)if(is_float($value))$summ[$key]=round($value,$key==='sales_amount'?2:3);
    return ['rows'=>$rows,'summary'=>$summ];
}

$method=request_method();
$reportContext=($_GET['context']??'')==='cumulative_report';
$permissionPage=$reportContext?'report-cumulative-lubes-sales.php':'lubes-cumulative-sales.php';
if($method==='GET'){
    $view=(string)($_GET['view']??'cumulative');
    if(!in_array($view,['cumulative','opening'],true))lc_error('Invalid report type.');
    $access=require_permission($permissionPage,ACTION_VIEW);
    $openingActions=$reportContext?effective_actions_for_menu($access['user'],menu_by_path('lubes-cumulative-sales.php')):$access['actions'];
    $canSetOpening=in_array(ACTION_UPDATE,$openingActions,true);
    [$branch,$company]=lc_scope($access['user']);
    $db=db();
    if($view==='opening'){
        if(!$canSetOpening)lc_error('Opening stock update permission is required.',403);
        $reportFrom=lc_date($_GET['report_start_date']??date('Y-m-01'));
        $anchor=(new DateTimeImmutable($reportFrom))->modify('-1 day')->format('Y-m-d');
        $location=lc_location($_GET['location']??2);
        if($location===0)lc_error('Select one stock location for opening stock.');
        $s=$db->prepare('SELECT product_id,quantity FROM lube_report_openings WHERE branch_id=? AND opening_date=? AND location_type=?');
        $s->execute([$branch,$anchor,$location]);$saved=[];foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r)$saved[(int)$r['product_id']]=(float)$r['quantity'];
        $rows=[];foreach(lc_products($db,$branch,$company) as $p){$id=(int)$p['id'];$rows[]=['ref'=>encryptReference('lube-product',$id),'name'=>$p['name'],'sku'=>$p['sku'],
            'quantity'=>array_key_exists($id,$saved)?$saved[$id]:null];}
        json_success('Opening report baseline loaded.',['date'=>$anchor,'items'=>$rows,'allowed_actions'=>$access['actions']]);
    }
    $from=lc_date($_GET['from']??date('Y-m-01'));
    $to=lc_date($_GET['to']??date('Y-m-d'));
    if($from>$to)lc_error('Start Date must not be after End Date.');
    if($to>date('Y-m-d'))lc_error('Reports cannot end on a future date.');
    $location=lc_location($_GET['location']??2);
    $result=lc_report($db,$branch,$company,$from,$to,$location);
    json_success('Lubes report loaded.',array_merge($result,['from'=>$from,'to'=>$to,'location'=>$location,'allowed_actions'=>$access['actions'],'can_set_opening'=>$canSetOpening]));
}
if($method!=='POST')lc_error('Method not allowed.',405);
$data=request_data();if(($data['operation']??'')!=='set_opening')lc_error('Unsupported action.');
if($reportContext)require_permission($permissionPage,ACTION_VIEW);
$access=require_permission('lubes-cumulative-sales.php',ACTION_UPDATE);
[$branch,$company]=lc_scope($access['user']);
$start=lc_date($data['report_start_date']??'');
if($start>date('Y-m-d'))lc_error('Report start cannot be in the future.');
$anchor=(new DateTimeImmutable($start))->modify('-1 day')->format('Y-m-d');
$location=lc_location($data['location']??2);
if($location===0)lc_error('Choose Godown or Bunk/Table for an opening snapshot.');
$input=$data['items']??null;
if(!is_array($input)||!count($input)||count($input)>500)lc_error('Enter between 1 and 500 opening quantities.');
$rows=[];foreach($input as $item){
    if(!is_array($item))lc_error('Invalid opening stock row.');
    try{$id=(int)decryptReference((string)($item['ref']??''),'lube-product');}
    catch(Throwable $e){lc_error('Invalid product reference.');}
    if($id<1||isset($rows[$id]))lc_error('Duplicate or invalid product in opening stock.');
    $rows[$id]=lc_quantity($item['quantity']??'');
}
ksort($rows,SORT_NUMERIC);
$db=db();$actor=(int)$access['user']['id'];$changed=0;$oldValues=[];
try{
    $db->beginTransaction();
    $check=$db->prepare('SELECT id FROM lube_products WHERE id=? AND company_id=? FOR UPDATE');
    $prior=$db->prepare('SELECT quantity FROM lube_report_openings WHERE branch_id=? AND product_id=? AND location_type=? AND opening_date=? FOR UPDATE');
    $up=$db->prepare('INSERT INTO lube_report_openings(branch_id,product_id,location_type,opening_date,quantity,created_by,updated_by)
       VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),updated_by=VALUES(updated_by),updated_at=CURRENT_TIMESTAMP');
    foreach($rows as $id=>$qty){
        $check->execute([$id,$company]);if(!$check->fetchColumn())throw new DomainException('A product is not part of your company.');
        $prior->execute([$branch,$id,$location,$anchor]);$before=$prior->fetchColumn();
        $oldValues[$id]=$before===false?null:(float)$before;
        $up->execute([$branch,$id,$location,$anchor,$qty,$actor,$actor]);$changed++;
    }
    $db->commit();
}catch(Throwable $error){if($db->inTransaction())$db->rollBack();if($error instanceof DomainException)lc_error($error->getMessage(),403);throw $error;}
// Does not change the physical inventory. This is a report opening-balance anchor.
audit_log($actor,ACTION_UPDATE,['branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],
    'old_data'=>['date'=>$anchor,'location'=>$location,'values'=>$oldValues],
    'new_data'=>['date'=>$anchor,'location'=>$location,'values'=>$rows]]);
json_success('Opening stock report baseline saved. Live inventory quantities were not changed.',[
    'date'=>$anchor,'updated'=>$changed,'report_only'=>true]);
