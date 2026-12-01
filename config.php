<?php
declare(strict_types=1);
// Load before any HTML output. PHP 8.1+ with PDO_SQLITE is required.
const APP_NAME = 'Django Girls Sierra Leone Portal';
const STUDENT_NAME = 'Osman Aamir Kamara';
const STUDENT_ID = '905005240';
const IDLE_TIMEOUT = 1800;
const COPYRIGHT_YEAR = '2026';
const PASSWORD_MIN = 12;
const PASSWORD_MAX_BYTES = 72; // bcrypt must never silently truncate input.
date_default_timezone_set('UTC');
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (getenv('APP_REQUIRE_HTTPS') === '1' && !$isHttps) {
    http_response_code(400);
    exit('This application requires HTTPS.');
}
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('dgsl_session');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'secure' => $isHttps,
    'httponly' => true, 'samesite' => 'Lax',
]);
start_portal_session();
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 2200000) {
    http_response_code(413); exit('The submitted form is too large.');
}
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self' data:; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

function start_portal_session(): void {
    if (!@session_start()) {
        error_log('Portal session storage is unavailable. Check session.save_path and permissions.');
        http_response_code(503);
        exit('The service is temporarily unavailable. Please contact the administrator.');
    }
}
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function field(string $key): string {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
}
function redirect(string $page): never {
    header('Location: ' . $page, true, 303);
    exit;
}
function flash(string $message): void { $_SESSION['flash'] = $message; }
function take_flash(): ?string {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_string($message) ? $message : null;
}
function csrf_token(): string {
    if (!isset($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_input(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function check_csrf(): void {
    $token = field('csrf');
    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('The form has expired or is invalid. Return to the page, refresh it and try again.');
    }
}
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) { return $pdo; }
    // Default storage is outside the served project directory.
    $path = getenv('APP_DB_PATH') ?: dirname(__DIR__) . '/auth-app-private/portal.sqlite';
    $dir = dirname($path);
    try {
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create database directory.');
        }
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY,
            first_name TEXT NOT NULL,
            last_name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL,
            last_login TEXT,
            login_count INTEGER NOT NULL DEFAULT 0 CHECK(login_count >= 0)
        )');
        $pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (
            attempt_key TEXT PRIMARY KEY,
            attempts INTEGER NOT NULL,
            window_start INTEGER NOT NULL
        )');
        $pdo->exec('PRAGMA foreign_keys=ON');
        $columns = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
        foreach (['role'=>"TEXT NOT NULL DEFAULT 'member'",'bio'=>"TEXT NOT NULL DEFAULT ''",'interests'=>"TEXT NOT NULL DEFAULT ''",'photo'=>"TEXT NOT NULL DEFAULT ''",'active'=>"INTEGER NOT NULL DEFAULT 1"] as $column=>$definition) {
            if (!in_array($column,$columns,true)) $pdo->exec("ALTER TABLE users ADD COLUMN $column $definition");
        }
        $pdo->exec(file_get_contents(__DIR__.'/modules.sql'));
        return $pdo;
    } catch (Throwable $exception) {
        error_log('Portal database initialisation failed: ' . $exception->getMessage());
        http_response_code(503);
        exit('The service is temporarily unavailable. Please contact the administrator.');
    }
}
function end_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000, 'path' => $params['path'],
            'domain' => $params['domain'], 'secure' => $params['secure'],
            'httponly' => $params['httponly'], 'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}
function expire_idle_session(): void {
    if (!isset($_SESSION['user_id'])) { return; }
    if (time() - (int)($_SESSION['last_activity'] ?? 0) >= IDLE_TIMEOUT) {
        end_session();
        session_id('');
        start_portal_session();
        session_regenerate_id(true);
        flash('Your session expired after 30 minutes of inactivity. Please log in again.');
    } else {
        $_SESSION['last_activity'] = time();
    }
}
function current_user(): ?array {
    if (!isset($_SESSION['user_id']) || !is_int($_SESSION['user_id'])) { return null; }
    $stmt = db()->prepare('SELECT id, first_name, last_name, email, created_at, last_login, login_count, role, bio, interests, photo FROM users WHERE id = :id AND active=1');
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) { unset($_SESSION['user_id']); return null; }
    return $user;
}
function require_login(): array {
    $user = current_user();
    if (!$user) { flash('Please log in to access your dashboard.'); redirect('login.php'); }
    return $user;
}
function valid_name(string $name): bool {
    return strlen($name) <= 150 && preg_match("/^[\p{L}\p{M}]+(?:[ '\x{2019}-][\p{L}\p{M}]+)*$/u", $name) === 1;
}
function stamp(?string $value): string {
    if (!$value) { return 'First login'; }
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))->format('d M Y, H:i') . ' UTC';
}
// Bound repeated login attempts by direct client IP. Proxy headers are deliberately not trusted.
function rate_key(): string { return hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local'); }
function rate_limited(): bool {
    $s = db()->prepare('SELECT attempts, window_start FROM login_attempts WHERE attempt_key = ?');
    $s->execute([rate_key()]); $r = $s->fetch();
    return $r && (int)$r['window_start'] > time() - 900 && (int)$r['attempts'] >= 30;
}
function count_login_attempt(): void {
    $now = time();
    $cleanup = db()->prepare('DELETE FROM login_attempts WHERE window_start <= ?');
    $cleanup->execute([$now - 900]);
    $s = db()->prepare('INSERT INTO login_attempts (attempt_key, attempts, window_start) VALUES (?, 1, ?)
        ON CONFLICT(attempt_key) DO UPDATE SET attempts = attempts + 1');
    $s->execute([rate_key(), $now]);
}
expire_idle_session();
