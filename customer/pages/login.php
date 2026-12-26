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
            $redirect = $_GET['redirect'] ?? (SITE_URL . '/index.php');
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

<main class="auth-page py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">

                <div class="auth-card card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">

                        <!-- Header -->
                        <div class="text-center mb-4">
                            <div class="auth-icon mb-3"><i class="bi bi-bag-heart-fill"></i></div>
                            <h2 class="auth-title">Welcome Back</h2>
                            <p class="text-muted small">Sign in to your Ko-UKM account</p>
                        </div>

                        <!-- Error -->
                        <?php if ($error): ?>
                            <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                                <i class="bi bi-shield-exclamation flex-shrink-0"></i>
                                <div><?= htmlspecialchars($error) ?></div>
                            </div>
                        <?php endif; ?>

                        <!-- Welcome back banner (after registration) -->
                        <?php if (isset($_GET['registered'])): ?>
                            <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                                <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                                <div>Account created! Please log in.</div>
                            </div>
                        <?php endif; ?>

                        <!-- Login Form -->
                        <form method="POST" action="" novalidate>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="customer_email">
                                    <i class="bi bi-envelope me-1 text-primary"></i>Email Address
                                </label>
                                <input type="email" class="form-control form-control-lg" id="customer_email"
                                       name="customer_email"
                                       value="<?= htmlspecialchars($email) ?>"
                                       placeholder="your@email.com" autofocus required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold" for="customer_pass">
                                    <i class="bi bi-lock me-1 text-primary"></i>Password
                                </label>
                                <div class="input-group">
                                    <input type="password" class="form-control form-control-lg" id="customer_pass"
                                           name="customer_pass" placeholder="••••••••" required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePass">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                                </button>
                            </div>

                            <p class="text-center text-muted small mb-0">
                                No account yet?
                                <a href="<?= SITE_URL ?>/customer/pages/register.php" class="text-primary fw-semibold">Create one free</a>
                            </p>
                        </form>

                        <!-- Divider -->
                        <div class="divider-text my-3">
                            <span class="text-muted small px-2"></span>
                        </div>

                        <!-- Admin link -->
                        <div class="text-center">
                            <a href="<?= SITE_URL ?>/admin/login.php" class="text-muted small">
                                <i class="bi bi-shield-lock me-1"></i>Admin Login
                            </a>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
// Toggle password visibility
document.getElementById('togglePass').addEventListener('click', function () {
    const inp  = document.getElementById('customer_pass');
    const icon = this.querySelector('i');
    inp.type   = inp.type === 'password' ? 'text' : 'password';
    icon.classList.toggle('bi-eye');
    icon.classList.toggle('bi-eye-slash');
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>