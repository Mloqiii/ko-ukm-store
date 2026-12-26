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

<main class="py-5">
<div class="container">
    <div class="form-page">
        <h1 class="mb-4">Create an account</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $e): ?><p class="mb-1"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label" for="customer_name">Full name</label>
                <input type="text" class="form-control" id="customer_name" name="customer_name" autocomplete="name"
                       value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="customer_email">Email</label>
                <input type="email" class="form-control" id="customer_email" name="customer_email" autocomplete="email"
                       value="<?= htmlspecialchars($_POST['customer_email'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="customer_pass">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="customer_pass" name="customer_pass" autocomplete="new-password"
                           minlength="8" aria-describedby="passHelp" required>
                    <button class="btn btn-quiet" type="button" data-show-password="customer_pass" aria-label="Show password">Show</button>
                </div>
                <div class="strength" aria-hidden="true"><span id="passStrengthBar"></span></div>
                <div id="passHelp" class="form-text">At least 8 characters. <span id="passStrengthLabel" aria-live="polite"></span></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="customer_confirm_pass">Repeat password</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="customer_confirm_pass" name="customer_confirm_pass" autocomplete="new-password" required>
                    <button class="btn btn-quiet" type="button" data-show-password="customer_confirm_pass" aria-label="Show password">Show</button>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="customer_contact">Phone number <span class="fw-normal text-muted">(optional)</span></label>
                <input type="tel" class="form-control" id="customer_contact" name="customer_contact" autocomplete="tel"
                       value="<?= htmlspecialchars($_POST['customer_contact'] ?? '') ?>">
            </div>
            <div class="mb-4">
                <label class="form-label" for="customer_address">Delivery address <span class="fw-normal text-muted">(optional)</span></label>
                <textarea class="form-control" id="customer_address" name="customer_address" rows="2" aria-describedby="addressHelp"><?= htmlspecialchars($_POST['customer_address'] ?? '') ?></textarea>
                <div id="addressHelp" class="form-text">For example, your college and room number.</div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100">Create account</button>
        </form>
        <p class="mt-4 mb-0">Already have an account? <a href="<?= SITE_URL ?>/customer/pages/login.php">Log in</a></p>
    </div>
</div>
</main>

<script>
document.getElementById('customer_pass').addEventListener('input', function () {
    const score = [this.value.length >= 8, /[A-Z]/.test(this.value), /[0-9]/.test(this.value), /[^A-Za-z0-9]/.test(this.value)].filter(Boolean).length;
    document.getElementById('passStrengthBar').style.width = score * 25 + '%';
    document.getElementById('passStrengthLabel').textContent = this.value ? 'Strength: ' + ['weak', 'weak', 'fair', 'good', 'strong'][score] + '.' : '';
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
