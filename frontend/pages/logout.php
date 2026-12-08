<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
if (is_post()) { csrf_check(); logout_user(); session_start(); flash('success', 'You have been logged out.'); }
redirect('frontend/pages/index.php');
