<?php
require_once __DIR__ . '/db.php';

// Empty the session and send the person back to the login page
$_SESSION = [];
session_destroy();
go('login.php');