<?php
declare(strict_types=1);

// Types and JSON payload (proposed_value):
//   timetable   {day_type, first_departure, last_departure, frequency_min}
//   add_stop    {stop_id, stop_order, minutes_from_start}
//   remove_stop {stop_id}
//   new_route / other {description} - decision only, admin adds it manually
const SUGGESTION_TYPES = ['timetable', 'add_stop', 'remove_stop', 'new_route', 'other'];

function validate_payload(PDO $pdo, string $type, ?int $routeId, array $in): array
{
    if (!in_array($type, SUGGESTION_TYPES, true)) return [null, 'Unknown suggestion type.'];

    if ($type === 'new_route' || $type === 'other') {
        $d = trim((string)($in['description'] ?? ''));
        if (mb_strlen($d) < 5 || mb_strlen($d) > 1000) return [null, 'Description must be 5-1000 characters.'];
        return [['description' => $d], null];
    }

    if (!$routeId || !get_route($pdo, $routeId)) return [null, 'Choose a valid route.'];

    if ($type === 'timetable') {
        $day = (string)($in['day_type'] ?? '');
        $f = (string)($in['first_departure'] ?? '');
        $l = (string)($in['last_departure'] ?? '');
        $q = filter_var($in['frequency_min'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 240]]);
        if (!in_array($day, DAY_TYPES, true)) return [null, 'Choose weekday, saturday or sunday.'];
        if (!valid_time($f) || !valid_time($l)) return [null, 'Times must look like 05:30.'];
        if (time_to_min($f) >= time_to_min($l)) return [null, 'Last departure must be after the first.'];
        if ($q === false) return [null, 'Frequency must be 1-240 minutes.'];
        return [['day_type' => $day, 'first_departure' => $f, 'last_departure' => $l, 'frequency_min' => $q], null];
    }

    $stopId = filter_var($in['stop_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($stopId === false || !get_stop($pdo, $stopId)) return [null, 'Choose a valid stop.'];

    if ($type === 'remove_stop') return [['stop_id' => $stopId], null];

    $ord = filter_var($in['stop_order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
    $min = filter_var($in['minutes_from_start'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000]]);
    if ($ord === false || $min === false) return [null, 'Position (1+) and minutes from the first stop (0+) are required.'];
    return [['stop_id' => $stopId, 'stop_order' => $ord, 'minutes_from_start' => $min], null];
}

function suggestions_last_hour(PDO $pdo, int $userId): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM suggestions WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

function create_suggestion(PDO $pdo, int $userId, string $type, ?int $routeId, array $input): array
{
    if (suggestions_last_hour($pdo, $userId) >= (int)cfg('max_suggestions_per_hour')) {
        return [null, 'Too many suggestions in the last hour. Please try again later.'];
    }
    [$payload, $err] = validate_payload($pdo, $type, $routeId, $input);
    if ($err) return [null, $err];
    $pdo->prepare('INSERT INTO suggestions (user_id, route_id, type, proposed_value) VALUES (?,?,?,?)')
        ->execute([$userId, in_array($type, ['new_route', 'other'], true) ? null : $routeId, $type, json_encode($payload)]);
    return [(int)$pdo->lastInsertId(), null];
}

function my_suggestions(PDO $pdo, int $userId): array
{
    $st = $pdo->prepare('SELECT s.*, r.route_no, r.name AS route_name FROM suggestions s
                         LEFT JOIN routes r ON r.route_id = s.route_id
                         WHERE s.user_id = ? ORDER BY s.created_at DESC, s.suggestion_id DESC');
    $st->execute([$userId]);
    return $st->fetchAll();
}

function pending_suggestions(PDO $pdo): array
{
    return $pdo->query("SELECT s.*, u.name AS user_name, r.route_no, r.name AS route_name
                        FROM suggestions s JOIN users u ON u.user_id = s.user_id
                        LEFT JOIN routes r ON r.route_id = s.route_id
                        WHERE s.status = 'pending' ORDER BY s.created_at, s.suggestion_id")->fetchAll();
}

function describe_proposed(array $s): string
{
    $p = json_decode($s['proposed_value'], true) ?: [];
    switch ($s['type']) {
        case 'timetable':
            return "{$p['day_type']}: first {$p['first_departure']}, last {$p['last_departure']}, every {$p['frequency_min']} min";
        case 'add_stop':
            return "add stop #{$p['stop_id']} at position {$p['stop_order']} ({$p['minutes_from_start']} min from start)";
        case 'remove_stop':
            return "remove stop #{$p['stop_id']} from the route";
        default:
            return (string)($p['description'] ?? '');
    }
}

function describe_current(PDO $pdo, array $s): string
{
    $p = json_decode($s['proposed_value'], true) ?: [];
    if (!$s['route_id']) return '-';
    if ($s['type'] === 'timetable') {
        $st = $pdo->prepare('SELECT * FROM timetables WHERE route_id = ? AND day_type = ?');
        $st->execute([$s['route_id'], $p['day_type'] ?? '']);
        $t = $st->fetch();
        return $t ? "{$p['day_type']}: first " . substr($t['first_departure'], 0, 5) . ', last '
                    . substr($t['last_departure'], 0, 5) . ", every {$t['frequency_min']} min"
                  : 'no timetable stored for that day';
    }
    $names = array_map(fn($r) => $r['stop_order'] . '.' . $r['name'], get_route_stops($pdo, (int)$s['route_id']));
    return 'Stops: ' . implode(' > ', $names);
}

// One transaction: apply change, mark approved, write audit log
function approve_suggestion(PDO $pdo, int $id, int $adminId, string $note = ''): ?string
{
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM suggestions WHERE suggestion_id = ? FOR UPDATE');
        $st->execute([$id]);
        $s = $st->fetch();
        if (!$s || $s['status'] !== 'pending') { $pdo->rollBack(); return 'Suggestion not found or already reviewed.'; }

        $routeId = $s['route_id'] ? (int)$s['route_id'] : null;
        [$p, $err] = validate_payload($pdo, $s['type'], $routeId, json_decode($s['proposed_value'], true) ?: []);
        if ($err) { $pdo->rollBack(); return 'Cannot apply: ' . $err; }

        switch ($s['type']) {
            case 'timetable':
                timetable_save($pdo, $routeId, $p['day_type'], $p['first_departure'], $p['last_departure'], $p['frequency_min'], true);
                audit($pdo, $adminId, 'timetables', $routeId, 'update', "approved suggestion #$id: " . describe_proposed($s));
                break;
            case 'add_stop':
                route_add_stop($pdo, $routeId, $p['stop_id'], $p['stop_order'], $p['minutes_from_start']);
                audit($pdo, $adminId, 'route_stops', $routeId, 'insert', "approved suggestion #$id: " . describe_proposed($s));
                break;
            case 'remove_stop':
                if (!route_remove_stop($pdo, $routeId, $p['stop_id'])) { $pdo->rollBack(); return 'That stop is not on the route.'; }
                audit($pdo, $adminId, 'route_stops', $routeId, 'delete', "approved suggestion #$id: " . describe_proposed($s));
                break;
            default:
                audit($pdo, $adminId, 'suggestions', $id, 'approve', 'manual follow-up: ' . describe_proposed($s));
        }
        if ($routeId) route_mark_verified($pdo, $routeId);

        $pdo->prepare("UPDATE suggestions SET status='approved', admin_note=?, reviewed_by=?, reviewed_at=NOW() WHERE suggestion_id=?")
            ->execute([mb_substr($note, 0, 500) ?: null, $adminId, $id]);
        audit($pdo, $adminId, 'suggestions', $id, 'approve', mb_substr($note, 0, 200));
        $pdo->commit();
        return null;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return 'Could not apply the change (' . ($ex instanceof PDOException ? 'database error' : $ex->getMessage()) . ').';
    }
}

function reject_suggestion(PDO $pdo, int $id, int $adminId, string $note): ?string
{
    if (mb_strlen($note) < 3) return 'Please give a short reason for rejecting.';
    $st = $pdo->prepare("UPDATE suggestions SET status='rejected', admin_note=?, reviewed_by=?, reviewed_at=NOW()
                         WHERE suggestion_id=? AND status='pending'");
    $st->execute([mb_substr($note, 0, 500), $adminId, $id]);
    if ($st->rowCount() === 0) return 'Suggestion not found or already reviewed.';
    audit($pdo, $adminId, 'suggestions', $id, 'reject', mb_substr($note, 0, 200));
    return null;
}
