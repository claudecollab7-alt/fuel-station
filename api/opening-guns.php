<?php
/** Fuel Station ERP | Settings > Set Opening Balance > Guns.
 * Only manages initial gun totaliser baselines on fuel_guns; immutable shift gun_readings untouched.
 * .xlsx / .csv imports are previews, never posted until the user clicks Save.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function ogun_fail(string $message, int $code=422): never { throw new RuntimeException($message,$code); }
function ogun_handle(Throwable $e, string $context): never {
    $code=(int)$e->getCode();
    if ($e instanceof RuntimeException && $code>=400 && $code<500) json_error($e->getMessage(),$code);
    if ($e instanceof PDOException && in_array((string)$e->getCode(),['42S02','42S22'],true))
        json_error('Opening Gun Readings schema is missing. Run sql/36_opening_gun_readings.sql in fuel_station.',409);
    error_log($context.': '.$e->getMessage());
    json_error('Unable to process opening gun readings. See the PHP error log.',500);
}
function ogun_scope(PDO $db, array $user, bool $lock=false): array {
    if ((int)($user['role_type']??0)===2) ogun_fail('A business branch login is required.',403);
    $id=(int)($user['branch_id']??0);if($id<1)ogun_fail('This user is not assigned to a branch.',403);
    $s=$db->prepare('SELECT b.id,b.company_id FROM branches b JOIN companies c ON c.id=b.company_id WHERE b.id=? AND b.status=1 AND c.status=1 LIMIT 1'.($lock?' FOR UPDATE':''));
    $s->execute([$id]);$r=$s->fetch(PDO::FETCH_ASSOC);if(!$r)ogun_fail('This branch or company is inactive.',403);
    return [(int)$r['id'],(int)$r['company_id']];
}
function ogun_date(mixed $date): string {
    if(!is_string($date))ogun_fail('Select the baseline date.');
    $test=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    if(!$test || $test->format('Y-m-d')!==$date || $date<'2000-01-01' || $date>date('Y-m-d')) ogun_fail('Select a valid date not later than today.');
    return $date;
}
function ogun_reading(mixed $value): string {
    if(!is_string($value)&&!is_int($value))ogun_fail('Invalid opening meter reading.');
    $s=trim((string)$value);
    if(!preg_match('/^(?:0|[1-9][0-9]{0,14})(?:\.[0-9]{1,3})?$/D',$s))ogun_fail('Opening reading must be 0 or greater, with up to 3 decimals (maximum 15 whole digits).');
    $parts=explode('.',$s,2);
    return $parts[0].'.'.str_pad($parts[1]??'',3,'0');
}
function ogun_rows(PDO $db, int $branch, int $company): array {
    $q=$db->prepare('SELECT g.id,g.gun_code,f.name AS fuel_name,g.opening_meter_value,g.opening_meter_date
       FROM fuel_guns g JOIN fuel_types f ON f.id=g.fuel_type_id AND f.company_id=?
       WHERE g.branch_id=? AND g.status=1 ORDER BY g.id');
    $q->execute([$company,$branch]);$result=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
        $result[]=['id'=>(int)$r['id'],'ref'=>encryptReference('fuel-gun',(int)$r['id']),
         'name'=>(string)$r['gun_code'],'fuel_name'=>(string)$r['fuel_name'],
         'value'=>$r['opening_meter_value']===null?null:(string)$r['opening_meter_value'],
         'date'=>$r['opening_meter_date']===null?null:(string)$r['opening_meter_date']];
    }
    $p=$db->prepare("SELECT setting_value FROM app_settings WHERE branch_id=? AND setting_key='gun_settings_order_v1' LIMIT 1");
    $p->execute([$branch]);$raw=$p->fetchColumn();
    $order=is_string($raw)?json_decode($raw,true):null;
    if(is_array($order)&&is_array($order['guns']??null)){
        $positions=[];foreach($order['guns'] as $i=>$id)if(is_scalar($id))$positions[(string)$id]=$i;
        $fallback=count($positions);
        usort($result,static fn($a,$b)=>($positions[(string)$a['id']]??($fallback+$a['id']))<=>($positions[(string)$b['id']]??($fallback+$b['id'])));
    }
    return $result;
}
function ogun_revision(array $rows): string {
    return hash('sha256',json_encode(array_map(static fn($r)=>[$r['id'],$r['name'],$r['fuel_name'],$r['value'],$r['date']],$rows),JSON_THROW_ON_ERROR));
}
function ogun_has_history(PDO $db, array $ids): bool {
    if(!$ids)return false;
    $placeholders=implode(',',array_fill(0,count($ids),'?'));
    $q=$db->prepare('SELECT 1 FROM gun_readings r JOIN gun_assignments a ON a.id=r.assignment_id WHERE a.gun_id IN ('.$placeholders.') LIMIT 1');
    $q->execute(array_values($ids));if($q->fetchColumn())return true;
    $q=$db->prepare('SELECT 1 FROM gun_assignments WHERE gun_id IN ('.$placeholders.') AND status=1 AND ended_at IS NULL LIMIT 1');
    $q->execute(array_values($ids));return (bool)$q->fetchColumn();
}
function ogun_import_csv(string $path): array {
    $handle=fopen($path,'rb');if(!$handle)ogun_fail('Unable to read uploaded CSV.');
    try { $rows=[];
        while(($line=fgetcsv($handle,4096,',','"',''))!==false){
            if($line===[]||count($line)===1&&trim((string)$line[0])==='')continue;
            $rows[]=$line;if(count($rows)>501)ogun_fail('Excel import supports up to 500 gun rows.');
        }
        return $rows;
    } finally {fclose($handle);}
}
function ogun_xlsx_xml(ZipArchive $zip, string $path): ?DOMDocument {
    $stat=$zip->statName($path);
    if(!$stat)return null;
    if((int)($stat['size']??0)>5*1024*1024)ogun_fail('Excel sheet is too large.');
    $source=$zip->getFromName($path);if(!is_string($source)||str_contains($source,'<!DOCTYPE')||str_contains($source,'<!ENTITY'))ogun_fail('Invalid or unsafe Excel XML.');
    $dom=new DOMDocument();$prev=libxml_use_internal_errors(true);
    try{if(!$dom->loadXML($source,LIBXML_NONET|LIBXML_COMPACT))ogun_fail('Unable to read Excel XML.');}
    finally{libxml_clear_errors();libxml_use_internal_errors($prev);}
    return $dom;
}
function ogun_import_xlsx(string $path): array {
    if(!class_exists(ZipArchive::class)||!class_exists(DOMDocument::class))ogun_fail('Excel .xlsx import requires PHP Zip and DOM extensions. Use CSV if unavailable.',409);
    $zip=new ZipArchive();if($zip->open($path)!==true)ogun_fail('Unable to open Excel workbook.');
    try{
        $sheet=ogun_xlsx_xml($zip,'xl/worksheets/sheet1.xml');if(!$sheet)ogun_fail('Workbook must contain its first worksheet as sheet1. Use the CSV template otherwise.');
        $shared=[];$strings=ogun_xlsx_xml($zip,'xl/sharedStrings.xml');
        if($strings){$xp=new DOMXPath($strings);
            foreach($xp->query('//*[local-name()="si"]') as $si){
                $text='';foreach($xp->query('.//*[local-name()="t"]',$si) as $t)$text.=$t->textContent;
                $shared[]=$text;if(count($shared)>10000)ogun_fail('Excel shared strings limit exceeded.');
            }
        }
        $out=[];$xp=new DOMXPath($sheet);
        foreach($xp->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row){
            $cells=['',''];
            foreach($xp->query('./*[local-name()="c"]',$row) as $cell){
                $ref=$cell->attributes?->getNamedItem('r')?->nodeValue??'';
                if(!preg_match('/^([A-Z]+)[0-9]+$/',$ref,$match))continue;
                if(!in_array($match[1],['A','B'],true))continue;
                if($xp->query('./*[local-name()="f"]',$cell)->length)ogun_fail('Excel formulas are not allowed. Paste values before importing.');
                $type=$cell->attributes?->getNamedItem('t')?->nodeValue??'';
                $value='';$v=$xp->query('./*[local-name()="v"]',$cell)->item(0);
                if($v)$value=$v->textContent;
                if($type==='s')$value=$shared[(int)$value]??'';
                elseif($type==='inlineStr'){$value='';foreach($xp->query('.//*[local-name()="t"]',$cell) as $t)$value.=$t->textContent;}
                $cells[$match[1]==='A'?0:1]=$value;
            }
            if(trim($cells[0])===''&&trim($cells[1])==='')continue;
            $out[]=$cells;if(count($out)>501)ogun_fail('Excel import supports at most 500 gun rows.');
        }
        return $out;
    } finally {$zip->close();}
}
function ogun_import_preview(PDO $db,int $branch,int $company): array {
    $file=$_FILES['file']??null;
    if(!is_array($file)||($file['error']??null)!==UPLOAD_ERR_OK)ogun_fail('Choose an Excel .xlsx or .csv file to import.');
    if(!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name']))ogun_fail('Invalid uploaded file.');
    if((int)($file['size']??0)<1||(int)$file['size']>2*1024*1024)ogun_fail('Upload an Excel file smaller than 2 MB.');
    $ext=strtolower(pathinfo((string)($file['name']??''),PATHINFO_EXTENSION));
    if(!in_array($ext,['csv','xlsx'],true))ogun_fail('Only .xlsx and .csv imports are supported.');
    $parsed=$ext==='csv'?ogun_import_csv($file['tmp_name']):ogun_import_xlsx($file['tmp_name']);
    if(count($parsed)<2)ogun_fail('Spreadsheet must contain a header and at least one gun reading.');
    $headers=array_map(static fn($v)=>strtolower(trim(preg_replace('/\s+/u',' ',str_replace("\xEF\xBB\xBF",'',(string)$v))??'')),array_slice($parsed[0],0,2));
    if(!in_array($headers[0]??'', ['gun name','gun','gun code'],true) || !in_array($headers[1]??'', ['opening reading','meter reading','reading'],true))
        ogun_fail('Spreadsheet columns must be: Gun Name, Opening Reading. Download the Excel template for the format.');
    $guns=ogun_rows($db,$branch,$company);$lookup=[];
    foreach($guns as $gun)$lookup[mb_strtolower($gun['name'],'UTF-8')]=$gun;
    $mapped=[];
    foreach(array_slice($parsed,1) as $i=>$line){
        $name=trim((string)($line[0]??''));$raw=trim((string)($line[1]??''));
        if($name==='')ogun_fail('Gun name missing on spreadsheet row '.($i+2).'.');
        $key=mb_strtolower($name,'UTF-8');
        if(!isset($lookup[$key]))ogun_fail('Gun "'.$name.'" on row '.($i+2).' is not an active gun in this branch.');
        if(isset($mapped[$key]))ogun_fail('Duplicate gun on row '.($i+2).': '.$name);
        $mapped[$key]=['ref'=>$lookup[$key]['ref'],'name'=>$lookup[$key]['name'],'reading'=>ogun_reading($raw)];
    }
    if(!$mapped)ogun_fail('No valid opening readings found in the file.');
    return array_values($mapped);
}

/** Download a true Excel workbook with the current branch's gun names.
 * The workbook is a blank/prefilled template: downloading never posts a reading.
 * Reuses the existing PHP Zip extension required by the XLSX importer.
 */
function ogun_excel_template(array $guns): never {
    if(!class_exists(ZipArchive::class))ogun_fail('Excel export requires the PHP Zip extension. Enable php_zip.',409);
    if(!$guns)ogun_fail('No active guns are available for Excel export.',409);
    if(count($guns)>500)ogun_fail('Excel export supports at most 500 active guns.',409);
    $escape=static fn(string $value):string=>htmlspecialchars($value, ENT_XML1|ENT_QUOTES, 'UTF-8');
    $xml='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        .'<cols><col min="1" max="1" width="27" customWidth="1"/><col min="2" max="2" width="24" customWidth="1"/></cols>'
        .'<sheetData><row r="1" ht="28" customHeight="1">'
        .'<c r="A1" s="1" t="inlineStr"><is><t>Gun Name</t></is></c>'
        .'<c r="B1" s="1" t="inlineStr"><is><t>Opening Reading</t></is></c></row>';
    foreach($guns as $index=>$gun){
        $row=$index+2;
        $name=$escape((string)$gun['name']);
        $reading=$gun['value'];
        $numeric=$reading===null?'':('<v>'.(string)$reading.'</v>');
        $xml.='<row r="'.$row.'"><c r="A'.$row.'" s="2" t="inlineStr"><is><t>'.$name.'</t></is></c>'
             .'<c r="B'.$row.'" s="3" t="n">'.$numeric.'</c></row>';
    }
    $xml.='</sheetData><autoFilter ref="A1:B'.(count($guns)+1).'"/></worksheet>';
    $styles='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        .'<numFmts count="1"><numFmt numFmtId="164" formatCode="0.000"/></numFmts>'
        .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
        .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2665E9"/><bgColor indexed="64"/></patternFill></fill></fills>'
        .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFE0E6EF"/></left><right style="thin"><color rgb="FFE0E6EF"/></right><top style="thin"><color rgb="FFE0E6EF"/></top><bottom style="thin"><color rgb="FFE0E6EF"/></bottom><diagonal/></border></borders>'
        .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        .'<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFill="1" applyFont="1" applyBorder="1"/>'
        .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
        .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/></cellXfs>'
        .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $files=[
     '[Content_Types].xml'=>'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
       .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
       .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
       .'<Default Extension="xml" ContentType="application/xml"/>'
       .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
       .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
       .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
     '_rels/.rels'=>'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
       .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
       .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
     'xl/workbook.xml'=>'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
       .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
       .'<sheets><sheet name="Gun Opening Readings" sheetId="1" r:id="rId1"/></sheets></workbook>',
     'xl/_rels/workbook.xml.rels'=>'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
       .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
       .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
       .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
     'xl/worksheets/sheet1.xml'=>$xml,
     'xl/styles.xml'=>$styles
    ];
    $path=tempnam(sys_get_temp_dir(),'gun-opening-xlsx-');
    if(!$path)ogun_fail('Cannot create temporary Excel export.',500);
    try{
        $zip=new ZipArchive();
        if($zip->open($path,ZipArchive::OVERWRITE|ZipArchive::CREATE)!==true)ogun_fail('Unable to create Excel template.',500);
        foreach($files as $name=>$content){if(!$zip->addFromString($name,$content)){ $zip->close(); ogun_fail('Unable to assemble Excel template.',500); }}
        if(!$zip->close())ogun_fail('Unable to finish Excel template.',500);
        $length=filesize($path);
        while(ob_get_level()>0)ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="gun-opening-readings-'.date('Y-m-d').'.xlsx"');
        header('Content-Length: '.(string)$length);
        header('Cache-Control: private, no-store');
        readfile($path);
    }finally{ @unlink($path); }
    exit;
}

$method=request_method();
if($method==='GET'){
    if((string)($_GET['operation']??'')==='download_template'){
        $access=require_permission('opening-guns.php',ACTION_UPDATE);
        try{$db=db();[$branch,$company]=ogun_scope($db,$access['user']);ogun_excel_template(ogun_rows($db,$branch,$company));}
        catch(Throwable $e){ogun_handle($e,'Opening Guns Excel download');}
    }
    $access=require_permission('opening-guns.php',ACTION_VIEW);
    try{
        $db=db();[$branch,$company]=ogun_scope($db,$access['user']);$rows=ogun_rows($db,$branch,$company);
        json_success('Gun opening readings loaded.',[
         'guns'=>$rows,'revision'=>ogun_revision($rows),'today'=>date('Y-m-d'),
         'suggested_date'=>date('Y-m-d',strtotime('-1 day')),
         'allowed_actions'=>array_values(array_map('intval',$access['actions']))]);
    }catch(Throwable $e){ogun_handle($e,'Opening Guns GET');}
}
if($method!=='POST')json_error('Method not allowed.',405);
$access=require_permission('opening-guns.php',ACTION_UPDATE);
$data=request_data();$operation=(string)($data['operation']??'');
if($operation==='import_preview'){
    try{$db=db();[$branch,$company]=ogun_scope($db,$access['user']);$rows=ogun_import_preview($db,$branch,$company);
        json_success(count($rows).' opening reading(s) imported for review. Click Save to apply.', ['rows'=>$rows]);
    }catch(Throwable $e){ogun_handle($e,'Opening Guns import');}
}
if($operation!=='save')json_error('Unknown opening-guns operation.',422);
if(!is_array($data['guns']??null)||count($data['guns'])>500)json_error('Invalid gun rows.',422);
if(!is_string($data['revision']??null)||!preg_match('/^[a-f0-9]{64}$/D',$data['revision']))json_error('Refresh the gun readings before saving.',409);
$clear=$data['clear_all']??false;
if(!is_bool($clear))json_error('Invalid Delete All option.',422);
if($clear && ($data['confirmation']??'')!=='DELETE OPENING READINGS')json_error('Confirm the opening baseline reset explicitly.',422);
if(!$clear){try{$date=ogun_date($data['date']??null);}catch(Throwable $e){ogun_handle($e,'Opening Guns date');}}
$db=db();
try{
    $db->beginTransaction();[$branch,$company]=ogun_scope($db,$access['user'],true);
    day_lock_guard_range($db,$branch,'2000-01-01','9999-12-31','Changing opening balances while a day is locked');
    $current=ogun_rows($db,$branch,$company);
    if(!hash_equals(ogun_revision($current),(string)$data['revision']))ogun_fail('Gun names or saved opening readings changed. Refresh and try again.',409);
    if(!$current)ogun_fail('No active guns are available.',409);
    $ids=[];foreach($current as $row)$ids[$row['id']]=$row;
    if(!$clear && count($current)!==count($data['guns']))ogun_fail('The gun list changed. Refresh and retry.',409);
    $changes=[];
    if($clear){
        foreach($current as $r)if($r['value']!==null || $r['date']!==null)$changes[$r['id']]=['from'=>[$r['value'],$r['date']],'to'=>[null,null]];
    }else{
        $seen=[];
        foreach($data['guns'] as $item){
            if(!is_array($item))ogun_fail('Invalid gun row.');
            try{$id=decryptReference((string)($item['ref']??''),'fuel-gun');}catch(Throwable $e){ogun_fail('Invalid gun reference.',422);}
            if(!isset($ids[$id])||isset($seen[$id]))ogun_fail('Gun is duplicated, missing or belongs to another branch.',409);
            $seen[$id]=true;$value=$item['reading']??null;
            if(!is_string($value) && !is_int($value))ogun_fail('Invalid reading entry.');
            if(trim((string)$value)==='')continue; // Blank = preserve existing.
            $reading=ogun_reading($value);$prior=$ids[$id];
            if($reading!==$prior['value'] || $date!==$prior['date'])
                $changes[$id]=['from'=>[$prior['value'],$prior['date']],'to'=>[$reading,$date]];
        }
    }
    if(!$changes){$db->commit();json_success('No opening readings changed.',['updated'=>0]);}
    if(ogun_has_history($db,array_keys($changes)))ogun_fail('Cannot change a gun baseline while it has actual duty readings or an active shift assignment. Resolve the shift and reconcile historical readings first.',409);
    $save=$db->prepare('UPDATE fuel_guns SET opening_meter_value=?,opening_meter_date=? WHERE branch_id=? AND id=? AND status=1');
    foreach($changes as $id=>$change)$save->execute([$change['to'][0],$change['to'][1],$branch,$id]);
    audit_log((int)$access['user']['id'],ACTION_UPDATE,[
      'company_id'=>$company,'branch_id'=>$branch,'menu_id'=>(int)$access['menu']['id'],
      'old_data'=>['gun_opening_baselines'=>array_map(static fn($id,$c)=>['gun_id'=>$id,'value'=>$c['from'][0],'date'=>$c['from'][1]],array_keys($changes),array_values($changes))],
      'new_data'=>['operation'=>$clear?'clear_all':'save','gun_opening_baselines'=>array_map(static fn($id,$c)=>['gun_id'=>$id,'value'=>$c['to'][0],'date'=>$c['to'][1]],array_keys($changes),array_values($changes))]
    ]);
    $db->commit();json_success($clear?'Initial gun baselines cleared.':count($changes).' opening gun reading(s) saved.', ['updated'=>count($changes)]);
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();ogun_handle($e,'Opening Guns save');}
