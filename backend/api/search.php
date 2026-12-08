<?php

// GET api/search.php?origin=1&dest=11 -> {results: [...]}
require __DIR__ . '/../includes/bootstrap.php';
$o = get_int('origin');
$d = get_int('dest');
if (!$o || !$d) json_out(['error' => 'origin and dest (stop ids) are required'], 400);
if ($o === $d)  json_out(['error' => 'origin and destination must differ'], 400);
json_out(['results' => search_routes(db(), $o, $d)]);
