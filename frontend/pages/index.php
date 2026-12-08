<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$pdo = db();
$stops = all_stops($pdo);
$o = get_int('origin'); $d = get_int('dest');
$results = null; $error = null;
if ($o && $d) {
    if ($o === $d) $error = 'Origin and destination must be different.';
    else $results = search_routes($pdo, $o, $d);
}
$title = 'Search';
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h3">Find a bus</h1>
<!-- PLACEHOLDER: Nilara replaces these <select>s with text inputs + JS autocomplete using api/stops.php?q=... -->
<form method="get" class="row g-2 mb-4">
  <div class="col-md-5"><select name="origin" class="form-select" required>
    <option value="">From...</option>
    <?php foreach ($stops as $s): ?><option value="<?= (int)$s['stop_id'] ?>" <?= $o === (int)$s['stop_id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-5"><select name="dest" class="form-select" required>
    <option value="">To...</option>
    <?php foreach ($stops as $s): ?><option value="<?= (int)$s['stop_id'] ?>" <?= $d === (int)$s['stop_id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-2 d-grid"><button class="btn btn-primary">Search</button></div>
</form>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($results !== null): ?>
  <?php if (!$results): ?>
    <div class="alert alert-info">No direct bus found in this direction. (Transfers are not supported yet.)</div>
  <?php else: ?>
  <table class="table"><thead><tr><th>Route</th><th>Operator</th><th>Est. time</th><th>Next departures</th><th>Verified</th></tr></thead><tbody>
  <?php foreach ($results as $r): ?>
    <tr>
      <td><a href="<?= url('frontend/pages/route.php?id=' . (int)$r['route_id']) ?>"><?= e($r['route_no']) ?></a> <small class="text-muted"><?= e($r['name']) ?></small></td>
      <td><?= e($r['operator']) ?></td>
      <td>~<?= (int)$r['est_minutes'] ?> min</td>
      <td><?= $r['next_departures'] ? e(implode(', ', $r['next_departures'])) : '<span class="text-muted">none left today</span>' ?></td>
      <td><?= $r['last_verified'] ? e($r['last_verified']) : '<span class="text-muted">not yet</span>' ?></td>
    </tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../partials/footer.php'; ?>
