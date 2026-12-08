<?php
declare(strict_types=1);

function route_add_stop(PDO $pdo, int $routeId, int $stopId, int $pos, int $minutes): int
{
    $max = (int)$pdo->query('SELECT COALESCE(MAX(stop_order),0) FROM route_stops WHERE route_id = ' . $routeId)->fetchColumn();
    $pos = max(1, min($pos, $max + 1));

    // ORDER BY DESC avoids primary-key collisions while shifting
    $pdo->prepare('UPDATE route_stops SET stop_order = stop_order + 1
                   WHERE route_id = ? AND stop_order >= ? ORDER BY stop_order DESC')->execute([$routeId, $pos]);
    $pdo->prepare('INSERT INTO route_stops (route_id, stop_order, stop_id, minutes_from_start) VALUES (?,?,?,?)')
        ->execute([$routeId, $pos, $stopId, $minutes]);
    return $pos;
}

function route_remove_stop(PDO $pdo, int $routeId, int $stopId): bool
{
    $st = $pdo->prepare('SELECT stop_order FROM route_stops WHERE route_id = ? AND stop_id = ?');
    $st->execute([$routeId, $stopId]);
    $order = $st->fetchColumn();
    if ($order === false) return false;
    $pdo->prepare('DELETE FROM route_stops WHERE route_id = ? AND stop_id = ?')->execute([$routeId, $stopId]);
    // Close the gap after removing
    $pdo->prepare('UPDATE route_stops SET stop_order = stop_order - 1
                   WHERE route_id = ? AND stop_order > ? ORDER BY stop_order ASC')->execute([$routeId, (int)$order]);
    return true;
}

function timetable_save(PDO $pdo, int $routeId, string $day, string $first, string $last, int $freq, bool $approx = true): void
{
    $pdo->prepare('INSERT INTO timetables (route_id, day_type, first_departure, last_departure, frequency_min, is_approx)
                   VALUES (?,?,?,?,?,?)
                   ON DUPLICATE KEY UPDATE first_departure = VALUES(first_departure),
                       last_departure = VALUES(last_departure), frequency_min = VALUES(frequency_min),
                       is_approx = VALUES(is_approx)')
        ->execute([$routeId, $day, $first . ':00', $last . ':00', $freq, $approx ? 1 : 0]);
}

function route_mark_verified(PDO $pdo, int $routeId): void
{
    $pdo->prepare('UPDATE routes SET last_verified = CURDATE() WHERE route_id = ?')->execute([$routeId]);
}
