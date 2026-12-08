<?php
// Login helpers. Every protected page starts with: require_once 'auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lang.php';

// If someone scans a QR label while logged out, remember which item they wanted
function remember_item() {
    if (basename($_SERVER['SCRIPT_NAME']) === 'item.php' && isset($_GET['s']) && is_string($_GET['s']) && strlen($_GET['s']) < 120) {
        $_SESSION['return_to'] = 'item.php?s=' . rawurlencode($_GET['s']);
    }
}

// Automatic logout after 30 minutes without any click
define('IDLE_LIMIT', 600);
if (!empty($_SESSION['user'])) {
    if (isset($_SESSION['last']) && time() - $_SESSION['last'] > IDLE_LIMIT) {
        unset($_SESSION['user'], $_SESSION['last'], $_SESSION['csrf']);
        session_regenerate_id(true);
        flash(t('session_expired'), false);
        remember_item();
        if (basename($_SERVER['SCRIPT_NAME']) !== 'login.php') { go('login.php'); }
    } else {
        $_SESSION['last'] = time();
    }
}

// A secret code inside each form, so other websites cannot submit it for you
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_check() {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(400); exit(t('err_form')); }
}

// Any logged-in person (admin or user)
function require_login() {
    if (empty($_SESSION['user'])) { remember_item(); go('login.php'); }
    // Just logged in and a scanned item is waiting: open it now
    if (!empty($_SESSION['return_to']) && basename($_SERVER['SCRIPT_NAME']) !== 'item.php') {
        $to = $_SESSION['return_to']; unset($_SESSION['return_to']);
        if (strpos($to, 'item.php?s=') === 0) { go($to); }
    }
}

// Admin only. A normal user who types the URL is blocked here, in PHP.
function require_admin() {
    require_login();
    if ($_SESSION['user']['role'] !== 'admin') { http_response_code(403); exit(t('err_denied')); }
}