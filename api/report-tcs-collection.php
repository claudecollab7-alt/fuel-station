<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
function ls_fail(string $message,int $status=422): never {throw new RuntimeException($message,$status);}
function ls_date(mixed $v): string {
    if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))ls_fail('Invalid date.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
    if(!$d||$d->format('Y-m-d')!==$v)ls_fail('Invalid date.');
    return $v;
}
try {
    if(request_method()!=='POST')ls_fail('Method not allowed.',405);
    $route='report-tcs-collection.php';$access=require_permission($route,ACTION_VIEW);$u=$access['user'];$db=db();$branch=(int)($u['branch_id']??0);
    if((int)($u['role_type']??0)===2||$branch<1)ls_fail('Use an active branch login.',403);
    $q=$db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1');$q->execute([$branch]);$company=$q->fetchColumn();if(!$company)ls_fail('Branch or business is inactive.',403);
    $data=request_data();
    if(isset($data['export_action'])){$a=filter_var($data['export_action'],FILTER_VALIDATE_INT);if(!in_array($a,[5,6,7,8,9],true))ls_fail('Invalid export action.');require_permission($route,$a);json_success('Export verified.');exit;}
    $from=ls_date($data['from']??null);$to=ls_date($data['to']??null);if($from>$to)ls_fail('Invalid date range.');
    $product=filter_var(($data['fuel']??'')===''?0:$data['fuel'],FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($product===false)ls_fail('Invalid customer.');
    $q=$db->prepare('SELECT id,name FROM indent_groups WHERE branch_id=? ORDER BY name,id');$q->execute([$branch]);$options=$q->fetchAll(PDO::FETCH_ASSOC);
    if($product && !in_array($product,array_map('intval',array_column($options,'id')),true))ls_fail('Invalid branch customer.',403);
    $sql='SELECT t.collection_date AS date,g.id AS product_id,g.name AS fuel,t.bill_number,t.amount,t.mode,t.notes FROM tcs_collection_entries t JOIN indent_groups g ON g.id=t.customer_id AND g.branch_id=t.branch_id WHERE t.branch_id=? AND t.collection_date BETWEEN ? AND ? AND t.status=1';$params=[$branch,$from,$to];
    if($product){$sql.=' AND g.id=?';$params[]=$product;}
    $q=$db->prepare($sql.' ORDER BY t.collection_date,t.id LIMIT 10001');$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);if(count($rows)>10000)ls_fail('Select a shorter date range.',409);
    json_success('TCS collections loaded.',['rows'=>$rows,'options'=>['fuel'=>$options],'allowed_actions'=>array_values(array_map('intval',$access['actions']))]);
} catch(Throwable $e){if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());else{error_log('TCS collection report: '.$e->getMessage());json_error('Unable to load TCS collection report.',500);}}
