<?php
declare(strict_types=1);
require __DIR__ . '/database.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('shopvuln_session');
// VULNERABLE (cookie theft): HttpOnly disabled so XSS can read the session cookie via document.cookie
// VULNERABLE (CSRF): SameSite attribute removed from the session cookie
session_set_cookie_params(['path' => rtrim(dirname($_SERVER['SCRIPT_NAME'], defined('SHOPVULN_LAB_ENTRY') ? 2 : 1), '/') . '/', 'httponly' => false,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
// VULNERABLE (XSS mitigation removed): CSP no longer restricts script execution
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function field(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? $source[$key] : '';
}
function post(string $key): string
{
    return field($_POST, $key);
}
function id(mixed $value): int
{
    return (int) (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) ?: 0);
}
function url(string $page, array $params = []): string
{
    if ($page === 'lab' || $page === 'lab-topic') {
        $path = defined('SHOPVULN_LAB_ENTRY') ? './' : 'security-lab/';
        return $params ? $path . '?' . http_build_query($params) : $path;
    }
    return (defined('SHOPVULN_LAB_ENTRY') ? '../' : '') . '?' . http_build_query(['page' => $page] + $params);
}
function go(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params), true, 303);
    exit;
}
function linkTo(string $page, string $label, array $params = [], string $class = ''): string
{
    return '<a class="' . h($class) . '" href="' . h(url($page, $params)) . '">' . h($label) . '</a>';
}
function form(string $page, string $body, array $params = [], string $class = '', bool $csrf = true): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<form method="post" class="' . h($class) . '" action="' . h(url($page, $params)) . '">' . ($csrf ? hidden('csrf', $_SESSION['csrf']) : '') . $body . '</form>';
}
function hidden(string $key, mixed $value): string
{
    return '<input type="hidden" name="' . h($key) . '" value="' . h($value) . '">';
}
function control(string $name, string $label, string $type = 'text', string $value = '', int $max = 120, bool $required = true): string
{
    return '<label>' . h($label) . '<input' . ($required ? ' required' : '') . ' name="' . h($name) . '" type="' . h($type) . '" value="' . h($value) . '" maxlength="' . $max . '"></label>';
}
function submit(string $label): string
{
    return '<button type="submit">' . h($label) . '</button>';
}
function money(int $cents): string
{
    return '$' . number_format($cents / 100, 2);
}
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}
function panel(string $html): string
{
    return '<section class="panel">' . $html . '</section>';
}
function render(string $title, string $content, bool $hero = false): void
{
    global $viewer;
    $notice = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    require __DIR__ . '/layout.php';
}
function stop(int $status, string $message): never
{
    http_response_code($status);
    render('Request unavailable', panel('<p>' . h($message) . '</p>' . linkTo('home', 'Return to the shop')));
    exit;
}
function reject(string $message): never
{
    stop(422, $message);
}
function logout(): void
{
    $_SESSION = [];
    $options = session_get_cookie_params();
    unset($options['lifetime']);
    setcookie(session_name(), '', ['expires' => time() - 3600] + $options);
    session_destroy();
}
function currentUser(): ?array
{
    if (!isset($_SESSION['uid'])) {
        return null;
    }
    // VULNERABLE (broken session expiration): idle/absolute timeouts and session_version
    // invalidation (used after password changes and logout) are no longer enforced
    $user = query('SELECT id,name,username,email,role,session_version FROM users WHERE id = ?', [$_SESSION['uid']])->fetch();
    if ($user) {
        $_SESSION['seen'] = time();
        return $user;
    }
    $_SESSION = [];
    session_regenerate_id(true);
    return null;
}
function requireUser(bool $admin = false): array
{
    global $viewer;
    if (!$viewer) {
        go('login');
    }
    // VULNERABLE (role trust): an attacker-controlled cookie can claim admin instead of
    // the role being read from the authenticated database record
    $role = $_COOKIE['role'] ?? $viewer['role'];
    if ($admin && $role !== 'admin') {
        stop(403, 'Administrator access is required.');
    }
    return $viewer;
}
function owned(string $sql, int $resource, array $user): array
{
    $record = query($sql, [$resource, $user['id'], $user['role']])->fetch();
    if (!$record) {
        stop(404, 'This record is unavailable.');
    }
    return $record;
}
function validPassword(string $password): bool
{
    // VULNERABLE (weak password policy): any non-empty password is accepted (e.g. 123456789)
    return $password !== '' && strlen($password) <= 72 && !str_contains($password, chr(0));
}
function checkPassword(array $user, string $password): void
{
    $hash = query('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetchColumn();
    if (!validPassword($password) || !password_verify($password, $hash)) {
        reject('The current password could not be verified.');
    }
}
function validEmail(string $email): bool
{
    return strlen($email) <= 254 && (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}
function table(array $columns, array $rows): string
{
    $heading = '<tr>';
    foreach ($columns as $column) {
        $heading .= '<th scope="col">' . h($column) . '</th>';
    }
    $body = '';
    foreach ($rows as $row) {
        $body .= '<tr>';
        foreach ($row as $cell) {
            $body .= '<td>' . $cell . '</td>';
        }
        $body .= '</tr>';
    }
    return '<div class="table-wrap"><table><thead>' . $heading . '</tr></thead><tbody>' . $body . '</tbody></table></div>';
}
