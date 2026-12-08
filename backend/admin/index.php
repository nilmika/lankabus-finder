<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();
$c = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
$title = 'Admin';
include __DIR__ . '/../../frontend/partials/header.php';
include __DIR__ . '/nav.php';
?>
<h1 class="h3">Admin dashboard</h1>
<div class="row g-3">
<?php foreach ([['Pending suggestions', $c("SELECT COUNT(*) FROM suggestions WHERE status='pending'"), 'moderation.php'],
                ['Routes', $c('SELECT COUNT(*) FROM routes'), 'routes.php'],
                ['Stops', $c('SELECT COUNT(*) FROM stops'), 'stops.php'],
                ['Users', $c('SELECT COUNT(*) FROM users'), 'audit.php']] as [$l, $n, $href]): ?>
  <div class="col-6 col-md-3"><a class="card text-decoration-none" href="<?= url('backend/admin/' . $href) ?>"><div class="card-body"><div class="display-6"><?= $n ?></div><?= e($l) ?></div></a></div>
<?php endforeach; ?></div>
<?php include __DIR__ . '/../../frontend/partials/footer.php'; ?>
