<?php

require __DIR__ . '/../../backend/includes/bootstrap.php';
$user = require_login();
$pdo = db();
$errors = [];
if (is_post()) {
    csrf_check();
    [$id, $err] = create_suggestion($pdo, $user['id'], post_str('type', 20), post_int('route_id'), $_POST);
    if ($err) $errors[] = $err;
    else { flash('success', 'Thank you! Your suggestion #' . $id . ' is waiting for administrator review.'); redirect('frontend/pages/my-suggestions.php'); }
}
$routes = list_routes($pdo); $stops = all_stops($pdo);
$sel = post_int('route_id') ?? get_int('route');
$title = 'Suggest a correction';
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h3">Suggest a correction</h1>
<p class="text-muted">Nothing changes on the site until an administrator approves your suggestion.</p>
<?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="col-md-7">
  <?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">What is wrong?</label>
   <select name="type" class="form-select">
     <option value="timetable">Changed timetable</option><option value="add_stop">Missing stop</option>
     <option value="remove_stop">Wrong stop (remove)</option><option value="new_route">New route</option><option value="other">Something else</option>
   </select></div>
  <div class="mb-3"><label class="form-label">Route (not needed for "new route" / "something else")</label>
   <select name="route_id" class="form-select"><option value="">-</option>
   <?php foreach ($routes as $r): ?><option value="<?= (int)$r['route_id'] ?>" <?= $sel === (int)$r['route_id'] ? 'selected' : '' ?>><?= e($r['route_no'] . ' ' . $r['name'] . ' (' . $r['operator'] . ')') ?></option><?php endforeach; ?>
   </select></div>
  <fieldset class="border rounded p-3 mb-3"><legend class="fs-6">Timetable</legend>
   <select name="day_type" class="form-select mb-2"><option>weekday</option><option>saturday</option><option>sunday</option></select>
   <div class="row g-2"><div class="col"><input name="first_departure" class="form-control" placeholder="First 05:30"></div>
   <div class="col"><input name="last_departure" class="form-control" placeholder="Last 19:30"></div>
   <div class="col"><input name="frequency_min" type="number" class="form-control" placeholder="Every (min)"></div></div></fieldset>
  <fieldset class="border rounded p-3 mb-3"><legend class="fs-6">Stop (add / remove)</legend>
   <select name="stop_id" class="form-select mb-2"><option value="">-</option>
   <?php foreach ($stops as $s): ?><option value="<?= (int)$s['stop_id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
   <div class="row g-2"><div class="col"><input name="stop_order" type="number" class="form-control" placeholder="Position in route (1 = first)"></div>
   <div class="col"><input name="minutes_from_start" type="number" class="form-control" placeholder="Minutes from first stop"></div></div></fieldset>
  <div class="mb-3"><label class="form-label">Details (new route / something else)</label><textarea name="description" class="form-control" rows="3" maxlength="1000"></textarea></div>
  <button class="btn btn-primary">Submit suggestion</button>
</form>
<?php include __DIR__ . '/../partials/footer.php'; ?>
