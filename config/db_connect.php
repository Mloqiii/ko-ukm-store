<?php
// ============================================================
// config/db_connect.php
// Ko-UKM Online Store — Database Connection (MySQLi + PDO)
// ============================================================

// --- Database login, site address and ToyyibPay keys (never committed) ---
require_once __DIR__ . '/config.local.php';
define('DB_CHARSET', 'utf8mb4');

// --- PDO Connection (used throughout the app) ---
function getDB(): PDO {
    static $pdo = null;          // singleton — only connect once per request

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw on error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // return arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                     // real prepared stmts
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never expose raw error to end users in production
            error_log('DB Connection failed: ' . $e->getMessage());
            die('<div style="font-family:sans-serif;padding:2rem;color:#c0392b;">
                    <h2> Database Connection Error</h2>
                    <p>Could not connect to the database. Please check your XAMPP/MySQL configuration.</p>
                 </div>');
        }
    }

    return $pdo;
}

// --- Site-wide constants ---
define('SITE_NAME',     'Ko-UKM Online Store');
define('UPLOAD_PATH',   __DIR__ . '/../assets/uploads/receipts/');
define('PRODUCT_IMG',   __DIR__ . '/../assets/images/products/');
define('UPLOAD_URL',    SITE_URL . '/assets/uploads/receipts/');
define('PRODUCT_IMG_URL', SITE_URL . '/assets/images/products/');

// --- Session helper: start once ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}