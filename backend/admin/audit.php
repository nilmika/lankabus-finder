<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$rows = db()->query('SELECT a.*, u.name AS user_name FROM audit_log a LEFT JOIN users u ON u.user_id = a.user_id
                     ORDER BY a.audit_id DESC LIMIT 200')->fetchAll();
$title = 'Audit log';
include __DIR__ . '/../../frontend/partials/header.php';
include __DIR__ . '/nav.php';
?>
<h1 class="h3">Audit log <small class="text-muted">(latest 200 changes)</small></h1>
<table class="table table-sm"><thead><tr><th>When</th><th>Who</th><th>Table</th><th>Record</th><th>Action</th><th>Details</th></tr></thead><tbody>
<?php foreach ($rows as $a): ?>
<tr><td><?= e($a['changed_at']) ?></td><td><?= e($a['user_name'] ?? '-') ?></td><td><?= e($a['table_name']) ?></td><td><?= e($a['record_id']) ?></td><td><?= e($a['action']) ?></td><td><?= e($a['details']) ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php include __DIR__ . '/../../frontend/partials/footer.php'; ?>
