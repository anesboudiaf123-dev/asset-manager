<?php
// Connection settings.  Copy this file to db.php and fill in YOUR values.
// db.php is in .gitignore: it must never be uploaded to GitHub.
$DB_HOST = 'sql208.infinityfree.com';
$DB_USER = 'if0_43644104';
$DB_PASS = 'YOUR_PASSWORD';
$DB_NAME = 'if0_43644104_asset';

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
