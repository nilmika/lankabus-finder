<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$user = require_login();
$rows = my_suggestions(db(), $user['id']);
$title = 'My suggestions';
include __DIR__ . '/../partials/header.php';
$badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
?>
<h1 class="h3">My suggestions</h1>
<?php if (!$rows): ?><p>You have not suggested anything yet.</p><?php else: ?>
<table class="table"><thead><tr><th>#</th><th>Route</th><th>Suggestion</th><th>Status</th><th>Admin note</th></tr></thead><tbody>
<?php foreach ($rows as $s): ?>
<tr><td><?= (int)$s['suggestion_id'] ?></td><td><?= e($s['route_no'] ? $s['route_no'] . ' ' . $s['route_name'] : '-') ?></td>
<td><?= e(describe_proposed($s)) ?></td>
<td><span class="badge text-bg-<?= $badge[$s['status']] ?>"><?= e($s['status']) ?></span></td><td><?= e($s['admin_note'] ?? '') ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?>
<?php include __DIR__ . '/../partials/footer.php'; ?>
