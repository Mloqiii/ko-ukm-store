<?php
// ============================================================
// customer/pages/login.php
// Ko-UKM — Customer Login
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';

// Already logged in? Go home
if (isset($_SESSION['customer_id'])) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error   = '';
$email   = '';

// ── Handle POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['customer_email'] ?? '');
    $pass  = $_POST['customer_pass']       ?? '';

    // Basic validation
    if (empty($email) || empty($pass)) {
        $error = 'Please enter both email and password.';
    } else {
        $pdo  = getDB();
        // Fetch customer by email (prepared statement — prevents SQL injection)
        $stmt = $pdo->prepare(
            'SELECT customer_id, customer_name, customer_email, customer_pass
             FROM customers WHERE customer_email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $customer = $stmt->fetch();

        if ($customer && password_verify($pass, $customer['customer_pass'])) {
            //  Valid credentials — start session
            $_SESSION['customer_id']    = $customer['customer_id'];
            $_SESSION['customer_name']  = $customer['customer_name'];
            $_SESSION['customer_email'] = $customer['customer_email'];

            // Redirect to intended page or home
            $redirect = $_GET['redirect'] ?? '';
            // Only return to pages on this site, never to an outside address
            if (!str_starts_with($redirect, SITE_URL . '/')) $redirect = SITE_URL . '/index.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            // Generic message avoids revealing whether email exists
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

$page_title = 'Login — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="py-5">
<div class="container">
    <div class="form-page">
        <h1 class="mb-4">Log in</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label" for="customer_email">Email</label>
                <input type="email" class="form-control" id="customer_email" name="customer_email" autocomplete="email"
                       value="<?= htmlspecialchars($email) ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="customer_pass">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="customer_pass" name="customer_pass" autocomplete="current-password" required>
                    <button class="btn btn-quiet" type="button" data-show-password="customer_pass" aria-label="Show password">Show</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100">Log in</button>
        </form>
        <p class="mt-4 mb-0">New here? <a href="<?= SITE_URL ?>/customer/pages/register.php">Create an account</a></p>
    </div>
</div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
