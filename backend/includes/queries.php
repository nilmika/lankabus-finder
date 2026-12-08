<?php
declare(strict_types=1);

function find_stops(PDO $pdo, string $q, int $limit = 8): array
{
    $q = trim($q);
    if ($q === '') return [];
    $like = addcslashes($q, '%_\\') . '%';
    $st = $pdo->prepare('SELECT stop_id, name, town FROM stops WHERE name LIKE ? ORDER BY name LIMIT ?');
    $st->bindValue(1, $like);
    $st->bindValue(2, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function all_stops(PDO $pdo): array
{
    return $pdo->query('SELECT stop_id, name, town FROM stops ORDER BY name')->fetchAll();
}

function get_stop(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT * FROM stops WHERE stop_id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function get_route(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT r.*, o.name AS operator_name, o.type AS operator
                         FROM routes r JOIN operators o ON o.operator_id = r.operator_id
                         WHERE r.route_id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function list_routes(PDO $pdo, bool $activeOnly = true): array
{
    $sql = 'SELECT r.route_id, r.route_no, r.name, r.status, r.last_verified, o.type AS operator
            FROM routes r JOIN operators o ON o.operator_id = r.operator_id '
         . ($activeOnly ? "WHERE r.status = 'active' " : '')
         . 'ORDER BY r.route_no, r.name';
    return $pdo->query($sql)->fetchAll();
}

function get_route_stops(PDO $pdo, int $routeId): array
{
    $st = $pdo->prepare('SELECT rs.stop_order, rs.stop_id, rs.minutes_from_start, s.name, s.town
                         FROM route_stops rs JOIN stops s ON s.stop_id = rs.stop_id
                         WHERE rs.route_id = ? ORDER BY rs.stop_order');
    $st->execute([$routeId]);
    return $st->fetchAll();
}

function get_timetables(PDO $pdo, int $routeId): array
{
    $st = $pdo->prepare("SELECT * FROM timetables WHERE route_id = ?
                         ORDER BY FIELD(day_type,'weekday','saturday','sunday')");
    $st->execute([$routeId]);
    return $st->fetchAll();
}

function routes_through_stop(PDO $pdo, int $stopId): array
{
    $st = $pdo->prepare("SELECT r.route_id, r.route_no, r.name, o.type AS operator, rs.stop_order
                         FROM route_stops rs
                         JOIN routes r ON r.route_id = rs.route_id
                         JOIN operators o ON o.operator_id = r.operator_id
                         WHERE rs.stop_id = ? AND r.status = 'active'
                         ORDER BY r.route_no, r.name");
    $st->execute([$stopId]);
    return $st->fetchAll();
}

function all_operators(PDO $pdo): array
{
    return $pdo->query('SELECT operator_id, name, type FROM operators ORDER BY operator_id')->fetchAll();
}
