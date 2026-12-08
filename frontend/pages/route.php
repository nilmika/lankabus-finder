<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$pdo = db();
$route = ($id = get_int('id')) ? get_route($pdo, $id) : null;
if (!$route) { http_response_code(404); exit('Route not found.'); }
$stops = get_route_stops($pdo, $id);
$tts = get_timetables($pdo, $id);
$title = 'Route ' . $route['route_no'];
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h3">Route <?= e($route['route_no']) ?>: <?= e($route['name']) ?></h1>
<p><?= e($route['operator']) ?> &middot; Last verified: <?= $route['last_verified'] ? e($route['last_verified']) : 'not yet' ?>
 &middot; <a href="<?= url('frontend/pages/suggest.php?route=' . $id) ?>">Suggest a correction</a></p>
<div class="row"><div class="col-md-6"><h2 class="h5">Stops (in order)</h2>
<ol class="list-group list-group-numbered mb-4">
<?php foreach ($stops as $s): ?>
 <li class="list-group-item d-flex justify-content-between"><a href="<?= url('frontend/pages/stop.php?id=' . (int)$s['stop_id']) ?>"><?= e($s['name']) ?></a><span class="text-muted">+<?= (int)$s['minutes_from_start'] ?> min</span></li>
<?php endforeach; ?></ol></div>
<div class="col-md-6"><h2 class="h5">Timetable <small class="text-muted">(approximate, from the first stop)</small></h2>
<table class="table table-sm"><thead><tr><th>Day</th><th>First</th><th>Last</th><th>Every</th></tr></thead><tbody>
<?php foreach ($tts as $t): ?><tr><td><?= e(ucfirst($t['day_type'])) ?></td><td><?= e(substr($t['first_departure'],0,5)) ?></td><td><?= e(substr($t['last_departure'],0,5)) ?></td><td><?= (int)$t['frequency_min'] ?> min</td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
