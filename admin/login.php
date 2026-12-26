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
    <title>Admin Login — Ko-UKM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= SITE_URL ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?= SITE_URL ?>/admin/css/admin.css" rel="stylesheet">
</head>
<body class="admin-login-page">

<div class="container-fluid min-vh-100 d-flex align-items-center justify-content-center">
    <div class="col-sm-8 col-md-5 col-lg-4">
        <div class="card border-0 shadow-lg">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <div class="admin-icon mb-3"><i class="bi bi-shield-lock-fill"></i></div>
                    <h3 class="fw-bold">Admin Portal</h3>
                    <p class="text-muted small">Ko-UKM Store Management</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger small"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Admin Email</label>
                        <input type="email" name="admin_email" class="form-control" placeholder="admin@koukm.edu.my" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Password</label>
                        <input type="password" name="admin_pass" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-dark btn-lg fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Admin Login
                        </button>
                    </div>
                </form>

                <div class="text-center mt-3">
                    <a href="<?= SITE_URL ?>/index.php" class="text-muted small">← Back to Store</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>