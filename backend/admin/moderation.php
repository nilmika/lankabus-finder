<?php
require __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
$pdo = db();
if (is_post()) {
    csrf_check();
    $id = post_int('suggestion_id'); $note = post_str('note', 500);
    if (!$id) { flash('danger', 'Missing suggestion.'); }
    elseif (($_POST['decision'] ?? '') === 'approve') {
        $err = approve_suggestion($pdo, $id, $admin['id'], $note);
        $err ? flash('danger', $err) : flash('success', "Suggestion #$id approved and applied.");
    } elseif (($_POST['decision'] ?? '') === 'reject') {
        $err = reject_suggestion($pdo, $id, $admin['id'], $note);
        $err ? flash('danger', $err) : flash('success', "Suggestion #$id rejected.");
    }
    redirect('backend/admin/moderation.php');
}
$rows = pending_suggestions($pdo);
$title = 'Moderation';
include __DIR__ . '/../../frontend/partials/header.php';
include __DIR__ . '/nav.php';
?>
<h1 class="h3">Pending suggestions (<?= count($rows) ?>)</h1>
<?php if (!$rows): ?><p class="text-muted">Nothing to review.</p><?php endif; ?>
<?php foreach ($rows as $s): ?>
<div class="card mb-3"><div class="card-body">
  <div class="d-flex justify-content-between"><strong>#<?= (int)$s['suggestion_id'] ?> &middot; <?= e($s['type']) ?></strong>
   <small class="text-muted">by <?= e($s['user_name']) ?> &middot; <?= e($s['created_at']) ?></small></div>
  <p class="mb-1">Route: <?= e($s['route_no'] ? $s['route_no'] . ' ' . $s['route_name'] : '-') ?></p>
  <div class="row"><div class="col-md-6"><div class="small text-muted">CURRENT</div><?= e(describe_current($pdo, $s)) ?></div>
  <div class="col-md-6"><div class="small text-muted">PROPOSED</div><strong><?= e(describe_proposed($s)) ?></strong></div></div>
  <form method="post" class="row g-2 mt-2">
    <?= csrf_field() ?><input type="hidden" name="suggestion_id" value="<?= (int)$s['suggestion_id'] ?>">
    <div class="col-md-6"><input name="note" class="form-control" placeholder="Note (required when rejecting)" maxlength="500"></div>
    <div class="col-auto"><button name="decision" value="approve" class="btn btn-success">Approve &amp; apply</button>
      <button name="decision" value="reject" class="btn btn-outline-danger">Reject</button></div>
  </form>
</div></div>
<?php endforeach; ?>
<?php include __DIR__ . '/../../frontend/partials/footer.php'; ?>
