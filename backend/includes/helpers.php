<?php
declare(strict_types=1);

// Escape every value printed to HTML (XSS)
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// URL path of the project folder, detected from the request ('auto'), or set in config.local.php
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $cfg = cfg('base_url');
        if ($cfg !== null && $cfg !== 'auto') {
            $base = rtrim((string)$cfg, '/');
        } else {
            $script = $_SERVER['SCRIPT_NAME'] ?? '';
            $cut = strpos($script, '/frontend/');
            if ($cut === false) $cut = strpos($script, '/backend/');
            $base = $cut !== false ? substr($script, 0, $cut) : rtrim(str_replace('\\', '/', dirname($script)), '/');
        }
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, '/') ? $path : url($path)));
    exit;
}

function json_out($data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}
function flash_take(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Call at the top of every POST handler
function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = $_SESSION['csrf'] ?? '';
    if ($expected === '' || !is_string($sent) || !hash_equals($expected, $sent)) {
        http_response_code(419);
        exit('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function post_str(string $k, int $max = 255): string
{
    $v = $_POST[$k] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}
function post_int(string $k): ?int
{
    $v = $_POST[$k] ?? null;
    return (is_string($v) && preg_match('/^\d{1,9}$/', $v)) ? (int)$v : null;
}
function get_int(string $k): ?int
{
    $v = $_GET[$k] ?? null;
    return (is_string($v) && preg_match('/^\d{1,9}$/', $v)) ? (int)$v : null;
}

function valid_time(string $t): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
}
function time_to_min(string $t): int
{
    [$h, $m] = array_map('intval', explode(':', $t));
    return $h * 60 + $m;
}
function min_to_time(int $m): string
{
    $m %= 1440;
    return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
}

// weekday | saturday | sunday
function day_type(?DateTimeInterface $d = null): string
{
    $n = (int)($d ?? new DateTimeImmutable('now'))->format('N');
    return $n === 7 ? 'sunday' : ($n === 6 ? 'saturday' : 'weekday');
}
const DAY_TYPES = ['weekday', 'saturday', 'sunday'];

// Record every admin change
function audit(PDO $pdo, ?int $userId, string $table, $recordId, string $action, string $details = ''): void
{
    $pdo->prepare('INSERT INTO audit_log (user_id, table_name, record_id, action, details) VALUES (?,?,?,?,?)')
        ->execute([$userId, $table, (string)$recordId, $action, mb_substr($details, 0, 500)]);
}
