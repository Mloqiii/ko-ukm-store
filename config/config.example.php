<?php
// Copy this file to config.local.php and fill in your own values.
// config.local.php is ignored by Git, so real keys stay on your computer.

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP default: empty password
define('DB_NAME', 'ko_ukm');

// No slash at the end. Use a public address (such as ngrok) to receive payment callbacks.
define('SITE_URL', 'http://localhost/ko-ukm-store');

// From your own sandbox account at https://dev.toyyibpay.com
define('TOYYIBPAY_SECRET_KEY',    'your-sandbox-secret-key');
define('TOYYIBPAY_CATEGORY_CODE', 'your-category-code');
