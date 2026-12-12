<?php
$u = current_user(); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title ?? 'LankaBus Finder') ?> | LankaBus Finder</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%9A%8C%3C/text%3E%3C/svg%3E">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= url('frontend/assets/css/style.css') ?>" rel="stylesheet">
<script defer src="<?= url('frontend/assets/js/clock.js') ?>"></script>
<script defer src="<?= url('frontend/assets/js/autocomplete.js') ?>"></script>
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark app-nav mb-4">
 <div class="container">
  <a class="navbar-brand" href="<?= url('frontend/pages/index.php') ?>">&#x1F68C; Lanka<span>Bus</span> Finder</a>
  <div class="navbar-nav flex-row gap-1 flex-wrap app-links">
   <a class="nav-link" href="<?= url('frontend/pages/index.php') ?>">Search</a>
   <a class="nav-link" href="<?= url('frontend/pages/routes.php') ?>">Routes</a>
   <a class="nav-link" href="<?= url('frontend/pages/suggest.php') ?>">Suggest a correction</a>
   <?php if ($u): ?>
     <a class="nav-link" href="<?= url('frontend/pages/my-suggestions.php') ?>">My suggestions</a>
     <a class="nav-link" href="<?= url('frontend/pages/change-password.php') ?>">Password</a>
     <?php if ($u['role'] === 'admin'): ?><a class="nav-link" href="<?= url('backend/admin/index.php') ?>">Admin</a><?php endif; ?>
     <form method="post" action="<?= url("frontend/pages/logout.php") ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-link nav-link p-0">Logout (<?= e($u["name"]) ?>)</button></form>
   <?php else: ?>
     <a class="nav-link" href="<?= url('frontend/pages/login.php') ?>">Login</a>
     <a class="nav-link" href="<?= url('frontend/pages/register.php') ?>">Register</a>
   <?php endif; ?>
  </div>
  <div class="clock" id="clock" aria-label="Local time"></div>
 </div>
</nav>
<main class="container">
<?php foreach (flash_take() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
