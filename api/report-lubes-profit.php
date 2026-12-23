<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';
define('LSV_LIBRARY',true);
require_once __DIR__.'/lubes-stock-value.php';
try {
 if(request_method()!=='POST')json_error('Method not allowed.',405);
 $route='report-lubes-profit.php';$access=require_permission($route,ACTION_VIEW);
 [$branch,$company]=lsv_scope($access['user']);$db=db();$data=request_data();
 if(isset($data['export_action'])){ $a=filter_var($data['export_action'],FILTER_VALIDATE_INT);if(!in_array($a,[5,6,7,8,9],true))json_error('Invalid export action.',422);require_permission($route,$a);json_success('Export verified.');exit; }
 $from=lsv_date($data['from']??'');$to=lsv_date($data['to']??'');if($from>$to)json_error('Invalid date range.',422);
 lsv_schema($db);$db->beginTransaction();
 $stock=lsv_report($db,$branch,$company,$from,$to,0);
 $sum=function(string $sql)use($db,$branch,$from,$to):float{$q=$db->prepare($sql);$q->execute([$branch,$from,$to]);return round((float)$q->fetchColumn(),2);};
 $purchase=$sum('SELECT COALESCE(SUM(taxable),0) FROM lube_purchases WHERE branch_id=? AND purchase_date BETWEEN ? AND ?');
 $sales=$sum('SELECT COALESCE(SUM(taxable),0) FROM lube_sales WHERE branch_id=? AND sale_date BETWEEN ? AND ?');
 $db->commit();
 $opening=round((float)$stock['summary']['opening_value'],2);$closing=round((float)$stock['summary']['closing_value'],2);
 $profit=round($sales+$closing-$opening-$purchase,2);
 $negative=false;foreach($stock['rows'] as $r){if($r['opening_qty']<0||$r['closing_qty']<0)$negative=true;}
 $notes=[];if($stock['summary']['estimated_rates']>0)$notes[]='Some stock costs are estimated.';if($negative)$notes[]='Negative stock exists; reconcile inventory before relying on profit.';
 $row=static fn($el,$e,$il,$i)=>['expense_label'=>$el,'expense'=>$e,'income_label'=>$il,'income'=>$i];
 $rows=[$row('Opening Stock',$opening,'Lubes Sales',$sales),$row('Lubes Purchase',$purchase,'Closing Stock',$closing),$row($profit>=0?'Gross Profit':'',$profit>=0?$profit:null,$profit<0?'Gross Loss':'',$profit<0?abs($profit):null),$row('Total',round($opening+$purchase+max(0,$profit),2),'Total',round($sales+$closing+max(0,-$profit),2))];
 json_success('Trading account loaded.',['rows'=>$rows,'stats'=>['opening'=>$opening,'purchase'=>$purchase,'sales'=>$sales,'profit'=>$profit],'note'=>implode(' ',$notes),'allowed_actions'=>array_values(array_map('intval',$access['actions']))]);
} catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Lubes profit report: '.$e->getMessage());json_error('Unable to load lubes trading account.',500);}
