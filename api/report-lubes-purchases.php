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
try {if(request_method()!=='GET')cae_fail('Read only.',405);$access=require_permission('report-lubes-purchases.php',ACTION_VIEW);$db=db();$branch=cae_scope($db,$access['user']);if(isset($_GET['export_action'])){$action=cae_int($_GET['export_action'],'Export');if(!in_array($action,[5,6,7,8,9],true))cae_fail('Invalid export.');require_permission('report-lubes-purchases.php',$action);json_success('Export verified.');exit;}if(($_GET['view']??'setup')==='setup'){$opts=['allowed_actions'=>array_map('intval',$access['actions'])];$opts['vendor']=dsr_rows($db,'SELECT id,name FROM lube_suppliers WHERE branch_id=? ORDER BY name',[$branch]); json_success('Options',$opts);exit;}if(($_GET['view']??'')==='detail'){$id=cae_int($_GET['id']??null,'Purchase');if(!dsr_one($db,'SELECT id FROM lube_purchases WHERE id=? AND branch_id=? AND purchase_kind=2',[$id,$branch]))cae_fail('Purchase not found.',404);json_success('Loaded',['rows'=>dsr_rows($db,'SELECT p.name,l.total_pieces quantity,l.line_total amount FROM lube_purchase_lines l JOIN lube_purchases h ON h.id=l.purchase_id JOIN branches b ON b.id=h.branch_id JOIN lube_products p ON p.id=l.product_id AND p.company_id=b.company_id WHERE h.id=? AND h.branch_id=? ORDER BY l.id',[$id,$branch])]);exit;} $from=cae_date($_GET['from']??null,'Start Date');$to=cae_date($_GET['to']??null,'End Date');if($from>$to||(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)cae_fail('Select a valid date range of up to 366 days.');$vendor=cae_int($_GET['vendor']??null,'Vendor');$sql='SELECT id,purchase_date date,invoice_no invoice,supplier_name supplier,supplier_id,payment_mode mode,grand_total amount,notes,(SELECT COALESCE(SUM(l.total_pieces),0) FROM lube_purchase_lines l WHERE l.purchase_id=lube_purchases.id) quantity FROM lube_purchases WHERE branch_id=? AND purchase_kind=2 AND purchase_date BETWEEN ? AND ?';$params=[$branch,$from,$to];if($vendor){$sql.=' AND supplier_id=?';$params[]=$vendor;}$rows=dsr_rows($db,$sql.' ORDER BY purchase_date,id LIMIT 10001',$params);if(count($rows)>10000)cae_fail('Narrow the date range.');json_success('Loaded',['rows'=>$rows,'total'=>round(array_sum(array_column($rows,'amount')),2)]); }catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());error_log($e->getMessage());json_error('Unable to load report.',500);}