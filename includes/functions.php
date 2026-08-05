<?php
/**
 * Auth & helper functions
 *
 * Permission matrix by role:
 *   admin   -> everything
 *   clerk   -> products (view/search), stock-in, stock-out
 *   manager -> dashboards and reports
 */

require_once __DIR__ . '/db.php';

/* ------------------------------------------------------------------
 * Session
 * ------------------------------------------------------------------ */

function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        set_flash('error', 'Invalid security token. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/dashboard.php');
    }
}

/* ------------------------------------------------------------------
 * Users & roles
 * ------------------------------------------------------------------ */

const ROLE_PERMISSIONS = [
    'admin'   => ['dashboard', 'products.view', 'products.manage', 'categories.manage',
                  'suppliers.manage', 'stock.manage', 'reports.view', 'users.manage',
                  'transactions.view'],
    'clerk'   => ['dashboard', 'products.view', 'products.manage', 'stock.manage',
                  'transactions.view'],
    'manager' => ['dashboard', 'products.view', 'reports.view', 'transactions.view'],
];

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function user_has_permission(?array $user, string $permission): bool
{
    if ($user === null) {
        return false;
    }
    $role = $user['role'] ?? 'clerk';
    return in_array($permission, ROLE_PERMISSIONS[$role] ?? [], true);
}

function require_login(): void
{
    start_session();
    if (current_user() === null) {
        redirect(BASE_URL . '/auth/login.php');
    }
}

function require_permission(string $permission): void
{
    require_login();
    if (!user_has_permission(current_user(), $permission)) {
        http_response_code(403);
        set_flash('error', 'You do not have permission to access that page.');
        redirect(BASE_URL . '/dashboard.php');
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'       => (int) $user['id'],
        'full_name'=> $user['full_name'],
        'username' => $user['username'],
        'role'     => $user['role'],
    ];
    audit_log('login', 'User logged in');
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function role_label(string $role): string
{
    return ['admin' => 'Administrator', 'clerk' => 'Store Clerk', 'manager' => 'Manager'][$role] ?? ucfirst($role);
}

/* ------------------------------------------------------------------
 * Flash messages
 * ------------------------------------------------------------------ */

function set_flash(string $type, string $message): void
{
    start_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    start_session();
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* ------------------------------------------------------------------
 * Redirects
 * ------------------------------------------------------------------ */

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/* ------------------------------------------------------------------
 * Output helpers
 * ------------------------------------------------------------------ */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function money($value): string
{
    $value = is_numeric($value) ? (float) $value : 0.0;
    return number_format($value, 0) . ' UGX';
}

function format_date(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : '-';
}

/* ------------------------------------------------------------------
 * Stock helpers
 * ------------------------------------------------------------------ */

function is_low_stock(array $product): bool
{
    return (int) $product['quantity'] <= (int) $product['reorder_level'];
}

/* ------------------------------------------------------------------
 * Audit log
 * ------------------------------------------------------------------ */

function audit_log(string $action, string $details = '', ?int $userId = null): void
{
    start_session();
    $user = current_user();
    $userId = $userId ?? ($user['id'] ?? null);
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    try {
        db()->prepare(
            'INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)'
        )->execute([$userId, $action, mb_substr($details, 0, 500), $ip]);
    } catch (PDOException) {
        // Never let logging break the request
    }
}
