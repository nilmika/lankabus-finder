<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$title = 'Routes';
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h3">All routes</h1>
<table class="table table-sm"><thead><tr><th>No.</th><th>Route</th><th>Operator</th></tr></thead><tbody>
<?php foreach (list_routes(db()) as $r): ?>
<tr><td><?= e($r['route_no']) ?></td><td><a href="<?= url('frontend/pages/route.php?id=' . (int)$r['route_id']) ?>"><?= e($r['name']) ?></a></td><td><?= e($r['operator']) ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php include __DIR__ . '/../partials/footer.php'; ?>
