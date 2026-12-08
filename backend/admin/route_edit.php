<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
$pdo = db();
$id = get_int('id');
$route = $id ? get_route($pdo, $id) : null;
if (!$route) { http_response_code(404); exit('Route not found.'); }
$self = 'backend/admin/route_edit.php?id=' . $id;

if (is_post()) {
    csrf_check();
    $act = $_POST['action'] ?? '';
    try {
        $pdo->beginTransaction();
        if ($act === 'details') {
            $no = post_str('route_no', 20); $name = post_str('name', 150); $op = post_int('operator_id');
            $status = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';
            if ($no === '' || $name === '' || !$op) throw new RuntimeException('Route number, name and operator are required.');
            $pdo->prepare('UPDATE routes SET route_no=?, name=?, operator_id=?, status=? WHERE route_id=?')->execute([$no, $name, $op, $status, $id]);
            audit($pdo, $admin['id'], 'routes', $id, 'update', "$no $name ($status)");
        } elseif ($act === 'verify') {
            route_mark_verified($pdo, $id);
            audit($pdo, $admin['id'], 'routes', $id, 'update', 'marked verified');
        } elseif ($act === 'add_stop') {
            $sid = post_int('stop_id'); $pos = post_int('stop_order') ?? 9999; $min = post_int('minutes_from_start');
            if (!$sid || !get_stop($pdo, $sid) || $min === null || $min > 1000) throw new RuntimeException('Choose a stop and minutes from the first stop.');
            $p = route_add_stop($pdo, $id, $sid, max(1, $pos), $min);
            audit($pdo, $admin['id'], 'route_stops', $id, 'insert', "stop #$sid at position $p, +$min min");
        } elseif ($act === 'remove_stop') {
            $sid = post_int('stop_id');
            if ($sid && route_remove_stop($pdo, $id, $sid)) audit($pdo, $admin['id'], 'route_stops', $id, 'delete', "stop #$sid removed");
        } elseif ($act === 'minutes') {
            $sid = post_int('stop_id'); $min = post_int('minutes_from_start');
            if (!$sid || $min === null || $min > 1000) throw new RuntimeException('Invalid minutes.');
            $pdo->prepare('UPDATE route_stops SET minutes_from_start=? WHERE route_id=? AND stop_id=?')->execute([$min, $id, $sid]);
            audit($pdo, $admin['id'], 'route_stops', $id, 'update', "stop #$sid now +$min min");
        } elseif ($act === 'timetable') {
            $day = (string)($_POST['day_type'] ?? ''); $f = post_str('first_departure', 5); $l = post_str('last_departure', 5); $q = post_int('frequency_min');
            if (!in_array($day, DAY_TYPES, true) || !valid_time($f) || !valid_time($l) || time_to_min($f) >= time_to_min($l) || !$q || $q > 240)
                throw new RuntimeException('Timetable: use a day, times like 05:30 (last after first) and a frequency of 1-240.');
            timetable_save($pdo, $id, $day, $f, $l, $q, isset($_POST['is_approx']));
            audit($pdo, $admin['id'], 'timetables', $id, 'update', "$day $f-$l every $q min");
        } elseif ($act === 'delete_timetable') {
            $day = (string)($_POST['day_type'] ?? '');
            $pdo->prepare('DELETE FROM timetables WHERE route_id=? AND day_type=?')->execute([$id, $day]);
            audit($pdo, $admin['id'], 'timetables', $id, 'delete', $day);
        }
        $pdo->commit();
        flash('success', 'Saved.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();

        if ($ex instanceof PDOException) {
            flash('danger', $ex->getCode() === '23000' ? 'That stop is already on this route.' : 'Database error.');
        } else {
            flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Unexpected error.');
        }
    }
    redirect($self);
}

$route = get_route($pdo, $id);
$stops = get_route_stops($pdo, $id);
$tts = [];
foreach (get_timetables($pdo, $id) as $t) $tts[$t['day_type']] = $t;
$title = 'Edit route';
include __DIR__ . '/../../frontend/partials/header.php';
include __DIR__ . '/nav.php';
?>
<h1 class="h3">Route <?= e($route['route_no']) ?>: <?= e($route['name']) ?></h1>

<form method="post" class="row g-2 mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="details">
  <div class="col-md-2"><input name="route_no" class="form-control" value="<?= e($route['route_no']) ?>" required></div>
  <div class="col-md-4"><input name="name" class="form-control" value="<?= e($route['name']) ?>" required></div>
  <div class="col-md-2"><select name="operator_id" class="form-select"><?php foreach (all_operators($pdo) as $o): ?><option value="<?= (int)$o['operator_id'] ?>" <?= (int)$o['operator_id'] === (int)$route['operator_id'] ? 'selected' : '' ?>><?= e($o['type']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select name="status" class="form-select"><option <?= $route['status']==='active'?'selected':'' ?>>active</option><option <?= $route['status']==='inactive'?'selected':'' ?>>inactive</option></select></div>
  <div class="col-auto"><button class="btn btn-primary">Save</button></div></form>
<form method="post" class="mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="verify">
  Last verified: <?= e($route['last_verified'] ?? 'never') ?> <button class="btn btn-sm btn-outline-success">Mark verified today</button></form>

<h2 class="h5">Stops in order</h2>
<table class="table table-sm align-middle"><thead><tr><th>#</th><th>Stop</th><th>Minutes from first stop</th><th></th></tr></thead><tbody>
<?php foreach ($stops as $s): ?>
<tr><td><?= (int)$s['stop_order'] ?></td><td><?= e($s['name']) ?></td>
<td><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="minutes"><input type="hidden" name="stop_id" value="<?= (int)$s['stop_id'] ?>">
 <input name="minutes_from_start" type="number" min="0" max="1000" class="form-control form-control-sm" style="width:90px" value="<?= (int)$s['minutes_from_start'] ?>"><button class="btn btn-sm btn-outline-primary">Update</button></form></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove_stop"><input type="hidden" name="stop_id" value="<?= (int)$s['stop_id'] ?>">
 <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this stop from the route?')">Remove</button></form></td></tr>
<?php endforeach; ?></tbody></table>
<form method="post" class="row g-2 mb-4"><?= csrf_field() ?><input type="hidden" name="action" value="add_stop">
  <div class="col-md-4"><select name="stop_id" class="form-select"><?php foreach (all_stops($pdo) as $s): ?><option value="<?= (int)$s['stop_id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><input name="stop_order" type="number" min="1" class="form-control" placeholder="Position (empty = end)"></div>
  <div class="col-md-3"><input name="minutes_from_start" type="number" min="0" max="1000" class="form-control" placeholder="Minutes from first stop" required></div>
  <div class="col-auto"><button class="btn btn-primary">Add stop</button></div></form>

<h2 class="h5">Timetables <small class="text-muted">(departures from the first stop)</small></h2>
<?php foreach (DAY_TYPES as $day): $t = $tts[$day] ?? null; ?>
<form method="post" class="row g-2 mb-2 align-items-center"><?= csrf_field() ?><input type="hidden" name="action" value="timetable"><input type="hidden" name="day_type" value="<?= e($day) ?>">
  <div class="col-md-2"><strong><?= e(ucfirst($day)) ?></strong></div>
  <div class="col-md-2"><input name="first_departure" class="form-control" placeholder="05:00" value="<?= e($t ? substr($t['first_departure'],0,5) : '') ?>"></div>
  <div class="col-md-2"><input name="last_departure" class="form-control" placeholder="20:00" value="<?= e($t ? substr($t['last_departure'],0,5) : '') ?>"></div>
  <div class="col-md-2"><input name="frequency_min" type="number" class="form-control" placeholder="every min" value="<?= e($t['frequency_min'] ?? '') ?>"></div>
  <div class="col-auto form-check"><input class="form-check-input" type="checkbox" name="is_approx" id="ap<?= e($day) ?>" <?= (!$t || $t['is_approx']) ? 'checked' : '' ?>><label class="form-check-label" for="ap<?= e($day) ?>">approx.</label></div>
  <div class="col-auto"><button class="btn btn-sm btn-primary">Save</button>
  <?php if ($t): ?><button name="action" value="delete_timetable" class="btn btn-sm btn-outline-danger">Delete</button><?php endif; ?></div></form>
<?php endforeach; ?>
<?php include __DIR__ . '/../../frontend/partials/footer.php'; ?>
