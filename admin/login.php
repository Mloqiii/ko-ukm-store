<?php
// ============================================================
// admin/login.php — Ko-UKM Admin Login
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['admin_email'] ?? '');
    $pass  = $_POST['admin_pass']       ?? '';

    if ($email && $pass) {
        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE admin_email = ? LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($pass, $admin['admin_pass'])) {
            $_SESSION['admin_id']   = $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['admin_name'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid admin credentials.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff log in — Ko-UKM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..900&display=swap" rel="stylesheet">
    <link href="<?= SITE_URL ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?= SITE_URL ?>/admin/css/admin.css" rel="stylesheet">
</head>
<body class="admin-login-page">

<main class="panel panel-body">
    <p class="mb-4"><span class="brand-label">Ko-UKM</span></p>
    <h1 class="mb-4">Staff log in</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label" for="admin_email">Email</label>
            <input type="email" id="admin_email" name="admin_email" class="form-control" autocomplete="username" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label" for="admin_pass">Password</label>
            <input type="password" id="admin_pass" name="admin_pass" class="form-control" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">Log in</button>
    </form>
    <p class="mt-4 mb-0"><a href="<?= SITE_URL ?>/index.php">Back to the shop</a></p>
</main>

</body>
</html>
