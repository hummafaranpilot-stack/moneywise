<?php
// Long-lived session cookie (1 year) — once logged in on a device, stay logged in
// instead of being asked again on every visit.
$_ONE_YEAR = 60 * 60 * 24 * 365;
ini_set('session.gc_maxlifetime', $_ONE_YEAR);
session_set_cookie_params([
    'lifetime' => $_ONE_YEAR,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);
// Keep sessions in our own folder (data/ is web-denied). In the shared default
// folder, other sites' cleanup deleted them after ~24 minutes and logged us out.
$_SESSION_DIR = __DIR__ . '/../data/sessions';
if (!is_dir($_SESSION_DIR)) @mkdir($_SESSION_DIR, 0700, true);
if (is_dir($_SESSION_DIR) && is_writable($_SESSION_DIR)) session_save_path($_SESSION_DIR);
session_start();
// Refresh the cookie's expiry on every request so it keeps sliding forward.
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), $_COOKIE[session_name()], ['expires' => time() + $_ONE_YEAR, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
}

define('ADMIN_PASSWORD', 'password1122');

/** The admin password: the one set on the CRM Settings page, else the built-in one above. */
function admin_password_ok($pw) {
    require_once __DIR__ . '/store.php';
    $hash = app_settings()['passwordHash'] ?? '';
    return $hash !== '' ? password_verify((string) $pw, $hash) : hash_equals(ADMIN_PASSWORD, (string) $pw);
}

/** For pages rendered in a browser — redirects to the login form. */
function require_login() {
    if (empty($_SESSION['mw_admin'])) {
        header('Location: /login.php');
        exit;
    }
}

/** For JSON API endpoints — returns a 401 instead of redirecting. */
function require_login_api() {
    if (defined('MW_STATS_API')) return;   // stats-api-public.php checked its own key already
    if (empty($_SESSION['mw_admin'])) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'not authenticated']);
        exit;
    }
}
