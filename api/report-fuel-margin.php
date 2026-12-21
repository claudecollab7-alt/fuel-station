<?php
/** Read-only Fuel Margins Report. Estimates use the current branch margin per litre. */
declare(strict_types=1);
require_once dirname(__DIR__).'/include/bootstrap.php';

const FM_ROUTE = 'report-fuel-margin.php';
function fm_fail(string $message,int $status=422): never { throw new RuntimeException($message,$status); }
function fm_date(mixed $value,string $label): string {
    $d=is_string($value)?DateTimeImmutable::createFromFormat('!Y-m-d',$value):false;
    if(!$d || $d->format('Y-m-d')!==$value || $value<'2000-01-01') fm_fail('Select a valid '.$label.'.');
    return $value;
}
function fm_rows(PDO $db,string $sql,array $args): array {
    $q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);
}
try {
    if(request_method()!=='POST') fm_fail('Use POST with JSON report filters.',405);
    $access=require_permission(FM_ROUTE,ACTION_VIEW);
    $user=$access['user'];
    // Same access policy as Fuel Sales and Gun Sales reports.
    if((int)($user['role_type']??0)!==1 || strcasecmp((string)($user['role_name']??''),'Premium')!==0 ||
        ($user['role_company_id']??null)!==null || (int)($user['branch_plan_role_id']??0)!==(int)$user['role_id'])
        fm_fail('Fuel Margins is available only to an authorized Premium branch login.',403);
    $branch=(int)($user['branch_id']??0);$company=(int)($user['company_id']??0);$db=db();
    if(!$branch || !$company || !fm_rows($db,'SELECT b.id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.company_id=? AND b.status=1 AND c.status=1',[$branch,$company]))
        fm_fail('Your active business and branch could not be verified.',403);
    $input=request_data();
    if(isset($input['export_action'])) {
        $a=filter_var($input['export_action'],FILTER_VALIDATE_INT);
        if(!in_array($a,[5,6,7,8,9],true)) fm_fail('Invalid export action.');
        require_permission(FM_ROUTE,$a); json_success('Export permission verified.');exit;
    }
    $from=fm_date($input['from']??null,'Start Date');$to=fm_date($input['to']??null,'End Date');
    $today=(new DateTimeImmutable('now'))->format('Y-m-d');
    if($from>$to || $to>$today) fm_fail('Select a valid date range ending no later than today.');
    if((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>365) fm_fail('Select up to 366 days.');
    $args=[$branch,$from,$to];$db->beginTransaction();

    $setting=fm_rows($db,'SELECT setting_value,updated_at FROM app_settings WHERE branch_id=? AND setting_key=? LIMIT 1',[$branch,'bunk_fuel_margins_v1']);
    $config=$setting?json_decode($setting[0]['setting_value'],true,512,JSON_THROW_ON_ERROR):[];
    $rates=$config['amounts']??[];
    if(!is_array($rates)) fm_fail('Fuel margin configuration is invalid. Review Margin/Benefit Setup.',409);
    $snap=fm_rows($db,'SELECT es.id AS shift_id,c.closing_json FROM cashier_shift_closings c JOIN employee_shifts es ON es.id=c.shift_id JOIN operational_days od ON od.id=es.operational_day_id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2 ORDER BY od.business_date,es.id',$args);
    $assign=fm_rows($db,'SELECT ga.id,ga.employee_shift_id,g.fuel_type_id,f.name AS fuel FROM gun_assignments ga JOIN employee_shifts es ON es.id=ga.employee_shift_id JOIN operational_days od ON od.id=es.operational_day_id JOIN cashier_shift_closings c ON c.shift_id=es.id JOIN fuel_guns g ON g.id=ga.gun_id AND g.branch_id=od.branch_id JOIN fuel_types f ON f.id=g.fuel_type_id AND f.company_id=? WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND c.status=2 AND es.status=2',array_merge([$company],$args));
    $map=array_column($assign,null,'id');$seen=[];$group=[];
    foreach($snap as $s) {
        $j=json_decode($s['closing_json'],true,512,JSON_THROW_ON_ERROR);
        $fuel=$j['summary']['fuel']['rows']??null;
        if(!is_array($fuel)) fm_fail('A finalized duty has missing fuel sales details. Review Duty History.',409);
        foreach($fuel as $r) {
            $id=$r['assignment_id']??null;
            if(!is_int($id)&&!is_string($id)) fm_fail('A finalized duty has an invalid assignment.',409);
            $g=$map[$id]??null;
            if(!$g || (int)$g['employee_shift_id']!==(int)$s['shift_id'] || isset($seen[$id]))
                fm_fail('A finalized duty has inconsistent gun assignments. Review Duty History.',409);
            $seen[$id]=true;
            if(!isset($r['fuel']) || (string)$r['fuel']!==(string)$g['fuel'])
                fm_fail('A historical fuel name differs from the current gun mapping. Review Duty History before estimating margins.',409);
            if(!is_numeric($r['litres']??null) || !is_numeric($r['amount']??null) ||
               !is_finite((float)$r['litres']) || !is_finite((float)$r['amount']) ||
               (float)$r['litres']<0 || (float)$r['amount']<0 || !empty($r['warning']))
                fm_fail('A finalized duty contains incomplete or invalid net sales. Review Duty History.',409);
            $fid=(int)$g['fuel_type_id'];
            if(!isset($group[$fid])) $group[$fid]=['fuel_id'=>$fid,'fuel'=>$g['fuel'],'litres'=>0.0,'sales'=>0.0];
            // Saved finalized net litres already exclude testing. Do not deduct credit sales again.
            $group[$fid]['litres']+=round((float)$r['litres'],3);
            $group[$fid]['sales']+=round((float)$r['amount'],2);
        }
    }
    // Missing snapshot assignments can otherwise understate sales.
    if(count($seen)!==count($map)) fm_fail('Some finalized gun assignments lack net sales details. Review Duty History.',409);
    $out=[];$missing=0;
    foreach($group as $fid=>$r) {
        $r['litres']=round($r['litres'],3);$r['sales']=round($r['sales'],2);
        $rate=$rates[(string)$fid]??null;
        $valid=(is_string($rate)||is_int($rate)) && preg_match('/^(?:0|[1-9][0-9]{0,5})(?:\.[0-9]{1,4})?$/D',(string)$rate);
        $r['rate']=$valid?(float)$rate:null;
        $r['amount']=$valid?round($r['litres']*$r['rate'],2):($r['litres']==0.0?0.0:null);
        if($r['amount']===null) $missing++;
        $out[]=$r;
    }
    usort($out,static fn($a,$b)=>strcasecmp($a['fuel'],$b['fuel'])?:($a['fuel_id']<=>$b['fuel_id']));
    foreach($out as $i=>&$row) $row['sl']=$i+1;unset($row);
    $pending=fm_rows($db,'SELECT COUNT(*) n FROM employee_shifts es JOIN operational_days od ON od.id=es.operational_day_id LEFT JOIN cashier_shift_closings c ON c.shift_id=es.id WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ? AND (c.status IS NULL OR c.status<>2 OR es.status<>2)',$args);
    $db->commit();
    json_success('Fuel margins loaded.',[
        'rows'=>$out,'missing_margins'=>$missing,'pending_duties'=>(int)($pending[0]['n']??0),
        'margin_updated_at'=>$setting[0]['updated_at']??null,
        'allowed_actions'=>array_map('intval',$access['actions'])
    ]);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction()) $db->rollBack();
    if($e instanceof RuntimeException && $e->getCode()>=400 && $e->getCode()<500) json_error($e->getMessage(),(int)$e->getCode());
    error_log('Fuel Margins: '.$e->getMessage());json_error('Unable to load Fuel Margins. Check the PHP error log.',500);
}
