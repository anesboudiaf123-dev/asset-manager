<?php
// Connection settings.  Copy this file to db.php and fill in YOUR values.
// db.php is in .gitignore: it must never be uploaded to GitHub.
$DB_HOST = 'localhost';          // on free hosting it is often something like sql123.example.com
$DB_USER = 'your_db_user';
$DB_PASS = 'your_db_password';
$DB_NAME = 'your_db_name';

// While building the site, set this to true to SEE errors on the screen.
// For real use keep it false: errors go to the log file instead (xampp\apache\logs\error.log).
$DEBUG = false;
ini_set('display_errors', $DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// Safer session cookie: scripts cannot read it, other sites cannot send it, and it is only
// accepted if the server created it.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Escapes text before showing it in HTML
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// One-time messages that survive a redirect
function flash($msg, $ok = true) { $_SESSION['flash'] = ['msg' => $msg, 'ok' => $ok]; }
function take_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
function go($url) { header('Location: ' . $url); exit; }

try {
    // Connects to the existing database (tables are created in phpMyAdmin, not here)
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<body style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:60px auto;padding:0 20px;color:#1c2433">';
    echo '<h1 style="font-size:24px">Cannot connect to the database</h1>';
    echo '<p>Check these three things:</p><ol>';
    echo '<li>In the XAMPP Control Panel, <b>MySQL</b> is running (green).</li>';
    echo '<li>The database <code>materials_db</code> exists in phpMyAdmin.</li>';
    echo '<li>The user and password in <code>db.php</code> are correct (XAMPP default: <code>root</code> and an empty password).</li></ol>';
    error_log($e->getMessage());
    if ($DEBUG) { echo '<details><summary>Technical detail</summary><p>' . h($e->getMessage()) . '</p></details>'; }
    exit;
}