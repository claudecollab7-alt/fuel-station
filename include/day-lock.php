<?php
/** Fuel Station ERP | one shared "is this business day locked?" rule used by every page that saves data. */
declare(strict_types=1);

/** Day row for a branch and date, or null when that date has no operational day. */
function day_lock_row(PDO $db, int $branch, string $date): ?array
{
    $s = $db->prepare('SELECT od.id, od.business_date, od.status,
        (SELECT COUNT(*) FROM day_closings dc WHERE dc.operational_day_id=od.id AND dc.status=1) AS closings
        FROM operational_days od WHERE od.branch_id=? AND od.business_date=? LIMIT 1');
    $s->execute([$branch, substr($date, 0, 10)]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

function day_lock_row_is_locked(?array $row): bool
{
    return $row !== null && ((int)$row['status'] !== 1 || (int)$row['closings'] > 0);
}

function day_lock_is_locked(PDO $db, int $branch, ?string $date): bool
{
    if ($date === null || $date === '') return false;
    return day_lock_row_is_locked(day_lock_row($db, $branch, $date));
}

/** Stops the request with a clear message when the business date is locked. */
function day_lock_guard(PDO $db, int $branch, ?string $date, string $what = 'This change'): void
{
    if (day_lock_is_locked($db, $branch, $date)) {
        json_error($what . ' is not allowed: the DSR for ' . substr((string)$date, 0, 10) . ' is locked. Unlock DSR first.', 409);
    }
}

/** Same rule for a day id (for records that only know operational_day_id). */
function day_lock_guard_day(PDO $db, int $dayId, string $what = 'This change'): void
{
    $s = $db->prepare('SELECT od.business_date, od.status,
        (SELECT COUNT(*) FROM day_closings dc WHERE dc.operational_day_id=od.id AND dc.status=1) AS closings
        FROM operational_days od WHERE od.id=? LIMIT 1');
    $s->execute([$dayId]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    if ($r && day_lock_row_is_locked($r)) {
        json_error($what . ' is not allowed: the DSR for ' . $r['business_date'] . ' is locked. Unlock DSR first.', 409);
    }
}

/** Blocks when any locked day lies between two dates (inclusive). */
function day_lock_guard_range(PDO $db, int $branch, string $from, string $to, string $what = 'This change'): void
{
    $s = $db->prepare('SELECT od.business_date FROM operational_days od
        WHERE od.branch_id=? AND od.business_date BETWEEN ? AND ?
          AND (od.status<>1 OR EXISTS(SELECT 1 FROM day_closings dc WHERE dc.operational_day_id=od.id AND dc.status=1))
        ORDER BY od.business_date LIMIT 1');
    $s->execute([$branch, substr($from, 0, 10), substr($to, 0, 10)]);
    $d = $s->fetchColumn();
    if ($d !== false) {
        json_error($what . ' is not allowed: the DSR for ' . $d . ' is locked. Unlock DSR first.', 409);
    }
}
