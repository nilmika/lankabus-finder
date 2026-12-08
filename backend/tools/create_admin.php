<?php

// Usage: php tools/create_admin.php you@example.com "Name"
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/bootstrap.php';
[$self, $email, $name] = $argv + [null, null, 'Administrator'];
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Usage: php tools/create_admin.php email \"Name\"\n"); exit(1); }
fwrite(STDOUT, 'Password (min 8 chars, typing is visible): ');
$pw = trim((string)fgets(STDIN));
if (strlen($pw) < 8) { fwrite(STDERR, "Password too short.\n"); exit(1); }
$pdo = db();
$pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,'admin')
               ON DUPLICATE KEY UPDATE role='admin', password_hash=VALUES(password_hash)")
    ->execute([$name, strtolower($email), password_hash($pw, PASSWORD_DEFAULT)]);
echo "Admin ready: $email\n";
