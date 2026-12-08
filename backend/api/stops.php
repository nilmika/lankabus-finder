<?php

// GET api/stops.php?q=kan -> [{stop_id, name, town}]
require __DIR__ . '/../includes/bootstrap.php';
$q = (string)($_GET['q'] ?? '');
if (mb_strlen($q) > 60) $q = mb_substr($q, 0, 60);
json_out(find_stops(db(), $q));
