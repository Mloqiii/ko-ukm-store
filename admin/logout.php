<?php
// ============================================================
// admin/logout.php
// Ko-UKM — Destroy admin session and redirect to admin login
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';

// Only clear admin-related session data (in case a customer session
// is somehow active in the same browser, though this is unlikely
// since admin and customer use separate login systems)
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);

// If nothing else is left in the session, destroy it completely
if (empty($_SESSION)) {
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

header('Location: ' . SITE_URL . '/admin/login.php');
exit;
