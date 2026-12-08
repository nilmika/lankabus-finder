<?php

// GET api/route.php?id=1 -> route, ordered stops, timetables
require __DIR__ . '/../includes/bootstrap.php';
$id = get_int('id');
$route = $id ? get_route(db(), $id) : null;
if (!$route) json_out(['error' => 'route not found'], 404);
json_out(['route' => $route, 'stops' => get_route_stops(db(), $id), 'timetables' => get_timetables(db(), $id)]);
