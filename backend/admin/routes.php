<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
$pdo = db();
if (is_post()) {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'add') {
        $no = post_str('route_no', 20); $name = post_str('name', 150); $op = post_int('operator_id');
        if ($no === '' || $name === '' || !$op) { flash('danger', 'Route number, name and operator are required.'); redirect('backend/admin/routes.php'); }
        $pdo->prepare('INSERT INTO routes (route_no, name, operator_id) VALUES (?,?,?)')->execute([$no, $name, $op]);
        $id = (int)$pdo->lastInsertId();
        audit($pdo, $admin['id'], 'routes', $id, 'insert', "$no $name");
        flash('success', 'Route created. Now add its stops and timetable.');
        redirect('backend/admin/route_edit.php?id=' . $id);
    }
    if ($act === 'delete' && ($id = post_int('route_id'))) {
        $pdo->prepare('DELETE FROM routes WHERE route_id=?')->execute([$id]);
        audit($pdo, $admin['id'], 'routes', $id, 'delete', '');
        flash('success', 'Route deleted.');
    }
    redirect('backend/admin/routes.php');
}
$routes = list_routes($pdo, false);
$ops = all_operators($pdo);
$title = 'Routes (admin)';
include __DIR__ . '/../../frontend/partials/header.php';
include __DIR__ . '/nav.php';
?>
<h1 class="h3">Routes</h1>
<form method="post" class="row g-2 mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="col-md-2"><input name="route_no" class="form-control" placeholder="Route no." required></div>
  <div class="col-md-4"><input name="name" class="form-control" placeholder="e.g. Colombo Fort - Kandy (one direction)" required></div>
  <div class="col-md-3"><select name="operator_id" class="form-select"><?php foreach ($ops as $o): ?><option value="<?= (int)$o['operator_id'] ?>"><?= e($o['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-auto"><button class="btn btn-primary">Add route</button></div></form>
<table class="table table-sm align-middle"><thead><tr><th>No.</th><th>Route</th><th>Operator</th><th>Status</th><th>Verified</th><th></th></tr></thead><tbody>
<?php foreach ($routes as $r): ?>
<tr><td><?= e($r['route_no']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['operator']) ?></td><td><?= e($r['status']) ?></td>
<td><?= e($r['last_verified'] ?? '-') ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= url('backend/admin/route_edit.php?id=' . (int)$r['route_id']) ?>">Edit</a>
<form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="route_id" value="<?= (int)$r['route_id'] ?>">
<button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this route with its stops and timetables?')">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table>
<?php include __DIR__ . '/../../frontend/partials/footer.php'; ?>
