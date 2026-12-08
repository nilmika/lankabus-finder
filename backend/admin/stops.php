<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
$pdo = db();
if (is_post()) {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $id = post_int('stop_id'); $name = post_str('name', 120); $town = post_str('town', 120);
    try {
        if ($act === 'add' && $name !== '') {
            $pdo->prepare('INSERT INTO stops (name, town) VALUES (?,?)')->execute([$name, $town]);
            audit($pdo, $admin['id'], 'stops', $pdo->lastInsertId(), 'insert', "$name ($town)");
            flash('success', 'Stop added.');
        } elseif ($act === 'edit' && $id && $name !== '') {
            $pdo->prepare('UPDATE stops SET name=?, town=? WHERE stop_id=?')->execute([$name, $town, $id]);
            audit($pdo, $admin['id'], 'stops', $id, 'update', "$name ($town)");
            flash('success', 'Stop updated.');
        } elseif ($act === 'delete' && $id) {
            $pdo->prepare('DELETE FROM stops WHERE stop_id=?')->execute([$id]);
            audit($pdo, $admin['id'], 'stops', $id, 'delete', '');
            flash('success', 'Stop deleted.');
        } else { flash('danger', 'Name is required.'); }
    } catch (PDOException $ex) {
        flash('danger', $ex->getCode() === '23000' ? 'That stop is used by a route - remove it from the route first.' : 'Database error.');
    }
    redirect('backend/admin/stops.php');
}
$stops = all_stops($pdo);
$title = 'Stops';
include __DIR__ . '/../../frontend/partials/header.php';
include __DIR__ . '/nav.php';
?>
<h1 class="h3">Stops</h1>
<form method="post" class="row g-2 mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="col-md-4"><input name="name" class="form-control" placeholder="Stop name" required></div>
  <div class="col-md-4"><input name="town" class="form-control" placeholder="Town"></div>
  <div class="col-auto"><button class="btn btn-primary">Add stop</button></div></form>
<table class="table table-sm align-middle"><tbody>
<?php foreach ($stops as $s): $f = 'f' . (int)$s['stop_id']; ?>
<tr><td><form id="<?= $f ?>" method="post"><?= csrf_field() ?><input type="hidden" name="stop_id" value="<?= (int)$s['stop_id'] ?>"></form>
 <input form="<?= $f ?>" name="name" class="form-control form-control-sm" value="<?= e($s['name']) ?>"></td>
 <td><input form="<?= $f ?>" name="town" class="form-control form-control-sm" value="<?= e($s['town']) ?>"></td>
 <td class="text-nowrap"><button form="<?= $f ?>" name="action" value="edit" class="btn btn-sm btn-outline-primary">Save</button>
  <button form="<?= $f ?>" name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this stop?')">Delete</button></td></tr>
<?php endforeach; ?></tbody></table>
<?php include __DIR__ . '/../../frontend/partials/footer.php'; ?>
