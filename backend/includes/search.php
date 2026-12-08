<?php
declare(strict_types=1);

function search_routes(PDO $pdo, int $origin, int $dest, ?DateTimeImmutable $now = null): array
{
    if ($origin === $dest) return [];
    $now = $now ?? new DateTimeImmutable('now');

    // Self-join: both stops on one route, origin before destination (gives direction)
    $st = $pdo->prepare(
        "SELECT r.route_id, r.route_no, r.name, r.last_verified, o.type AS operator,
                a.minutes_from_start AS origin_offset,
                (b.minutes_from_start - a.minutes_from_start) AS est_minutes
         FROM route_stops a
         JOIN route_stops b ON a.route_id = b.route_id AND a.stop_order < b.stop_order
         JOIN routes r      ON r.route_id = a.route_id
         JOIN operators o   ON o.operator_id = r.operator_id
         WHERE a.stop_id = ? AND b.stop_id = ? AND r.status = 'active'
         ORDER BY est_minutes, r.route_no"
    );
    $st->execute([$origin, $dest]);
    $rows = $st->fetchAll();

    foreach ($rows as &$r) {
        $r['est_minutes'] = (int)$r['est_minutes'];
        $r['next_departures'] = next_departures($pdo, (int)$r['route_id'], (int)$r['origin_offset'], $now);
        $r['timetable_today'] = $r['next_departures']['timetable'];
        $r['next_departures'] = $r['next_departures']['times'];
        unset($r['origin_offset']);
    }
    return $rows;
}

// Timetable = departures from the first stop; later stops add minutes_from_start
function next_departures(PDO $pdo, int $routeId, int $originOffset, DateTimeImmutable $now, int $limit = 3): array
{
    $st = $pdo->prepare('SELECT first_departure, last_departure, frequency_min, is_approx
                         FROM timetables WHERE route_id = ? AND day_type = ?');
    $st->execute([$routeId, day_type($now)]);
    $t = $st->fetch();
    if (!$t || (int)$t['frequency_min'] < 1) return ['times' => [], 'timetable' => null];

    $first = time_to_min(substr($t['first_departure'], 0, 5));
    $last  = time_to_min(substr($t['last_departure'], 0, 5));
    $freq  = (int)$t['frequency_min'];
    $nowMin = (int)$now->format('G') * 60 + (int)$now->format('i');

    $times = [];
    for ($m = $first; $m <= $last && count($times) < $limit; $m += $freq) {
        if ($m + $originOffset >= $nowMin) {
            $times[] = min_to_time($m + $originOffset);
        }
    }
    return [
        'times' => $times,
        'timetable' => [
            'first' => substr($t['first_departure'], 0, 5),
            'last'  => substr($t['last_departure'], 0, 5),
            'every_min' => $freq,
            'approximate' => (bool)$t['is_approx'],
        ],
    ];
}
