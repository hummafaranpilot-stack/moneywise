<?php
// Ends the admin session and goes back to the login page.
require_once __DIR__ . '/includes/auth.php';
$_SESSION = [];
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
header('Location: /login.php');
