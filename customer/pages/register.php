<?php
// ============================================================
// customer/pages/register.php
// Ko-UKM — Customer Registration
// ============================================================
require_once __DIR__ . '/../../config/db_connect.php';

// Redirect if already logged in
if (isset($_SESSION['customer_id'])) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$errors  = [];
$success = '';

// ── Handle POST submission ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitise inputs
    $name    = trim($_POST['customer_name']    ?? '');
    $email   = trim($_POST['customer_email']   ?? '');
    $pass    = $_POST['customer_pass']         ?? '';
    $confirm = $_POST['customer_confirm_pass'] ?? '';
    $contact = trim($_POST['customer_contact'] ?? '');
    $address = trim($_POST['customer_address'] ?? '');

    // 2. Validate
    if (empty($name))                               $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (strlen($pass) < 8)                          $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $confirm)                         $errors[] = 'Passwords do not match.';

    // 3. Check email uniqueness
    if (empty($errors)) {
        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT customer_id FROM customers WHERE customer_email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'This email is already registered. Please log in.';
        }
    }

    // 4. Insert if no errors
    if (empty($errors)) {
        $hashed = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
        $ins    = $pdo->prepare(
            'INSERT INTO customers (customer_name, customer_email, customer_pass, customer_contact, customer_address)
             VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$name, $email, $hashed, $contact, $address]);

        // Auto-login after registration
        $_SESSION['customer_id']   = $pdo->lastInsertId();
        $_SESSION['customer_name'] = $name;
        $_SESSION['customer_email']= $email;

        header('Location: ' . SITE_URL . '/index.php?welcome=1');
        exit;
    }
}

$page_title = 'Register — ' . SITE_NAME;
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="auth-page py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">

                <!-- Card -->
                <div class="auth-card card border-0 shadow-lg">
                    <div class="card-body p-4 p-md-5">

                        <!-- Logo / Title -->
                        <div class="text-center mb-4">
                            <div class="auth-icon mb-3"><i class="bi bi-person-plus-fill"></i></div>
                            <h2 class="auth-title">Create Account</h2>
                            <p class="text-muted small">Join Ko-UKM : UKM's Cooperative Online Store</p>
                        </div>

                        <!-- Error alerts -->
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <strong>Please fix the following:</strong>
                                <ul class="mb-0 mt-1 ps-3">
                                    <?php foreach ($errors as $e): ?>
                                        <li><?= htmlspecialchars($e) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Registration Form -->
                        <form method="POST" action="" novalidate>

                            <!-- Full Name -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="customer_name">
                                    <i class="bi bi-person me-1 text-primary"></i>Full Name
                                </label>
                                <input type="text" class="form-control form-control-lg" id="customer_name"
                                       name="customer_name" placeholder="e.g. Ahmad bin Abdullah"
                                       value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>" required>
                            </div>

                            <!-- Email -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="customer_email">
                                    <i class="bi bi-envelope me-1 text-primary"></i>Email Address
                                </label>
                                <input type="email" class="form-control form-control-lg" id="customer_email"
                                       name="customer_email" placeholder="e.g. ahmad@siswa.ukm.edu.my"
                                       value="<?= htmlspecialchars($_POST['customer_email'] ?? '') ?>" required>
                            </div>

                            <!-- Password row -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="customer_pass">
                                        <i class="bi bi-lock me-1 text-primary"></i>Password
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="customer_pass"
                                               name="customer_pass" placeholder="Min 8 characters" required>
                                        <button class="btn btn-outline-secondary" type="button" id="togglePass1">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="customer_confirm_pass">
                                        <i class="bi bi-lock-fill me-1 text-primary"></i>Confirm
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="customer_confirm_pass"
                                               name="customer_confirm_pass" placeholder="Repeat password" required>
                                        <button class="btn btn-outline-secondary" type="button" id="togglePass2">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Password strength indicator -->
                            <div class="mb-3">
                                <div class="progress" style="height:4px;">
                                    <div class="progress-bar" id="passStrengthBar" role="progressbar" style="width:0%"></div>
                                </div>
                                <small class="text-muted" id="passStrengthLabel"></small>
                            </div>

                            <!-- Contact -->
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="customer_contact">
                                    <i class="bi bi-telephone me-1 text-primary"></i>Contact Number <span class="text-muted fw-normal">(optional)</span>
                                </label>
                                <input type="text" class="form-control" id="customer_contact"
                                       name="customer_contact" placeholder="e.g. 0123456789"
                                       value="<?= htmlspecialchars($_POST['customer_contact'] ?? '') ?>">
                            </div>

                            <!-- Address -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold" for="customer_address">
                                    <i class="bi bi-geo-alt me-1 text-primary"></i>Delivery Address <span class="text-muted fw-normal">(optional)</span>
                                </label>
                                <textarea class="form-control" id="customer_address" name="customer_address"
                                          rows="2" placeholder="College/Faculty/Room No."><?= htmlspecialchars($_POST['customer_address'] ?? '') ?></textarea>
                            </div>

                            <!-- Submit -->
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg fw-semibold">
                                    <i class="bi bi-check-circle me-2"></i>Create My Account
                                </button>
                            </div>

                            <p class="text-center text-muted small mb-0">
                                Already have an account?
                                <a href="<?= SITE_URL ?>/customer/pages/login.php" class="text-primary fw-semibold">Sign In</a>
                            </p>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
// Toggle password visibility
function toggleVisibility(btnId, inputId) {
    document.getElementById(btnId).addEventListener('click', function () {
        const inp  = document.getElementById(inputId);
        const icon = this.querySelector('i');
        inp.type   = inp.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('bi-eye');
        icon.classList.toggle('bi-eye-slash');
    });
}
toggleVisibility('togglePass1', 'customer_pass');
toggleVisibility('togglePass2', 'customer_confirm_pass');

// Password strength meter
document.getElementById('customer_pass').addEventListener('input', function () {
    const val   = this.value;
    const bar   = document.getElementById('passStrengthBar');
    const label = document.getElementById('passStrengthLabel');
    let score   = 0;
    if (val.length >= 8)              score++;
    if (/[A-Z]/.test(val))            score++;
    if (/[0-9]/.test(val))            score++;
    if (/[^A-Za-z0-9]/.test(val))     score++;

    const levels = [
        { pct: 0,   cls: '',          text: '' },
        { pct: 25,  cls: 'bg-danger', text: 'Weak' },
        { pct: 50,  cls: 'bg-warning',text: 'Fair' },
        { pct: 75,  cls: 'bg-info',   text: 'Good' },
        { pct: 100, cls: 'bg-success',text: 'Strong' },
    ];
    const l = levels[score];
    bar.style.width    = l.pct + '%';
    bar.className      = 'progress-bar ' + l.cls;
    label.textContent  = l.text ? 'Strength: ' + l.text : '';
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>