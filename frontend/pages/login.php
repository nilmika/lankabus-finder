<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$error = null;
if (is_post()) {
    csrf_check();
    $error = login_user(db(), post_str('email', 190), (string)($_POST['password'] ?? ''));
    if (!$error) {
        $next = $_SESSION['next'] ?? '';
        unset($_SESSION['next']);

        redirect((is_string($next) && preg_match('#^/(?!/)[^\r\n]*$#', $next)) ? $next : 'frontend/pages/index.php');
    }
}
$title = 'Login';
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h3">Login</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="col-md-5">
  <?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
  <button class="btn btn-primary">Log in</button> <a href="<?= url('frontend/pages/register.php') ?>">Create an account</a>
</form>
<?php include __DIR__ . '/../partials/footer.php'; ?>
