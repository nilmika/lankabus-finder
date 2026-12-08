<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$errors = []; $name = $email = '';
if (is_post()) {
    csrf_check();
    $name = post_str('name', 100); $email = post_str('email', 190);
    $errors = register_user(db(), $name, $email, (string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''));
    if (!$errors) { flash('success', 'Account created. Please log in.'); redirect('frontend/pages/login.php'); }
}
$title = 'Register';
include __DIR__ . '/../partials/header.php';
?>
<h1 class="h3">Register</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-danger"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="col-md-5">
  <?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="<?= e($name) ?>" required maxlength="100"></div>
  <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($email) ?>" required></div>
  <div class="mb-3"><label class="form-label">Password (min 8)</label><input type="password" name="password" class="form-control" required minlength="8"></div>
  <div class="mb-3"><label class="form-label">Repeat password</label><input type="password" name="password2" class="form-control" required></div>
  <button class="btn btn-primary">Create account</button>
</form>
<?php include __DIR__ . '/../partials/footer.php'; ?>
