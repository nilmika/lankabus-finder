<?php
declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['next'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('warning', 'Please log in first.');
        redirect('frontend/pages/login.php');
    }
    return $u;
}

// Role is re-checked in the DB, not only the session
function require_admin(): array
{
    $u = require_login();
    $st = db()->prepare('SELECT role FROM users WHERE user_id = ?');
    $st->execute([$u['id']]);
    if ($st->fetchColumn() !== 'admin') {
        http_response_code(403);
        exit('403 Forbidden: administrators only.');
    }
    return $u;
}

function register_user(PDO $pdo, string $name, string $email, string $password, string $password2): array
{
    $err = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $err[] = 'Name must be 2-100 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $err[] = 'Enter a valid email address.';
    if (strlen($password) < 8) $err[] = 'Password must be at least 8 characters.';
    if ($password !== $password2) $err[] = 'Passwords do not match.';
    if ($err) return $err;
    try {
        $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,\'user\')')
            ->execute([$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') return ['That email is already registered.'];
        throw $ex;
    }
    return [];
}

function login_user(PDO $pdo, string $email, string $password): ?string
{
    $max  = (int)cfg('max_login_failures');
    $lock = (int)cfg('lockout_minutes') * 60;
    $f = $_SESSION['login_fail'] ?? ['n' => 0, 't' => 0];
    if ($f['n'] >= $max && time() - $f['t'] < $lock) {
        return 'Too many failed attempts. Try again in a few minutes.';
    }
    $st = $pdo->prepare('SELECT user_id, name, password_hash, role FROM users WHERE email = ?');
    $st->execute([strtolower($email)]);
    $row = $st->fetch();

    // Dummy hash keeps timing equal for unknown emails
    $hash = $row['password_hash'] ?? '$2y$10$Q4JwLH2/wveSvxM3PU4UfeB77laTjjjkHbSj9PxSDiEGFLdHY5pr6';
    if (!password_verify($password, $hash) || !$row) {
        $_SESSION['login_fail'] = ['n' => ($f['n'] >= $max ? 0 : $f['n']) + 1, 't' => time()];
        return 'Wrong email or password.';
    }
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
    }
    // Prevents session fixation
    session_regenerate_id(true);
    unset($_SESSION['login_fail']);
    $_SESSION['user'] = ['id' => (int)$row['user_id'], 'name' => $row['name'], 'role' => $row['role']];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return null;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}
