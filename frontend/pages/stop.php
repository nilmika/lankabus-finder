<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$pdo = db();
$stop = ($id = get_int('id')) ? get_stop($pdo, $id) : null;
if (!$stop) { http_response_code(404); exit('Stop not found.'); }
$title = $stop['name'];
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h3"><?= e($stop['name']) ?> <small class="text-muted"><?= e($stop['town']) ?></small></h1>
<h2 class="h5">Routes passing through</h2>
<ul class="list-group">
<?php foreach (routes_through_stop($pdo, $id) as $r): ?>
 <li class="list-group-item"><a href="<?= url('frontend/pages/route.php?id=' . (int)$r['route_id']) ?>"><?= e($r['route_no']) ?> &ndash; <?= e($r['name']) ?></a> (<?= e($r['operator']) ?>)</li>
<?php endforeach; ?></ul>
<?php include __DIR__ . '/../partials/footer.php'; ?>
