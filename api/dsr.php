<?php
/** Fuel Station ERP | DSR daily summary, phase 1. Read-only financial sources;
 * opening an operational day is the only write action. No DSR lock/reopen here.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

function dsr_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function dsr_day(mixed $raw): string {
    if (!is_string($raw) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$raw)) dsr_fail('Select a valid DSR date.');
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
    if (!$d || $d->format('Y-m-d')!==$raw || $raw<'2000-01-01' || $raw>date('Y-m-d')) dsr_fail('Select a date up to today.');
    return $raw;
}
function dsr_scope(PDO $db,array $user): array {
    if ((int)($user['role_type']??0)===2) dsr_fail('Open DSR using a business branch login.',403);
    $branch=(int)($user['branch_id']??0);
    if ($branch<1) dsr_fail('No branch is assigned to this user.',403);
    $s=$db->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1');
    $s->execute([$branch]); $r=$s->fetch(PDO::FETCH_ASSOC);
    if (!$r) dsr_fail('The assigned branch is unavailable.',403);
    return [(int)$r['id'],(int)$r['company_id']];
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
function dsr_day_row(PDO $db,int $branch,string $date): array {
    $s=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? LIMIT 1');
    $s->execute([$branch,$date]);return $s->fetch(PDO::FETCH_ASSOC)?:['id'=>0,'status'=>0];
}
function dsr_filters(PDO $db,int $branch): array {
    return [
      'shifts'=>dsr_rows($db,'SELECT id,shift_name AS name FROM work_shifts WHERE branch_id=? AND status=1 ORDER BY start_time,id',[$branch]),
      'cashiers'=>dsr_rows($db,'SELECT id,name FROM employees WHERE branch_id=? AND status=1 ORDER BY name,id',[$branch]),
    ];
}
function dsr_calendar(PDO $db,int $branch,string $month): array {
    if (!preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/D',$month)) dsr_fail('Invalid calendar month.');
    $start=$month.'-01';$end=(new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
    return dsr_rows($db,'SELECT business_date AS date,status FROM operational_days WHERE branch_id=? AND business_date>=? AND business_date<? ORDER BY business_date',[$branch,$start,$end]);
}
function dsr_credit_rows(PDO $db,int $branch,string $from,string $to): array {
    return dsr_rows($db,'SELECT ii.id,ig.id AS group_id,ig.name AS customer,ft.name AS fuel_name,ii.issue_no,
           od.business_date AS date,ii.issued_at,ii.driver_name,ii.vehicle_no,ii.terminal_bill_no,ii.status,es.work_shift_id AS shift_id,ws.shift_name,
           ii.quantity,ii.rate,ROUND(ii.quantity*ii.rate,2) AS amount,COALESCE(emp.name,\'—\') AS cashier
         FROM indent_issues ii JOIN operational_days od ON od.id=ii.operational_day_id
         JOIN indent_customers ic ON ic.id=ii.indent_customer_id
         JOIN indent_groups ig ON ig.id=ic.indent_group_id AND ig.branch_id=?
         JOIN gun_assignments ga ON ga.id=ii.assignment_id
         JOIN fuel_guns fg ON fg.id=ga.gun_id AND fg.branch_id=?
         JOIN fuel_types ft ON ft.id=fg.fuel_type_id
         LEFT JOIN employee_shifts es ON es.id=ga.employee_shift_id
         LEFT JOIN work_shifts ws ON ws.id=es.work_shift_id AND ws.branch_id=ig.branch_id
         LEFT JOIN employees emp ON emp.id=es.employee_id AND emp.branch_id=ig.branch_id
         WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND ii.status=1
         ORDER BY ig.name,ig.id,od.business_date,ii.id',[$branch,$branch,$branch,$from,$to]);
}
function dsr_credit_groups(array $slips): array {
    $groups=[];
    foreach($slips as $x){
        $key=(string)$x['group_id'];
        if(!isset($groups[$key]))$groups[$key]=['group_id'=>$key,'group_ref'=>encryptReference('credit-customer',(int)$key),'customer'=>$x['customer'],'count'=>0,'products'=>[],'quantity'=>0.,'amount'=>0.];
        $groups[$key]['count']++;
        $groups[$key]['products'][$x['fuel_name']]=true;
        $groups[$key]['quantity']+=(float)$x['quantity'];
        $groups[$key]['amount']+=(float)$x['amount'];
    }
    foreach($groups as &$g){$g['products']=implode(', ',array_keys($g['products']));$g['quantity']=round($g['quantity'],3);$g['amount']=round($g['amount'],2);}unset($g);
    return array_values($groups);
}
function dsr_report(PDO $db,int $branch,int $company,string $date,int $shift,int $employee): array {
    $day=dsr_day_row($db,$branch,$date);$dayId=(int)$day['id'];
    $empty=['fuel'=>[],'gun_rows'=>[],'credit'=>[],'collections'=>[],'expenses'=>[],'income'=>[],
      'purchases'=>[],'dip'=>[],'lube_barrels'=>[],'payments'=>[],'shortages'=>[],'product_sales'=>[],
      'summary'=>[],'warnings'=>[],'calendar_date'=>$date,
      'collection_details'=>['cash'=>[],'credit'=>[],'cheque'=>[],'shortage'=>[],'expense'=>[]]];
    $r=$empty;
    $r['date']=$date;$r['day_id']=$dayId;$r['day_status']=(int)$day['status'];
    $r['filters']=dsr_filters($db,$branch);
    $r['can_open']=$dayId===0;
    $r['pending_duties']=0;
    $r['opening_cash']=null;
    if (!$dayId) {
        $r['warnings'][]='This DSR date has not been opened. Open the day to begin recording operational activity.';
        return $r;
    }
    // Phase 1: the time/employee selectors affect gun duty rows; branch-wide accounting
    // blocks remain branch totals, never misleading filtered financial totals.
    $assignmentSql='SELECT ga.id AS assignment_id,ga.started_at,ga.opening_meter_value AS opening,
         ga.closing_meter_value AS closing,ga.status AS gun_status,fg.id AS gun_id,fg.gun_code,
         fg.fuel_type_id,ft.name AS fuel_name,es.id AS shift_id,es.work_shift_id,es.employee_id,
         e.name AS cashier_name,ws.shift_name,csc.status AS closing_status,csc.closing_json,
         (SELECT fp.rate FROM fuel_prices fp WHERE fp.branch_id=? AND fp.fuel_type_id=fg.fuel_type_id
           AND fp.effective_at<=? ORDER BY fp.effective_at DESC,fp.id DESC LIMIT 1) AS price
         FROM gun_assignments ga
         JOIN employee_shifts es ON es.id=ga.employee_shift_id AND es.operational_day_id=?
         JOIN fuel_guns fg ON fg.id=ga.gun_id AND fg.branch_id=?
         JOIN fuel_types ft ON ft.id=fg.fuel_type_id AND ft.company_id=?
         JOIN employees e ON e.id=es.employee_id
         JOIN work_shifts ws ON ws.id=es.work_shift_id
         LEFT JOIN cashier_shift_closings csc ON csc.shift_id=es.id
         WHERE (?=0 OR es.work_shift_id=?) AND (?=0 OR es.employee_id=?)
         ORDER BY ft.name,fg.gun_code,ga.started_at,ga.id';
    $baseParams=[$branch,$date.' 23:59:59',$dayId,$branch,$company];
    $assignmentRows=dsr_rows($db,$assignmentSql,array_merge($baseParams,[$shift,$shift,$employee,$employee]));
    // DSR stock stays branch-wide even when the gun display is filtered by shift/cashier.
    $stockAssignments=($shift || $employee)
        ?dsr_rows($db,$assignmentSql,array_merge($baseParams,[0,0,0,0])):$assignmentRows;
    $gunByTank=[];
    $mapQ=$db->prepare('SELECT m.tank_id FROM fuel_gun_tank_mapping m JOIN fuel_tanks t ON t.id=m.tank_id AND t.branch_id=?
         WHERE m.gun_id=? AND m.started_at<=? AND (m.ended_at IS NULL OR m.ended_at>=?)
         ORDER BY m.started_at DESC,m.id DESC LIMIT 1');
    foreach($stockAssignments as $g){
        $mapQ->execute([$branch,$g['gun_id'],$g['started_at'],$g['started_at']]);
        $tid=(int)($mapQ->fetchColumn()?:0);
        if(!$tid){$r['warnings'][]='Some recorded gun assignments have no historical tank mapping; tank-wise gun sales may be unavailable.';continue;}
        if(!isset($gunByTank[$tid]))$gunByTank[$tid]=['litres'=>0.,'testing'=>0.,'pending'=>false,'count'=>0];
        $gunByTank[$tid]['count']++;
        $json=json_decode((string)($g['closing_json']??''),true);
        $reading=is_array($json)?($json['readings'][(string)$g['assignment_id']]??[]):[];
        $testing=(float)($reading['testing']??0);
        $valid=(int)($g['closing_status']??0)===2 && $g['opening']!==null && $g['closing']!==null
            && (float)$g['closing']>=(float)$g['opening'] && $testing>=0
            && $testing<=((float)$g['closing']-(float)$g['opening']);
        if(!$valid){$gunByTank[$tid]['pending']=true;continue;}
        $gunByTank[$tid]['litres']+=erp_calc_meter_net_rounded((float)$g['opening'],(float)$g['closing'],$testing);
        $gunByTank[$tid]['testing']+=$testing;
    }
    $groups=[];
    foreach($assignmentRows as $g){
        $closingJson=json_decode((string)($g['closing_json']??''),true);
        $saved=is_array($closingJson)?$closingJson:[];
        $final=(int)($g['closing_status']??0)===2;
        $opening=$g['opening']===null?null:(float)$g['opening'];
        $closing=$g['closing']===null?null:(float)$g['closing'];
        $testing=$final?(float)($saved['readings'][(string)$g['assignment_id']]['testing']??0):null;
        $gross=$opening!==null && $closing!==null?erp_calc_meter_volume($opening,$closing):null;
        $sold=$final && $gross!==null && $testing!==null && $gross>=0 && $testing>=0 && $testing<=$gross
            ?erp_calc_net_litres($gross,$testing):null;
        $amount=null;
        if ($sold!==null) {
            foreach(($saved['summary']['fuel']['rows']??[]) as $line) {
                if ((int)($line['assignment_id']??0)===(int)$g['assignment_id'] && isset($line['amount'])) {
                    $amount=round((float)$line['amount'],2);break;
                }
            }
        }
        if ($sold===null) $r['pending_duties']++;
        $fuel=(string)$g['fuel_name'];
        if (!isset($groups[$fuel]))$groups[$fuel]=['name'=>$fuel,'litres'=>0.,'testing'=>0.,'amount'=>0.,'amount_complete'=>true,'pending'=>0];
        if ($sold===null) $groups[$fuel]['pending']++;
        else {
            $groups[$fuel]['litres']+=$sold;
            $groups[$fuel]['testing']+=$testing;
            if($amount!==null)$groups[$fuel]['amount']+=$amount;
            else $groups[$fuel]['amount_complete']=false;
        }
        $r['gun_rows'][]=[
            'fuel'=>$fuel,'assignment_id'=>(int)$g['assignment_id'],'gun'=>$g['gun_code'],
            'shift_id'=>(int)$g['shift_id'],
            'shift_ref'=>encryptReference('employee-shift',(int)$g['shift_id']),
            'employee_ref'=>encryptReference('employee',(int)$g['employee_id']),
            'cashier'=>$g['cashier_name'],'shift'=>$g['shift_name'],
            'opening'=>$opening,'closing'=>$closing,'testing'=>$testing,'price'=>$g['price']===null?null:(float)$g['price'],
            'litres'=>$sold,'amount'=>$amount,'final'=>$final];
    }
    $r['fuel']=array_values($groups);
    if($r['pending_duties'])$r['warnings'][]='Some gun duties are not finalized. Their quantities and amounts are not included in finalized meter totals.';

    // Final normal invoices (exclude credit invoice consolidations), plus posted credit slips.
    $products=[];
    $normal=dsr_rows($db,'SELECT COALESCE(ft.name,lp.name,\'Lubes\') AS product,si.item_type,
         SUM(si.quantity) AS qty,SUM(ROUND(si.quantity*si.rate*(1+si.tax_rate/100),2)) AS amount
       FROM sales s JOIN sale_items si ON si.sale_id=s.id
       LEFT JOIN fuel_types ft ON ft.id=si.fuel_type_id
       LEFT JOIN lube_products lp ON lp.id=si.lube_product_id
       WHERE s.branch_id=? AND s.operational_day_id=? AND s.status=2 AND s.document_type=1
       GROUP BY si.item_type,ft.id,lp.id,ft.name,lp.name',[$branch,$dayId]);
    foreach($normal as $row){
        $key=(string)$row['product'];
        if(!isset($products[$key]))$products[$key]=['name'=>$key,'quantity'=>0.,'amount'=>0.];
        $products[$key]['quantity']+=(float)$row['qty'];$products[$key]['amount']+=(float)$row['amount'];
    }
    $slips=dsr_credit_rows($db,$branch,$date,$date);
    $r['collection_details']['credit']=$slips;
    $r['credit']=dsr_credit_groups($slips);
    $creditTotal=0.;
    foreach($slips as $x){
        $creditTotal+=(float)$x['amount'];
        $key=(string)$x['fuel_name'];
        if(!isset($products[$key]))$products[$key]=['name'=>$key,'quantity'=>0.,'amount'=>0.];
        $products[$key]['quantity']+=(float)$x['quantity'];$products[$key]['amount']+=(float)$x['amount'];
    }
    if(dsr_has($db,'lube_sales')){
        $lub=dsr_rows($db,'SELECT ls.id,ls.sale_ref,ls.grand_total,COALESCE(SUM(ll.sold_qty),0) AS qty
             FROM lube_sales ls LEFT JOIN lube_sale_lines ll ON ll.sale_id=ls.id
             WHERE ls.branch_id=? AND ls.sale_date=? GROUP BY ls.id,ls.sale_ref,ls.grand_total',[$branch,$date]);
        $amt=0.;$qty=0.;foreach($lub as $x){$amt+=(float)$x['grand_total'];$qty+=(float)$x['qty'];}
        // Keep lubricant sales distinct from fuel litres; use the existing posted sale totals.
        if(!isset($products['Lubes'])) $products['Lubes']=['name'=>'Lubes','quantity'=>0.,'amount'=>0.];
        $products['Lubes']['quantity']+=$qty;
        $products['Lubes']['amount']+=$amt;
    }
    $r['product_sales']=array_values($products);
    $r['summary']['sales']=round(array_sum(array_column($r['product_sales'],'amount')),2);
    $r['summary']['credit_sales']=round($creditTotal,2);
    $r['summary']['direct_sales']=erp_calc_money_difference($r['summary']['sales'],$creditTotal);

    $r['collections']=dsr_rows($db,'SELECT c.receipt_no,c.amount,c.received_at,COALESCE(ig.name,\'Other Credit\') AS customer
          FROM collections c LEFT JOIN indent_groups ig ON ig.id=c.indent_group_id
          WHERE c.branch_id=? AND c.operational_day_id=? AND c.status=1 ORDER BY c.received_at,c.id',[$branch,$dayId]);
    $r['summary']['credit_collections']=erp_calc_sum_amounts(array_column($r['collections'],'amount'));
    $r['payments']=dsr_rows($db,'SELECT pm.method_code,pm.method_name,pa.clearing_status,SUM(pa.amount) AS amount
          FROM payment_allocations pa JOIN collections c ON c.id=pa.collection_id
          JOIN payment_methods pm ON pm.id=pa.payment_method_id
          WHERE c.branch_id=? AND c.operational_day_id=? AND c.status=1
          GROUP BY pm.method_code,pm.method_name,pa.clearing_status ORDER BY pm.method_name',[$branch,$dayId]);

    $r['expenses']=dsr_rows($db,'SELECT e.id,e.description AS name,e.amount,e.employee_shift_id,e.expense_date,e.notes,
             COALESCE(emp.name,\'Office\') AS cashier
          FROM expenses e LEFT JOIN employee_shifts es ON es.id=e.employee_shift_id
          LEFT JOIN employees emp ON emp.id=es.employee_id
          WHERE e.branch_id=? AND e.operational_day_id=? AND e.status=1 ORDER BY e.id',[$branch,$dayId]);
    $r['summary']['office_expenses']=0.;$r['summary']['cashier_expenses']=0.;
    foreach($r['expenses'] as $x) {
        $key=$x['employee_shift_id']===null?'office_expenses':'cashier_expenses';$r['summary'][$key]+=(float)$x['amount'];
    }
    $r['income']=[];
    if(dsr_has($db,'other_income_receipts')) {
        $r['income']=dsr_rows($db,'SELECT oi.income_type_name AS name,oi.amount,pm.method_code
           FROM other_income_receipts oi JOIN payment_methods pm ON pm.id=oi.payment_method_id
           WHERE oi.branch_id=? AND oi.operational_day_id=? AND oi.status=1 ORDER BY oi.id',[$branch,$dayId]);
    }
    $r['summary']['other_income']=dsr_has($db,'other_income_receipts')?erp_calc_sum_amounts(array_column($r['income'],'amount')):null;
    if (!dsr_has($db,'other_income_receipts')) $r['warnings'][]='Other Income table is not installed; miscellaneous income totals are unavailable.';
    $r['shortages']=dsr_rows($db,'SELECT emp.id AS employee_id,emp.name AS cashier,csc.difference_amount AS difference,csc.declared_amount,csc.notes
       FROM cashier_shift_closings csc JOIN employee_shifts es ON es.id=csc.shift_id
       JOIN employees emp ON emp.id=es.employee_id
       WHERE es.operational_day_id=? AND csc.status=2 ORDER BY emp.name,es.id',[$dayId]);
    $r['summary']['shortage']=0.;$r['summary']['excess']=0.;
    foreach($r['shortages'] as $x){$v=(float)$x['difference'];if($v<0)$r['summary']['shortage']+=-$v;else $r['summary']['excess']+=$v;}
    $r['purchases']=dsr_rows($db,'SELECT p.invoice_no,p.vehicle_no,ft.name AS fuel_name,pi.quantity,
           COALESCE(pi.line_amount,ROUND(pi.quantity*pi.rate*(1+pi.tax_rate/100),2)) AS amount
          FROM purchases p JOIN purchase_items pi ON pi.purchase_id=p.id AND pi.item_type=1
          JOIN fuel_tanks t ON t.id=pi.tank_id AND t.branch_id=?
          JOIN fuel_types ft ON ft.id=t.fuel_type_id
          WHERE p.branch_id=? AND p.status=2 AND COALESCE(DATE(pi.received_at),p.invoice_date)=?
          ORDER BY p.id,pi.id',[$branch,$branch,$date]);
    $r['summary']['purchases']=erp_calc_sum_amounts(array_column($r['purchases'],'amount'));

    // Lubes Barrel mappings are stored in the existing Settings master, not fuel_tanks.
    // Return labels only: the present schema has no measured litre-based barrel dip events.
    if(dsr_has($db,'app_settings') && dsr_has($db,'lube_products')) {
        $raw=dsr_one($db,'SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key=? LIMIT 1',
            [$branch,'lubes_barrels_mapping_v1']);
        $config=is_string($raw)?json_decode($raw,true):null;
        if(is_array($config)) {
            $mapped=[];
            if(($config['version']??null)===2 && is_array($config['items']??null)) {
                foreach($config['items'] as $item) {
                    if(!is_array($item))continue;
                    $id=filter_var($item['product_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    $name=trim((string)($item['name']??''));
                    if($id!==false && $name!=='') $mapped[]=['name'=>$name,'product_id'=>(int)$id];
                }
            } elseif(($config['version']??null)===1 && is_array($config['map']??null)) {
                foreach($config['map'] as $name=>$productId) {
                    $id=filter_var($productId,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                    if($id!==false)$mapped[]=['name'=>(string)$name==='lubes_barrel'?'Lubes Barrel':('Barrel '.(string)$name),'product_id'=>(int)$id];
                }
            }
            if($mapped) {
                $ids=array_values(array_unique(array_column($mapped,'product_id')));
                $marks=implode(',',array_fill(0,count($ids),'?'));
                $names=dsr_rows($db,"SELECT id,name FROM lube_products WHERE company_id=? AND id IN ($marks)",
                    array_merge([$company],$ids));
                $nameMap=array_column($names,'name','id');
                foreach($mapped as $item) $r['lube_barrels'][]=[
                    'name'=>$item['name'],
                    'product'=>$nameMap[$item['product_id']]??'Product unavailable'
                ];
            }
        }
    }

    // Stock status: only saved litre-based readings count as measured stock.
    if(dsr_has($db,'tank_dip_events')){
        $tankRows=dsr_rows($db,'SELECT t.id,t.tank_code,t.fuel_type_id,ft.name AS fuel_name
              FROM fuel_tanks t JOIN fuel_types ft ON ft.id=t.fuel_type_id
              WHERE t.branch_id=? AND t.status=1 ORDER BY ft.name,t.tank_code',[$branch]);
        $dip=dsr_rows($db,'SELECT e.tank_id,e.event_type,e.quantity,e.id
            FROM tank_dip_events e WHERE e.operational_day_id=? AND e.event_type IN(1,2) ORDER BY e.id DESC',[$dayId]);
        $dipMap=[];foreach($dip as $x){$tid=(int)$x['tank_id'];$etype=(int)$x['event_type'];if(!isset($dipMap[$tid][$etype]))$dipMap[$tid][$etype]=(float)$x['quantity'];}
        foreach($tankRows as $tank){
            $tid=(int)$tank['id'];$op=$dipMap[$tid][1]??null;$cl=$dipMap[$tid][2]??null;
            $pq=dsr_one($db,'SELECT COALESCE(SUM(pi.quantity),0) FROM purchase_items pi
                JOIN purchases p ON p.id=pi.purchase_id WHERE pi.tank_id=? AND p.branch_id=?
                  AND p.status=2 AND pi.item_type=1 AND COALESCE(DATE(pi.received_at),p.invoice_date)=?',[$tid,$branch,$date]);
            $byGun=$gunByTank[$tid]??null;
            $gunLitres=$byGun && !$byGun['pending']?round($byGun['litres'],3):null;
            $testing=$byGun && !$byGun['pending']?round($byGun['testing'],3):null;
            $dipSales=$op!==null && $cl!==null?erp_calc_dsr_dip_sales($op,(float)$pq,$cl):null;
            $r['dip'][]=['tank'=>$tank['tank_code'],'fuel'=>$tank['fuel_name'], 'opening'=>$op,
              'purchase'=>(float)$pq,'closing'=>$cl,'measured'=>$cl!==null,
              'dip_sales'=>$dipSales,'gun_sales'=>$gunLitres,'testing'=>$testing,
              'variation'=>$dipSales!==null && $gunLitres!==null?erp_calc_stock_variance($dipSales,$gunLitres):null];
        }
        if(count(array_filter($r['dip'],static fn($v)=>$v['closing']===null)))
            $r['warnings'][]='Dip stock is incomplete: measured closing litres have not been entered for every tank.';
    } else $r['warnings'][]='Dip litre event table is not installed. Dip stock totals are unavailable.';

    $baseline=dsr_rows($db,'SELECT balance_date,amount FROM cash_opening_balances WHERE branch_id=? AND balance_date<? LIMIT 1',[$branch,$date]);
    $priorDate=(new DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
    $r['opening_cash']=$baseline && $baseline[0]['balance_date']===$priorDate?(float)$baseline[0]['amount']:null;
    if ($baseline && $r['opening_cash']===null) {
        $r['warnings'][]='The cash opening baseline is older than the previous day. Historical cash movements are not yet reconciled; opening cash is unavailable.';
    }
    $r['cash_handover']=(float)dsr_one($db,'SELECT COALESCE(SUM(ec.amount),0) FROM employee_cash_entries ec
         JOIN employee_shifts es ON es.id=ec.employee_shift_id WHERE es.operational_day_id=? AND ec.entry_type=2',[$dayId]);
    // Read-only drill-downs use the same branch and operational day as the summary.
    // Never count draft tender declarations as finalized cheque sales.
    $snapshots=dsr_rows($db,'SELECT es.id,emp.name AS cashier,csc.status,csc.closing_json,csc.closed_at
         FROM employee_shifts es JOIN employees emp ON emp.id=es.employee_id AND emp.branch_id=?
         JOIN cashier_shift_closings csc ON csc.shift_id=es.id
         WHERE es.operational_day_id=? ORDER BY es.id',[$branch,$dayId]);
    $chequeMethods=dsr_rows($db,"SELECT id FROM payment_methods WHERE method_code='CHEQUE' AND (company_id=? OR company_id IS NULL)",[$company]);
    $cashNotes=[];$expenseNotes=[];$chequeTotal=0.;
    foreach($snapshots as $snapshot){
        $saved=json_decode((string)$snapshot['closing_json'],true);
        if(!is_array($saved))continue;
        foreach(($saved['adjustments']??[]) as $entry){
            if(!is_array($entry))continue;
            $entryId=(int)($entry['entry_id']??0);
            if(!$entryId)continue;
            $key=$snapshot['id'].':'.$entryId;
            if(($entry['adjustment_kind']??'')==='cash_handover')$cashNotes[$key]=$entry;
            if(($entry['adjustment_kind']??'')==='cashier_expense')$expenseNotes[$key]=$entry;
        }
        if((int)$snapshot['status']!==2)continue;
        foreach($chequeMethods as $method){
            $id=(string)$method['id'];$declared=(float)($saved['tenders'][$id]??0);
            $sum=0.;
            foreach(($saved['tender_details'][$id]??[]) as $entry){
                if(!is_array($entry))continue;
                $amount=(float)($entry['amount']??0);if($amount<=0)continue;
                $sum+=$amount;
                $r['collection_details']['cheque'][]=['recorded_at'=>$snapshot['closed_at'],'cashier'=>$snapshot['cashier'],
                    'party'=>$entry['party']??'','bank'=>$entry['bank']??'','reference'=>$entry['reference']??'',
                    'amount'=>$amount,'date'=>$entry['date']??'','notes'=>$entry['notes']??''];
            }
            // Legacy finalized declarations may not contain the itemized cheque fields.
            $remaining=round($declared-$sum,2);
            if($remaining>0)$r['collection_details']['cheque'][]=['recorded_at'=>$snapshot['closed_at'],'cashier'=>$snapshot['cashier'],
                 'amount'=>$remaining,'notes'=>'Itemized cheque details not recorded.'];
            $chequeTotal+=max($declared,$sum);
        }
    }
    $r['summary']['cheque_sales']=round($chequeTotal,2);
    // Payments received by method, each rupee counted once:
    //  (a) what each finalized duty declared, minus the credit collections that closing folded into its tenders
    //      (taken from the duty's frozen summary), and
    //  (b) credit collections of the day from payment_allocations, split by clearing status.
    // Pending cheques (status 1) are listed apart and never counted as received; bounced/reversed are ignored.
    $methodRows=dsr_rows($db,'SELECT id,method_code,method_name FROM payment_methods WHERE company_id=? OR company_id IS NULL ORDER BY method_name',[$company]);
    $methodById=[];foreach($methodRows as $m)$methodById[(int)$m['id']]=$m;
    $recv=[];
    $addRecv=function(string $code,string $name,string $part,float $amount) use (&$recv){
        $code=strtoupper($code);
        if(!isset($recv[$code]))$recv[$code]=['code'=>$code,'name'=>$name,'duty'=>0.,'credit'=>0.,'pending'=>0.];
        $recv[$code][$part]+=$amount;
    };
    $unfrozen=0;
    foreach($snapshots as $snapshot){
        if((int)$snapshot['status']!==2)continue;
        $saved=json_decode((string)$snapshot['closing_json'],true);
        if(!is_array($saved)||!is_array($saved['tenders']??null))continue;
        $fin=$saved['summary']['financial']??null;
        if(!is_array($fin))$unfrozen++;
        $creditByMethod=is_array($fin['credit_tenders']??null)?$fin['credit_tenders']:[];
        foreach($saved['tenders'] as $id=>$amount){
            $m=$methodById[(int)$id]??null;if(!$m)continue;
            $direct=(float)$amount-(float)($creditByMethod[(string)(int)$id]??0);
            if(strtoupper((string)$m['method_code'])==='CASH')$direct-=(float)($fin['credit_cash']??0);
            $direct=round($direct,2);
            if($direct>0)$addRecv((string)$m['method_code'],(string)$m['method_name'],'duty',$direct);
        }
    }
    foreach($r['payments'] as $p){
        $st=(int)$p['clearing_status'];$amt=(float)$p['amount'];
        if($st===2)$addRecv((string)$p['method_code'],(string)$p['method_name'],'credit',$amt);
        elseif($st===1){
            // Only cheques wait for clearing; any other method in status 1 is treated as received.
            if(strtoupper((string)$p['method_code'])==='CHEQUE')$addRecv((string)$p['method_code'],(string)$p['method_name'],'pending',$amt);
            else $addRecv((string)$p['method_code'],(string)$p['method_name'],'credit',$amt);
        }
    }
    $recvTotal=0.;$recvPending=0.;$recvRows=[];
    foreach($recv as $x){
        $x['duty']=round($x['duty'],2);$x['credit']=round($x['credit'],2);$x['pending']=round($x['pending'],2);
        $x['total']=round($x['duty']+$x['credit'],2);
        if($x['total']==0.&&$x['pending']==0.)continue;
        $recvTotal+=$x['total'];$recvPending+=$x['pending'];$recvRows[]=$x;
    }
    usort($recvRows,fn($a,$b)=>strcmp($a['name'],$b['name']));
    $r['payments_received']=$recvRows;
    $r['summary']['payments_received']=round($recvTotal,2);
    $r['summary']['payments_pending']=round($recvPending,2);
    if($unfrozen)$r['warnings'][]='Some older finalized duties have no frozen credit breakdown; their credit collections may be counted twice in Payments Received.';
    $handovers=dsr_rows($db,'SELECT ec.id,ec.employee_shift_id,ec.amount,emp.name AS cashier
         FROM employee_cash_entries ec JOIN employee_shifts es ON es.id=ec.employee_shift_id
         JOIN employees emp ON emp.id=es.employee_id AND emp.branch_id=?
         WHERE es.operational_day_id=? AND ec.entry_type=2 ORDER BY ec.recorded_at,ec.id',[$branch,$dayId]);
    foreach($handovers as $entry){
        $detail=$cashNotes[$entry['employee_shift_id'].':'.$entry['id']]??[];
        $r['collection_details']['cash'][]=['cashier'=>$entry['cashier'],'amount'=>$entry['amount'],'notes'=>$detail['notes']??''];
    }
    foreach($r['expenses'] as $entry){
        if($entry['employee_shift_id']===null)continue;
        $detail=$expenseNotes[$entry['employee_shift_id'].':'.$entry['id']]??[];
        $parts=explode(' – ',$entry['name'],2);
        $r['collection_details']['expense'][]=['date'=>$date,'cashier'=>$entry['cashier'],
           'name'=>$detail['expense_type']??$parts[0],'amount'=>$entry['amount'],
           'notes'=>$detail['notes']??$entry['notes']??$parts[1]??''];
    }
    foreach($r['shortages'] as $entry){
        if((float)$entry['difference']>0)continue;
        $r['collection_details']['shortage'][]=['date'=>$date,'cashier'=>$entry['cashier'],
            'amount'=>max(0,-(float)$entry['difference']),'balance'=>null,'notes'=>$entry['notes']??''];
    }
    $r['cash_income']=0.;
    foreach($r['income'] as $inc)if(strtoupper((string)$inc['method_code'])==='CASH')$r['cash_income']+=(float)$inc['amount'];
    $r['cash_office_expenses']=(float)dsr_one($db,'SELECT COALESCE(SUM(pa.amount),0)
         FROM payment_allocations pa JOIN expenses e ON e.id=pa.expense_id
         JOIN payment_methods pm ON pm.id=pa.payment_method_id
         WHERE e.branch_id=? AND e.operational_day_id=? AND e.employee_shift_id IS NULL AND e.status=1 AND pm.method_code=\'CASH\'
         AND pa.clearing_status IN (1,2)',[$branch,$dayId]);
    $r['cash_provisional']=null; // Bank deposits and tender reconciliation are not yet implemented.
    $r['warnings'][]='Cash Book closing balance is unavailable until bank deposits, cash handovers and tender settlements are reconciled.';
    return $r;
}
function dsr_shortage_range(PDO $db,int $branch,string $from,string $to,int $employee):array {
    if($employee && !dsr_one($db,'SELECT 1 FROM employees WHERE branch_id=? AND id=?',[$branch,$employee]))dsr_fail('Invalid cashier filter.',403);
    $cashiers=dsr_rows($db,'SELECT id,name FROM employees WHERE branch_id=? ORDER BY name,id',[$branch]);
    $sql='SELECT od.business_date AS date,e.name AS cashier,c.difference_amount AS amount,c.notes,es.id AS source_id,1 AS kind FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN employees e ON e.id=es.employee_id AND e.branch_id=od.branch_id WHERE od.branch_id=? AND c.status=2 AND od.business_date<=? AND (?=0 OR e.id=?)';
    $args=[$branch,$to,$employee,$employee];
    $hasIncome=dsr_has($db,'other_income_receipts');
    if($hasIncome){$sql.=" UNION ALL SELECT od.business_date,e.name,r.amount,r.notes,r.id,2 FROM other_income_receipts r JOIN operational_days od ON od.id=r.operational_day_id AND od.branch_id=r.branch_id JOIN employees e ON e.id=r.employee_id AND e.branch_id=r.branch_id WHERE r.branch_id=? AND r.status=1 AND r.receipt_kind='shortage_return' AND od.business_date<=? AND (?=0 OR e.id=?)";$args=array_merge($args,[$branch,$to,$employee,$employee]);}
    $opening=(int)round((float)dsr_one($db,'SELECT COALESCE(SUM(amount),0) FROM ('.$sql.') x WHERE date<?',array_merge($args,[$from]))*100);
    $entries=dsr_rows($db,'SELECT * FROM ('.$sql.') x WHERE date>=? ORDER BY date,kind,source_id LIMIT 10001',array_merge($args,[$from]));
    if(count($entries)>10000)dsr_fail('Too many records. Narrow the date range.',409);
    $balance=$opening;$rows=[['date'=>$from,'cashier'=>'Opening Balance','amount'=>null,'balance'=>$balance/100,'notes'=>'']];
    foreach($entries as $r){$change=(int)round((float)$r['amount']*100);$balance+=$change;$rows[]=['date'=>$r['date'],'cashier'=>$r['cashier'],'amount'=>$change/100,'balance'=>$balance/100,'notes'=>((int)$r['kind']===2?'Shortage return'.($r['notes']?' — ':''):'').($r['notes']??'')];}
    $rows[]=['date'=>$to,'cashier'=>'Closing Balance','amount'=>($balance-$opening)/100,'balance'=>$balance/100,'notes'=>''];
    return ['rows'=>$rows,'cashiers'=>$cashiers,'total'=>($balance-$opening)/100,'closing'=>$balance/100,'has_returns'=>$hasIncome];
}
function dsr_income_range(PDO $db,int $branch,string $from,string $to):array {
    if(!dsr_has($db,'other_income_receipts'))dsr_fail('Other Income table is not installed.',409);
    $rows=dsr_rows($db,"SELECT od.business_date AS date,COALESCE(u.name,'—') AS receiver,r.income_type_name AS type,COALESCE(pm.method_name,'Unspecified') AS mode,r.amount,COALESCE(r.notes,'') AS notes,0 AS credit,0 AS cashier_income FROM other_income_receipts r JOIN operational_days od ON od.id=r.operational_day_id AND od.branch_id=r.branch_id LEFT JOIN payment_methods pm ON pm.id=r.payment_method_id LEFT JOIN users u ON u.id=r.created_by WHERE r.branch_id=? AND od.business_date BETWEEN ? AND ? AND r.status=1 ORDER BY od.business_date,r.id LIMIT 10001",[$branch,$from,$to]);
    $credits=dsr_rows($db,"SELECT c.id,od.business_date AS date,COALESCE(e.name,'—') AS receiver,COALESCE(ig.name,'Other Credit') AS customer,c.receipt_no,c.amount,CASE WHEN es.id IS NULL THEN 0 ELSE 1 END AS cashier_income FROM collections c JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id LEFT JOIN employees e ON e.id=c.received_by AND e.branch_id=c.branch_id LEFT JOIN indent_groups ig ON ig.id=c.indent_group_id AND ig.branch_id=c.branch_id LEFT JOIN employee_shifts es ON es.id=c.employee_shift_id AND es.operational_day_id=od.id WHERE c.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=1 ORDER BY od.business_date,c.id LIMIT 10001",[$branch,$from,$to]);
    if(count($rows)+count($credits)>10000)dsr_fail('Too many receipts. Narrow the date range.',409);
    // Group payment allocations once. A receipt with split tenders appears once per method, not once per full receipt.
    $allocs=dsr_rows($db,"SELECT c.id,COALESCE(pm.method_name,'Unspecified') AS mode,SUM(pa.amount) AS amount FROM collections c JOIN operational_days od ON od.id=c.operational_day_id AND od.branch_id=c.branch_id JOIN payment_allocations pa ON pa.collection_id=c.id LEFT JOIN payment_methods pm ON pm.id=pa.payment_method_id WHERE c.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=1 GROUP BY c.id,pm.method_name ORDER BY c.id,pm.method_name",[$branch,$from,$to]);
    $by=[];foreach($allocs as $a)$by[$a['id']][]=$a;
    $mismatches=0;
    foreach($credits as $c){$base=['date'=>$c['date'],'receiver'=>$c['receiver'],'type'=>'Credit Customer Collections','notes'=>$c['customer'].' — '.$c['receipt_no'],'credit'=>1,'cashier_income'=>(int)$c['cashier_income']];$total=(int)round((float)$c['amount']*100);$parts=$by[$c['id']]??[];$allocated=0;foreach($parts as $a)$allocated+=(int)round((float)$a['amount']*100);
        if($allocated>$total||$allocated<0){$mismatches++;$rows[]=$base+['mode'=>'Unspecified','amount'=>$total/100];continue;}
        foreach($parts as $a)$rows[]=$base+['mode'=>$a['mode'],'amount'=>(float)$a['amount']];
        if($allocated<$total||!$parts)$rows[]=$base+['mode'=>'Unspecified','amount'=>($total-$allocated)/100];
    }
    if(count($rows)>20000)dsr_fail('Too many payment lines. Narrow the date range.',409);
    usort($rows,static fn($a,$b)=>strcmp($a['date'],$b['date']));
    $settings=json_decode((string)dsr_one($db,"SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='other_income_types_v1' LIMIT 1",[$branch]),true);
    $types=['Credit Customer Collections'];
    foreach(($settings['types']??[]) as $item)if(is_array($item)&&isset($item['name']))$types[]=(string)$item['name'];
    $modes=array_column(dsr_rows($db,'SELECT pm.method_name FROM payment_methods pm JOIN branches b ON b.id=? WHERE pm.status=1 AND (pm.company_id IS NULL OR pm.company_id=b.company_id) ORDER BY pm.method_name',[$branch]),'method_name');
    return ['rows'=>$rows,'mismatches'=>$mismatches,'types'=>array_values(array_unique($types)),'modes'=>$modes];
}

function dsr_lock_ready(PDO $db): bool { return true; }
/** Latest lock record of a locked day, read from the audit log (action 57 = Lock DSR). */
function dsr_lock_record(PDO $db,int $branch,int $dayId): ?array {
    if(!$dayId)return null;
    $r=dsr_rows($db,'SELECT a.new_data,a.created_at,COALESCE(u.name,\'—\') AS locked_by_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.action_id=? AND a.record_id=? AND a.branch_id=? ORDER BY a.id DESC LIMIT 1',[ACTION_LOCK_DSR,$dayId,$branch]);
    if(!$r)return null;
    $d=json_decode((string)$r[0]['new_data'],true);
    return ['snapshot'=>is_array($d)?($d['snapshot']??null):null,'locked_at'=>$r[0]['created_at'],'locked_by_name'=>$r[0]['locked_by_name']];
}
function dsr_lock_info(PDO $db,int $branch,int $dayId): ?array {
    $r=dsr_lock_record($db,$branch,$dayId);
    return $r?['locked_at'=>$r['locked_at'],'locked_by_name'=>$r['locked_by_name']]:null;
}
function dsr_lock_history(PDO $db,int $branch,int $dayId): array {
    if(!$dayId)return [];
    $rows=dsr_rows($db,'SELECT a.action_id,a.created_at,a.new_data,COALESCE(u.name,\'—\') AS user_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE a.action_id IN (?,?) AND a.record_id=? AND a.branch_id=? ORDER BY a.id DESC LIMIT 20',[ACTION_LOCK_DSR,ACTION_UNLOCK_DSR,$dayId,$branch]);
    $out=[];
    foreach($rows as $x){$d=json_decode((string)$x['new_data'],true);$out[]=['action'=>(int)$x['action_id']===ACTION_LOCK_DSR?1:2,'reason'=>is_array($d)?($d['reason']??null):null,'created_at'=>$x['created_at'],'user_name'=>$x['user_name']];}
    return $out;
}
/** Day report as shown on screen: a locked day shows the frozen copy taken when it was locked. */
function dsr_report_view(PDO $db,array $access,int $branch,int $company,string $date,int $shift,int $employee): array {
    $day=dsr_day_row($db,$branch,$date);$dayId=(int)$day['id'];
    $locked=$dayId>0&&(int)$day['status']!==1;
    $frozen=false;$r=null;$rec=$locked?dsr_lock_record($db,$branch,$dayId):null;
    if($rec&&!$shift&&!$employee&&is_array($rec['snapshot'])){$r=$rec['snapshot'];$r['filters']=dsr_filters($db,$branch);$frozen=true;}
    if($r===null)$r=dsr_report($db,$branch,$company,$date,$shift,$employee);
    $actions=$access['actions']??[];
    $r['day_id']=$dayId;$r['day_status']=(int)$day['status'];
    $r['locked']=$locked;$r['frozen']=$frozen;
    $r['lock_info']=$rec?['locked_at'=>$rec['locked_at'],'locked_by_name'=>$rec['locked_by_name']]:null;
    $r['lock_history']=dsr_lock_history($db,$branch,$dayId);
    $r['can_lock']=in_array(ACTION_LOCK_DSR,$actions,true)&&$dayId>0&&!$locked;
    $r['can_unlock']=in_array(ACTION_UNLOCK_DSR,$actions,true)&&$locked;
    return $r;
}
function dsr_lock_day(PDO $db,array $user,array $access,int $branch,int $company,string $date): array {
    $s=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? FOR UPDATE');
    $s->execute([$branch,$date]);$day=$s->fetch(PDO::FETCH_ASSOC);
    if(!$day)dsr_fail('There is no DSR day for this date. Open the day first.',404);
    $dayId=(int)$day['id'];
    if((int)$day['status']!==1||dsr_one($db,'SELECT 1 FROM day_closings WHERE operational_day_id=? AND status=1 LIMIT 1',[$dayId]))dsr_fail('This DSR is already locked.',409);
    $open=dsr_rows($db,'SELECT es.id,COALESCE(e.name,\'—\') AS employee,COALESCE(ws.shift_name,\'—\') AS shift FROM employee_shifts es LEFT JOIN employees e ON e.id=es.employee_id LEFT JOIN work_shifts ws ON ws.id=es.work_shift_id WHERE es.operational_day_id=? AND es.status=1 ORDER BY es.id',[$dayId]);
    if($open){
        $names=array_map(static fn($d)=>$d['employee'].' ('.$d['shift'].', duty #'.$d['id'].')',$open);
        dsr_fail('Lock DSR needs End Duty on every duty of this day. Still open: '.implode('; ',$names).'.',409);
    }
    $snapshot=dsr_report($db,$branch,$company,$date,0,0);
    $snapshot['day_status']=1;
    $uid=(int)$user['id'];
    $q=$db->prepare('UPDATE operational_days SET status=3 WHERE id=? AND status=1');$q->execute([$dayId]);
    if($q->rowCount()!==1)dsr_fail('DSR day changed. Refresh and retry.',409);
    $ex=dsr_one($db,'SELECT id FROM day_closings WHERE operational_day_id=? ORDER BY id DESC LIMIT 1',[$dayId]);
    if($ex)$db->prepare('UPDATE day_closings SET status=1,approved_by=?,closed_at=NOW(),note=? WHERE id=?')->execute([$uid,'DSR locked',(int)$ex]);
    else $db->prepare('INSERT INTO day_closings (operational_day_id,approved_by,closed_at,status,note) VALUES (?,?,NOW(),1,?)')->execute([$dayId,$uid,'DSR locked']);
    // The frozen copy lives in the audit log entry for this lock; written here so a failure cancels the lock.
    $db->prepare('INSERT INTO audit_logs (company_id,branch_id,user_id,menu_id,action_id,record_id,new_data,ip_address,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())')
       ->execute([$company,$branch,$uid,(int)$access['menu']['id'],ACTION_LOCK_DSR,$dayId,json_encode(['operation'=>'lock_day','date'=>$date,'snapshot'=>$snapshot],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE),request_ip()]);
    return ['day_id'=>$dayId];
}
function dsr_unlock_day(PDO $db,array $user,int $branch,string $date,string $reason): array {
    if(function_exists('mb_strlen')?mb_strlen($reason)<5:strlen($reason)<5)dsr_fail('Enter the reason for unlocking (at least 5 characters).');
    $s=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? FOR UPDATE');
    $s->execute([$branch,$date]);$day=$s->fetch(PDO::FETCH_ASSOC);
    if(!$day)dsr_fail('There is no DSR day for this date.',404);
    $dayId=(int)$day['id'];
    $closed=dsr_one($db,'SELECT 1 FROM day_closings WHERE operational_day_id=? AND status=1 LIMIT 1',[$dayId]);
    if((int)$day['status']===1&&!$closed)dsr_fail('This DSR is not locked.',409);
    $later=dsr_one($db,'SELECT od.business_date FROM operational_days od WHERE od.branch_id=? AND od.business_date>? AND (od.status<>1 OR EXISTS(SELECT 1 FROM day_closings dc WHERE dc.operational_day_id=od.id AND dc.status=1)) ORDER BY od.business_date DESC LIMIT 1',[$branch,$date]);
    if($later)dsr_fail('Unlock the newest locked day first. '.$later.' is still locked, and it must be unlocked before '.$date.'.',409);
    $uid=(int)$user['id'];
    $db->prepare('UPDATE operational_days SET status=1 WHERE id=?')->execute([$dayId]);
    $db->prepare('UPDATE day_closings SET status=2,note=? WHERE operational_day_id=? AND status=1')->execute([mb_substr('Unlocked: '.$reason,0,255),$dayId]);
    return ['day_id'=>$dayId];
}

try {
    $method=request_method();
    if ($method!=='GET' && $method!=='POST') json_error('Method not allowed.',405);
    $body=null;
    if ($method==='POST') {
        $body=json_decode(file_get_contents('php://input'),true);
        if (!is_array($body)) dsr_fail('Invalid DSR action payload.');
        $operation=trim((string)($body['operation']??''));
        if (!in_array($operation,['open_day','delete_day','lock_day','unlock_day'],true)) dsr_fail('Unknown DSR action.');
    } else {
        $operation=trim((string)($_GET['operation']??'report'));
    }
    // Each action is independently authorized. Delete is never permitted by Post alone.
    $action=$method==='GET'?ACTION_VIEW:($operation==='delete_day'?ACTION_DELETE:($operation==='lock_day'?ACTION_LOCK_DSR:($operation==='unlock_day'?ACTION_UNLOCK_DSR:ACTION_POST)));
    $access=require_permission('dsr.php',$action);
    $user=$access['user'];$db=db();[$branch,$company]=dsr_scope($db,$user);
    if($method==='GET') {
        if($operation==='calendar'){
            $month=(string)($_GET['month']??date('Y-m'));json_success('DSR calendar', ['days'=>dsr_calendar($db,$branch,$month)]);
        }
        if($operation==='filters')json_success('DSR filters',dsr_filters($db,$branch));
        if(in_array($operation,['shortage_range','income_range'],true)){
            $from=dsr_day($_GET['from']??null);$to=dsr_day($_GET['to']??null);
            if($from>$to || (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)dsr_fail('Select a valid date range of up to 366 days.');
            if($operation==='shortage_range'){
                $employee=filter_var($_GET['employee_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                if($employee===false)dsr_fail('Invalid cashier filter.');
                json_success('Cashier Shortages Report',dsr_shortage_range($db,$branch,$from,$to,(int)$employee));
            }
            json_success('All Incomes Report',dsr_income_range($db,$branch,$from,$to));
        }
        if($operation==='credit_range'){
            $from=dsr_day($_GET['from']??null);$to=dsr_day($_GET['to']??null);
            if($from>$to || (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365)dsr_fail('Select a valid date range of up to 366 days.');
            $slips=dsr_credit_rows($db,$branch,$from,$to);
            json_success('Cumulative credit sales',['from'=>$from,'to'=>$to,'credit'=>dsr_credit_groups($slips),'details'=>$slips,'total'=>round(array_sum(array_map('floatval',array_column($slips,'amount'))),2)]);
        }

        $date=dsr_day($_GET['date']??date('Y-m-d'));
        $shift=filter_var($_GET['shift_id']??0,FILTER_VALIDATE_INT,['options'=>['default'=>0,'min_range'=>0]]);
        $employee=filter_var($_GET['employee_id']??0,FILTER_VALIDATE_INT,['options'=>['default'=>0,'min_range'=>0]]);
        if($shift===false||$employee===false)dsr_fail('Invalid shift or cashier filter.');
        if($shift && !dsr_one($db,'SELECT 1 FROM work_shifts WHERE id=? AND branch_id=?',[(int)$shift,$branch]))dsr_fail('Invalid shift filter.',403);
        if($employee && !dsr_one($db,'SELECT 1 FROM employees WHERE id=? AND branch_id=?',[(int)$employee,$branch]))dsr_fail('Invalid cashier filter.',403);
        json_success('DSR daily summary',dsr_report_view($db,$access,$branch,$company,$date,(int)$shift,(int)$employee));
    }
    $date=dsr_day($body['date']??null);
    $db->beginTransaction();
    if ($operation==='lock_day'||$operation==='unlock_day') {
        if($operation==='lock_day')$res=dsr_lock_day($db,$user,$access,$branch,$company,$date);
        else {
            $reason=trim((string)($body['reason']??''));
            $res=dsr_unlock_day($db,$user,$branch,$date,$reason);
            // Written inside the same transaction so the reason is never lost.
            $db->prepare('INSERT INTO audit_logs (company_id,branch_id,user_id,menu_id,action_id,record_id,new_data,ip_address,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())')
               ->execute([$company,$branch,(int)$user['id'],(int)$access['menu']['id'],ACTION_UNLOCK_DSR,$res['day_id'],json_encode(['operation'=>'unlock_day','date'=>$date,'reason'=>mb_substr($reason,0,255)],JSON_UNESCAPED_UNICODE),request_ip()]);
        }
        $db->commit();
        json_success($operation==='lock_day'?'DSR locked. Nothing for '.$date.' can be changed until it is unlocked.':'DSR unlocked. '.$date.' can be edited again.',['date'=>$date,'status'=>(int)dsr_day_row($db,$branch,$date)['status']]);
    }
    if ($operation==='delete_day') {
        // Lock the selected day. A new FK-backed child row cannot be inserted while locked.
        $s=$db->prepare('SELECT id,status FROM operational_days WHERE branch_id=? AND business_date=? FOR UPDATE');
        $s->execute([$branch,$date]);$target=$s->fetch(PDO::FETCH_ASSOC);
        if(!$target)dsr_fail('There is no DSR day for the selected date.',404);
        if((int)$target['status']!==1)dsr_fail('Only an open DSR day can be deleted. Pending/closed DSRs are protected.',409);
        $dayId=(int)$target['id'];
        // Fail closed whenever ANY existing business table has a linked operational-day row.
        // Includes non-FK operational_day_id columns as well as differently named FKs.
        $refs=dsr_rows($db,"SELECT DISTINCT c.TABLE_NAME,c.COLUMN_NAME FROM information_schema.COLUMNS c
           JOIN information_schema.TABLES t ON t.TABLE_SCHEMA=c.TABLE_SCHEMA AND t.TABLE_NAME=c.TABLE_NAME AND t.TABLE_TYPE='BASE TABLE'
           WHERE c.TABLE_SCHEMA=DATABASE() AND c.COLUMN_NAME='operational_day_id' AND c.TABLE_NAME<>'operational_days'
           UNION SELECT DISTINCT k.TABLE_NAME,k.COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE k
           WHERE k.TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_NAME='operational_days' AND k.REFERENCED_COLUMN_NAME='id'");
        foreach($refs as $ref){
            $table=(string)$ref['TABLE_NAME'];$column=(string)$ref['COLUMN_NAME'];
            if(!preg_match('/^[a-zA-Z0-9_]+$/D',$table)||!preg_match('/^[a-zA-Z0-9_]+$/D',$column))dsr_fail('Unable to verify DSR dependencies.',500);
            $q=$db->prepare('SELECT 1 FROM `'.$table.'` WHERE `'.$column.'`=? LIMIT 1');
            $q->execute([$dayId]);
            if($q->fetchColumn())dsr_fail('Cannot delete this DSR day because operational or financial records already exist. Use the relevant module to review them.',409);
        }
        $q=$db->prepare('DELETE FROM operational_days WHERE id=? AND branch_id=? AND status=1');
        $q->execute([$dayId,$branch]);
        if($q->rowCount()!==1)dsr_fail('DSR day status changed. Refresh and retry.',409);
        $db->commit();
        audit_log((int)$user['id'],ACTION_DELETE,[
          'branch_id'=>$branch,'company_id'=>$company,'menu_id'=>(int)$access['menu']['id'],
          'old_data'=>['operation'=>'delete_day','date'=>$date,'operational_day_id'=>$dayId,'status'=>1]
        ]);
        json_success('Empty DSR day deleted successfully.',['date'=>$date,'status'=>0]);
    }
    // Open DSR day for reporting and subsequent operational activity.
    $existing=dsr_day_row($db,$branch,$date);
    if((int)$existing['id']>0){$db->commit();json_success('DSR day already exists.',['date'=>$date,'status'=>(int)$existing['status']]);}
    $s=$db->prepare('INSERT INTO operational_days (branch_id,business_date,status) VALUES (?,?,1)');
    $inserted=false;
    try{$s->execute([$branch,$date]);$inserted=true;}catch(PDOException $e){
        if((string)$e->getCode()!=='23000')throw $e;
    }
    $db->commit();
    if($inserted) audit_log((int)$user['id'],ACTION_POST,[
        'branch_id'=>$branch,'company_id'=>$company,'menu_id'=>(int)$access['menu']['id'],
        'new_data'=>['operation'=>'open_day','date'=>$date]
    ]);
    json_success($inserted?'DSR operational day opened successfully.':'DSR day already exists.',['date'=>$date,'status'=>(int)dsr_day_row($db,$branch,$date)['status']]);
} catch (RuntimeException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    json_error($e->getMessage(),$e->getCode()>=400&&$e->getCode()<600?$e->getCode():422);
} catch(Throwable $e){
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('DSR API: '.get_class($e).': '.$e->getMessage());
    json_error('Unable to load DSR. Check the PHP error log.',500);
}
