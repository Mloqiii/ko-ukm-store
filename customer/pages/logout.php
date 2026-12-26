<?php
// ============================================================
// customer/pages/logout.php
// Ko-UKM — Destroy session and redirect to login
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';

// Destroy all session data
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: ' . SITE_URL . '/customer/pages/login.php');
exit;