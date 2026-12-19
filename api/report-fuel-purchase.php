<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
function cae_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function cae_scope(PDO $db,array $user): int {
    if ((int)($user['role_type']??0)===2) cae_fail('Use an active branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if($branch<1) cae_fail('Your login is not assigned to a branch.',403);
    $q=$db->prepare('SELECT 1 FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1 LIMIT 1');
    $q->execute([$branch]);if(!$q->fetchColumn())cae_fail('Branch or business is inactive.',403);
    return $branch;
}
function cae_column_exists(PDO $db,string $table,string $column): bool {
    // Fixed identifiers: never interpolate user-controlled values into SQL.
    $check=$db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1');
    $check->execute([$table,$column]);return (bool)$check->fetchColumn();
}
function cae_date(mixed $value,string $label): string {
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value))cae_fail('Invalid '.$label.'.');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$date||$date->format('Y-m-d')!==$value||$value<'2000-01-01')cae_fail('Invalid '.$label.'.');
    return $value;
}
function cae_int(mixed $value,string $label): int {
    if($value===null||$value==='')return 0;
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($id===false)cae_fail('Invalid '.$label.'.');
    return (int)$id;
}
function dsr_has(PDO $db,string $name): bool {
    static $available=[];
    if (!array_key_exists($name,$available)) {
        $q=$db->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1');
        $q->execute([$name]);$available[$name]=(bool)$q->fetchColumn();
    }
    return $available[$name];
}
function dsr_one(PDO $db,string $sql,array $params=[]): mixed {
    $s=$db->prepare($sql);$s->execute($params);return $s->fetchColumn();
}
function dsr_rows(PDO $db,string $sql,array $params=[]): array {
    $s=$db->prepare($sql);$s->execute($params);return $s->fetchAll(PDO::FETCH_ASSOC);
}
try {if(request_method()!=='GET')cae_fail('Read only.',405);$access=require_permission('report-fuel-purchase.php',ACTION_VIEW);$db=db();$branch=cae_scope($db,$access['user']);if(isset($_GET['export_action'])){$action=cae_int($_GET['export_action'],'Export');if(!in_array($action,[5,6,7,8,9],true))cae_fail('Invalid export.');require_permission('report-fuel-purchase.php',$action);json_success('Export verified.');exit;}if(($_GET['view']??'setup')==='setup'){$opts=['allowed_actions'=>array_map('intval',$access['actions'])];$opts['fuel']=dsr_rows($db,'SELECT DISTINCT f.id,f.name FROM fuel_types f JOIN fuel_tanks t ON t.fuel_type_id=f.id JOIN branches b ON b.id=t.branch_id AND b.company_id=f.company_id WHERE t.branch_id=? ORDER BY f.name',[$branch]); json_success('Options',$opts);exit;} $from=cae_date($_GET['from']??null,'Start Date');$to=cae_date($_GET['to']??null,'End Date');if($from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)cae_fail('Select a valid date range of up to 366 days.');$fuel=cae_int($_GET['fuel']??null,'Fuel');if(!empty($_GET['source']))cae_fail('Supplier classification is not recorded.');
$sql="SELECT p.id,p.invoice_date date,p.invoice_no invoice,p.vehicle_no vehicle,p.notes,f.name fuel,pi.quantity,COALESCE(pi.line_amount,ROUND(pi.quantity*pi.rate*(1+pi.tax_rate/100),2)) amount FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.id AND pi.item_type=1 JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=p.branch_id JOIN fuel_types f ON f.id=t.fuel_type_id JOIN branches b ON b.id=p.branch_id AND b.company_id=f.company_id WHERE p.branch_id=? AND p.status=2 AND p.invoice_date BETWEEN ? AND ?";$params=[$branch,$from,$to];if($fuel){$sql.=' AND f.id=?';$params[]=$fuel;}$items=dsr_rows($db,$sql.' ORDER BY p.invoice_date,p.id,pi.id LIMIT 50001',$params);if(count($items)>50000)cae_fail('Narrow the date range.');$groups=[];$summary=[];$total=0;foreach($items as $r){$id=$r['id'];$f=$r['fuel'];if(!isset($groups[$id]))$groups[$id]=['date'=>$r['date'],'invoice'=>$r['invoice'],'vehicle'=>$r['vehicle'],'notes'=>$r['notes'],'amount'=>0,'stock'=>[],'details'=>[]];$g=&$groups[$id];$g['amount']+=(float)$r['amount'];$g['stock'][$f]=($g['stock'][$f]??0)+(float)$r['quantity'];$g['details'][$f]=($g['details'][$f]??0)+(float)$r['amount'];unset($g);if(!isset($summary[$f]))$summary[$f]=['name'=>$f,'quantity'=>0,'amount'=>0];$summary[$f]['quantity']+=(float)$r['quantity'];$summary[$f]['amount']+=(float)$r['amount'];$total+=(float)$r['amount'];}foreach($groups as &$g){foreach(['stock','details'] as $k){$parts=[];foreach($g[$k] as $f=>$v)$parts[]=$f.': '.number_format($v,$k==='stock'?3:2).($k==='stock'?' L':'');$g[$k]=implode(' | ',$parts);}}unset($g);json_success('Loaded',['rows'=>array_values($groups),'summary'=>array_values($summary),'total'=>round($total,2),'notice'=>'Purchase From classification is not recorded in the supplier master.']); }catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());error_log($e->getMessage());json_error('Unable to load report.',500);}