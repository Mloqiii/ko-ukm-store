<?php
// ============================================================
// admin/includes/admin_auth.php
// Guard: ensures only logged-in admins can access admin pages
// ============================================================
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/../../config/db_connect.php';
}
if (!isset($_SESSION['admin_id'])) {
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}