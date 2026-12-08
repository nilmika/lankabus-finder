<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$user = require_login();
$pdo = db();
$errors = [];
if (is_post()) {
    csrf_check();
    $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? ''); $new2 = (string)($_POST['new2'] ?? '');
    $st = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
    $st->execute([$user['id']]);
    if (!password_verify($cur, (string)$st->fetchColumn())) $errors[] = 'Current password is wrong.';
    if (strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
    if ($new !== $new2) $errors[] = 'New passwords do not match.';
    if (!$errors) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        audit($pdo, $user['id'], 'users', $user['id'], 'update', 'password changed');
        flash('success', 'Password changed.');
        redirect('frontend/pages/index.php');
    }
}
$title = 'Change password';
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h3">Change password</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="col-md-5"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Current password</label><input type="password" name="current" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">New password (min 8)</label><input type="password" name="new" class="form-control" required minlength="8"></div>
  <div class="mb-3"><label class="form-label">Repeat new password</label><input type="password" name="new2" class="form-control" required></div>
  <button class="btn btn-primary">Change password</button>
</form>
<?php include __DIR__ . '/../partials/footer.php'; ?>
