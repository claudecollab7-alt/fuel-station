<?php
/** One employee_attendance table: record_kind=1 punch sessions; record_kind=2 manual daily attendance. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/include/bootstrap.php';

function at_date($raw, string $label, bool $allowFuture = false): string
{
    $date = trim((string)$raw);
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) json_error('Select a valid ' . $label . '.', 422);
    if (!$allowFuture && $date > date('Y-m-d')) json_error('Future attendance dates are not allowed.', 422);
    return $date;
}
function at_branch(array $user, $requested): ?int
{
    // Attendance Management is strictly a tenant-business module.
    // Never accept a browser-supplied branch ID or allow a platform role.
    if ((int)($user['role_type'] ?? 0) === 2) {
        json_error('Attendance Management is for business users only. Platform users should use Employees / Users.', 403);
    }
    return positive_id($user['branch_id'] ?? null, 'branch_id');
}
function at_verify_branch(int $id): array
{
    $q=db()->prepare('SELECT b.id,b.company_id,b.branch_name,c.company_name FROM branches b INNER JOIN companies c ON c.id=b.company_id WHERE b.id=:id AND b.status=1 AND c.status=1 LIMIT 1');
    $q->execute([':id'=>$id]);
    $branch=$q->fetch(PDO::FETCH_ASSOC);
    if (!$branch) json_error('Selected branch is invalid or inactive.',422);
    return $branch;
}
function at_staff_types(): array
{
    return [1=>'Manager',2=>'Supervisor',3=>'Cashier',4=>'Attender',5=>'Other Staff',6=>'Auditor'];
}
function at_staff($raw): int
{
    $staff=filter_var($raw, FILTER_VALIDATE_INT);
    if ($staff===false || !isset(at_staff_types()[(int)$staff])) json_error('Select a valid employee category.',422);
    return (int)$staff;
}
/** 0 = All Staff, otherwise the numeric designation. Never accepts arbitrary values. */
function at_staff_filter($raw): int
{
    if ($raw === '' || $raw === null || (string)$raw === '0') return 0;
    return at_staff($raw);
}
function at_photo($raw): string
{
    $items=json_decode((string)$raw,true);
    if (!is_array($items)) return '';
    foreach ($items as $item) {
        if (!is_array($item)) continue;
        $path=(string)($item['path']??'');
        if (preg_match('~^uploads/employees/[a-f0-9]{32}\.(?:png|jpg|jpeg|webp|gif)$~iD',$path)) return $path;
    }
    return '';
}
function at_ref($id): string {return encryptReference('employee',(int)$id);}
function at_employee_id($ref): int
{
    try { return decryptReference((string)$ref,'employee'); }
    catch (Throwable $e) { json_error('Invalid employee reference.',422); }
}
function at_summary(array $rows): array
{
    $counts=['marked'=>0,'present'=>0,'absent'=>0,'full_day'=>0,'half_day'=>0,'not_marked'=>0];
    foreach ($rows as $r) {
        if (!isset($r['attendance_status']) || $r['attendance_status']===null) { $counts['not_marked']++; continue; }
        $counts['marked']++;
        if ((int)$r['attendance_status']===1) {
            $counts['present']++;
            if ((int)$r['day_fraction']===2) $counts['half_day']++;
            else $counts['full_day']++;
        } else $counts['absent']++;
    }
    return $counts;
}

$method=request_method();
if ($method==='GET') {
    $access=require_permission('attendance.php',ACTION_VIEW);
    $user=$access['user'];
    $view=(string)($_GET['view']??'day');
    if (!in_array($view,['day','report'],true)) json_error('Unsupported attendance view.',422);
    $selected=at_branch($user,$_GET['branch_id']??'');
    // Only the current authenticated tenant branch may be accessed.
    $q=db()->prepare('SELECT b.id,b.branch_name,c.company_name FROM branches b INNER JOIN companies c ON c.id=b.company_id WHERE b.id=:id AND b.status=1 AND c.status=1');
    $q->execute([':id'=>$selected]);
    $branches=$q->fetchAll(PDO::FETCH_ASSOC);
    $common=['role_type'=>(int)$user['role_type'],'branch_id'=>$selected,'branches'=>$branches,
        'staff_types'=>at_staff_types(),'allowed_actions'=>$access['actions'],'today'=>date('Y-m-d')];
    if (!$selected) json_success('Select a branch to view attendance.', $common+['rows'=>[],'staff_counts'=>[],'summary'=>at_summary([])]);
    at_verify_branch($selected);
    if ($view==='day') {
        $date=at_date($_GET['date']??date('Y-m-d'),'attendance date');
        $staff=at_staff_filter($_GET['staff_type']??0);
        $q=db()->prepare('SELECT e.staff_type,COUNT(*) AS cnt FROM employees e WHERE e.branch_id=:branch AND e.status=1 AND (e.joining_date IS NULL OR e.joining_date<=:date) GROUP BY e.staff_type');
        $q->execute([':branch'=>$selected,':date'=>$date]);
        $staffCounts=[]; foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r) $staffCounts[(int)$r['staff_type']]=(int)$r['cnt'];
        $sql='SELECT e.id,e.employee_code,e.name,e.staff_type,e.media_files,e.status AS employee_status,
                a.attendance_status,a.day_fraction,a.notes
            FROM employees e LEFT JOIN employee_attendance a ON a.employee_id=e.id AND a.branch_id=e.branch_id AND a.record_kind=2 AND a.attendance_date=:day
            WHERE e.branch_id=:branch
                AND (e.status=1 OR a.id IS NOT NULL)
                AND (e.joining_date IS NULL OR e.joining_date<=:joined)';
        $params=[':day'=>$date,':branch'=>$selected,':joined'=>$date];
        if ($staff!==0) {
            $sql.=' AND e.staff_type=:staff';
            $params[':staff']=$staff;
        }
        $sql.=' ORDER BY e.staff_type ASC,e.name ASC,e.id ASC';
        $stmt=db()->prepare($sql);
        $stmt->execute($params);
        $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['ref']=at_ref($r['id']); unset($r['id']);
            $r['photo']=at_photo($r['media_files']); unset($r['media_files']);
            $r['staff_type']=(int)$r['staff_type'];
            $r['employee_status']=(int)$r['employee_status'];
            $r['attendance_status']=$r['attendance_status']===null?null:(int)$r['attendance_status'];
            $r['day_fraction']=$r['day_fraction']===null?1:(int)$r['day_fraction'];
            $r['notes']=(string)($r['notes']??'');
        } unset($r);
        json_success('Attendance loaded.',$common+['date'=>$date,'staff_type'=>$staff,'rows'=>$rows,'staff_counts'=>$staffCounts,'summary'=>at_summary($rows)]);
    }
    $from=at_date($_GET['from']??date('Y-m-01'),'report start date');
    $to=at_date($_GET['to']??date('Y-m-d'),'report end date');
    if ($from>$to) json_error('Report start date must not exceed end date.',422);
    if ((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>92) json_error('Select a report period of 93 days or fewer.',422);
    $staffRaw=(string)($_GET['staff_type']??'');
    $params=[':branch'=>$selected,':branch_record'=>$selected,':from'=>$from,':to'=>$to];
    $sql='SELECT a.id,a.attendance_date,a.attendance_status,a.day_fraction,a.notes,a.updated_at,
                 e.employee_code,e.name,e.staff_type,e.media_files
          FROM employee_attendance a INNER JOIN employees e ON e.id=a.employee_id
          WHERE e.branch_id=:branch AND a.branch_id=:branch_record AND a.record_kind=2 AND a.attendance_date BETWEEN :from AND :to';
    if ($staffRaw!=='') {$sql.=' AND e.staff_type=:staff'; $params[':staff']=at_staff($staffRaw);}
    $sql.=' ORDER BY a.attendance_date DESC,e.staff_type ASC,e.name ASC,a.id DESC LIMIT 5001';
    $q=db()->prepare($sql); $q->execute($params); $rows=$q->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows)>5000) json_error('More than 5,000 records match. Choose a shorter date range.',422);
    foreach ($rows as &$r) {
        unset($r['id'],$r['media_files']);
        $r['staff_type']=(int)$r['staff_type'];
        $r['attendance_status']=(int)$r['attendance_status'];
        $r['day_fraction']=(int)$r['day_fraction'];
        $r['notes']=(string)($r['notes']??'');
    } unset($r);
    json_success('Attendance report loaded.',$common+['from'=>$from,'to'=>$to,'rows'=>$rows,'summary'=>at_summary($rows)]);
}

if ($method==='POST') {
    $access=require_permission('attendance.php',ACTION_VIEW);
    $user=$access['user']; $allowed=array_map('intval',$access['actions']);
    $data=request_data();
    if (!is_array($data)) json_error('Invalid request body.',422);
    $selected=at_branch($user,$data['branch_id']??'');
    if (!$selected) json_error('Select a branch.',422);
    $branch=at_verify_branch($selected);
    $date=at_date($data['date']??'','attendance date');
    $staff=at_staff_filter($data['staff_type']??0);
    day_lock_guard(db(),(int)$selected,$date,'Saving attendance');
    $rows=$data['rows']??null;
    if (!is_array($rows)||count($rows)<1||count($rows)>300) json_error('Select 1 to 300 employees to save.',422);
    $pdo=db();$pdo->beginTransaction();
    try {
        $checkSql='SELECT e.id, a.id AS attendance_id FROM employees e
            LEFT JOIN employee_attendance a ON a.employee_id=e.id AND a.branch_id=e.branch_id AND a.record_kind=2 AND a.attendance_date=:attendance_date
            WHERE e.id=:employee AND e.branch_id=:branch
              AND (e.status=1 OR a.id IS NOT NULL)
              AND (e.joining_date IS NULL OR e.joining_date<=:joined)';
        if ($staff!==0) $checkSql.=' AND e.staff_type=:staff';
        $checkSql.=' LIMIT 1 FOR UPDATE';
        $exists=$pdo->prepare($checkSql);
        $insert=$pdo->prepare('INSERT INTO employee_attendance
            (employee_id,branch_id,record_kind,attendance_date,attendance_status,day_fraction,notes,marked_by,updated_by)
            VALUES (:employee,:branch,2,:day,:status,:fraction,:notes,:by,:updated_by)');
        $update=$pdo->prepare('UPDATE employee_attendance SET attendance_status=:status,day_fraction=:fraction,
            notes=:notes,updated_by=:by,updated_at=NOW() WHERE id=:id AND branch_id=:branch AND record_kind=2');
        $count=0;$created=0;$updated=0;$seen=[];
        foreach($rows as $item) {
            if (!is_array($item)) json_error('Invalid attendance row.',422);
            $employee=at_employee_id($item['ref']??'');
            if (isset($seen[$employee])) json_error('Employee appears twice in the attendance request.',422);
            $seen[$employee]=true;
            $rawStatus=$item['attendance_status']??null;
            if (!in_array((string)$rawStatus,['0','1'],true)) json_error('Select Present or Absent for every saved employee.',422);
            $status=(int)$rawStatus;
            $fraction=(int)($item['day_fraction']??1);
            if (!in_array($fraction,[1,2],true)) json_error('Select Full Day or Half Day.',422);
            if ($status===0) $fraction=1;
            $notes=trim((string)($item['notes']??''));
            if (mb_strlen($notes)>255) json_error('Notes must be 255 characters or fewer.',422);
            $checkParams=[':attendance_date'=>$date,':employee'=>$employee,':branch'=>$selected,':joined'=>$date];
            if ($staff!==0) $checkParams[':staff']=$staff;
            $exists->execute($checkParams);
            $found=$exists->fetch(PDO::FETCH_ASSOC);
            if (!$found) json_error('An employee is inactive, belongs to another category/branch, or did not join by this date.',422);
            if ($found['attendance_id']===null) {
                if (!in_array(ACTION_CREATE,$allowed,true)) json_error('You do not have permission to mark new attendance.',403);
                $insert->execute([':employee'=>$employee,':branch'=>$selected,':day'=>$date,':status'=>$status,':fraction'=>$fraction,
                    ':notes'=>$notes===''?null:$notes,':by'=>(int)$user['id'],':updated_by'=>(int)$user['id']]);
                $created++;
            } else {
                if (!in_array(ACTION_UPDATE,$allowed,true)) json_error('You do not have permission to update recorded attendance.',403);
                $update->execute([':status'=>$status,':fraction'=>$fraction,':notes'=>$notes===''?null:$notes,
                    ':by'=>(int)$user['id'],':id'=>(int)$found['attendance_id'],':branch'=>$selected]);
                $updated++;
            }
            $count++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    audit_log((int)$user['id'],$created>0?ACTION_CREATE:ACTION_UPDATE,[
        'company_id'=>(int)$branch['company_id'],'branch_id'=>$selected,'menu_id'=>(int)$access['menu']['id'],
        'new_data'=>['date'=>$date,'staff_type'=>$staff,'count'=>$count,'created'=>$created,'updated'=>$updated]
    ]);
    json_success('Attendance saved successfully.',['saved'=>$count,'created'=>$created,'updated'=>$updated]);
}
json_error('Unsupported attendance request.',405);
