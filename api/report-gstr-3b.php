<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
function g3fail(string $s,int $c=422):never{throw new RuntimeException($s,$c);}
function g3date($v):string{if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))g3fail('Invalid date.');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)g3fail('Invalid date.');return $v;}
try{
 if(request_method()!=='POST')g3fail('Method not allowed.',405);
 $route='report-gstr-3b.php';$access=require_permission($route,ACTION_VIEW);$u=$access['user'];$db=db();$branch=(int)($u['branch_id']??0);if($branch<1||(int)($u['role_type']??0)===2)g3fail('Use an active branch login.',403);
 $q=$db->prepare('SELECT b.company_id FROM branches b JOIN companies c ON c.id=b.company_id AND c.status=1 WHERE b.id=? AND b.status=1');$q->execute([$branch]);$company=$q->fetchColumn();if(!$company)g3fail('Inactive branch.',403);
 $in=request_data();if(isset($in['export_action'])){$a=filter_var($in['export_action'],FILTER_VALIDATE_INT);if(!in_array($a,[5,6,7,8,9],true))g3fail('Invalid export action.');require_permission($route,$a);json_success('Export verified.');exit;}
 $from=g3date($in['from']??null);$to=g3date($in['to']??null);if($from>$to)g3fail('Invalid date range.');
 $get=function($sql,$args)use($db){$q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);};
 $db->beginTransaction();
 $sales=$get('SELECT COALESCE(SUM(CASE WHEN l.gst_rate>0 THEN l.taxable ELSE 0 END),0) taxable,COALESCE(SUM(l.gst_amount),0) gst,COALESCE(SUM(CASE WHEN l.gst_rate=0 THEN l.taxable ELSE 0 END),0) zero_value FROM lube_sales s JOIN lube_sale_lines l ON l.sale_id=s.id JOIN lube_products p ON p.id=l.product_id AND p.company_id=? WHERE s.branch_id=? AND s.sale_date BETWEEN ? AND ?',[$company,$branch,$from,$to])[0];
 $purchase=$get('SELECT COALESCE(SUM(taxable),0) taxable,COALESCE(SUM(gst_amount),0) gst FROM lube_purchases WHERE branch_id=? AND purchase_kind=2 AND purchase_date BETWEEN ? AND ?',[$branch,$from,$to])[0];
 $types=array_column($get('SELECT name,fuel_category FROM fuel_types WHERE company_id=?',[$company]),'fuel_category','name');
 $snap=$get('SELECT c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2',[$branch,$from,$to]);
 $non=0;$other=0;$complete=true;foreach($snap as $r){$j=json_decode($r['closing_json'],true);if(!isset($j['summary']['fuel']['rows'])||!is_array($j['summary']['fuel']['rows'])){$complete=false;continue;}foreach($j['summary']['fuel']['rows'] as $f){if(!isset($f['amount'])||!is_numeric($f['amount'])){$complete=false;continue;}if(in_array($types[$f['fuel']??'']??'',['PETROL','DIESEL'],true))$non+=(float)$f['amount'];else $other+=(float)$f['amount'];}}
 $row=function($label,$value=null,$gst=null){$half=$gst===null?null:round($gst/2,2);return ['label'=>$label,'taxable'=>$value,'igst'=>null,'cgst'=>$half,'sgst'=>$gst===null?null:round($gst-$half,2),'cess'=>null,'total'=>$gst];};
 $taxable=(float)$sales['taxable'];$output=(float)$sales['gst'];$input=(float)$purchase['gst'];
 $rows=[$row('Outward taxable – recorded packaged lubes',$taxable,$output),$row('Outward registered dealer'),$row('Outward unregistered dealer'),$row('Outward composition dealer'),$row('Non-GST outward – finalized petrol / diesel',$complete?round($non,2):null,0),$row('Other meter sales – GST classification pending',$complete?round($other,2):null),$row('Zero-rated / exempt classification pending',(float)$sales['zero_value']),$row('Advance receipt tax'),$row('Advance adjustment'),$row('Inward reverse charge'),$row('Inward purchases – recorded lubes',(float)$purchase['taxable'],$input),$row('Inward exempt / non-GST'),$row('Recorded output tax subtotal',$taxable,$output),$row('Potential ITC – not verified',null,$input),$row('Eligible ITC / net GST payable – verification required')];
 $db->commit();json_success('GST summary loaded.',['rows'=>$rows,'stats'=>['taxable'=>$taxable,'output'=>$output,'purchase'=>$input],'allowed_actions'=>array_map('intval',$access['actions'])]);
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();if($e instanceof RuntimeException&&$e->getCode()>=400&&$e->getCode()<500)json_error($e->getMessage(),$e->getCode());else{error_log('GSTR-3B: '.$e->getMessage());json_error('Unable to load GST summary.',500);}}
