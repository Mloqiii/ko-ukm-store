<?php
// ============================================================
// admin/pages/add_product.php — Add New Product
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$pdo    = getDB();
$errors = [];

// Fetch categories for dropdown
$cats = $pdo->query('SELECT * FROM categories ORDER BY cat_title')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['product_title']    ?? '');
    $cat_id   = (int)($_POST['cat_id']          ?? 0);
    $price    = (float)($_POST['product_price'] ?? 0);
    $stock    = (int)($_POST['product_stock']   ?? 0);
    $desc     = trim($_POST['product_desc']     ?? '');
    $keywords = trim($_POST['product_keywords'] ?? '');

    if (!$title)       $errors[] = 'Product title is required.';
    if ($cat_id <= 0)  $errors[] = 'Please select a category.';
    if ($price <= 0)   $errors[] = 'Price must be greater than 0.';
    if ($stock < 0)    $errors[] = 'Stock cannot be negative.';

    // Handle image upload
    $image = 'default.png';
    if (!empty($_FILES['product_image']['name'])) {
        $file    = $_FILES['product_image'];
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $mime    = $finfo->file($file['tmp_name']);

        if (!in_array($mime, $allowed)) {
            $errors[] = 'Product image must be JPG, PNG, GIF, or WebP.';
        } elseif ($file['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Image must be under 3MB.';
        } else {
            $ext   = pathinfo($file['name'], PATHINFO_EXTENSION);
            $image = 'product_' . time() . '_' . uniqid() . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], PRODUCT_IMG . $image)) {
                $errors[] = 'Failed to upload image.';
                $image    = 'default.png';
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO products (cat_id, product_title, product_image, product_price, product_desc, product_keywords, product_stock)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$cat_id, $title, $image, $price, $desc, $keywords, $stock]);
        header('Location: products.php?saved=1');
        exit;
    }
}

$admin_title = 'Add Product';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="products.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
    <h4 class="fw-bold mb-0">Add New Product</h4>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-semibold">Product Title <span class="text-danger">*</span></label>
                    <input type="text" name="product_title" class="form-control"
                           value="<?= htmlspecialchars($_POST['product_title'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                    <select name="cat_id" class="form-select" required>
                        <option value="">Select category…</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= $c['cat_id'] ?>" <?= (($_POST['cat_id'] ?? '') == $c['cat_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['cat_title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Price (RM) <span class="text-danger">*</span></label>
                    <input type="number" name="product_price" class="form-control" step="0.01" min="0.01"
                           value="<?= htmlspecialchars($_POST['product_price'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Stock Quantity <span class="text-danger">*</span></label>
                    <input type="number" name="product_stock" class="form-control" min="0"
                           value="<?= htmlspecialchars($_POST['product_stock'] ?? 0) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Product Image</label>
                    <input type="file" name="product_image" class="form-control" accept="image/*" id="imgInput">
                    <div class="form-text">JPG/PNG/GIF/WebP, max 3MB</div>
                </div>
                <div class="col-12 text-center">
                    <img id="imgPreview" src="" class="img-fluid rounded border d-none" style="max-height:150px;">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="product_desc" class="form-control" rows="3"><?= htmlspecialchars($_POST['product_desc'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Keywords</label>
                    <input type="text" name="product_keywords" class="form-control" placeholder="e.g. notebook, stationery, ukm"
                           value="<?= htmlspecialchars($_POST['product_keywords'] ?? '') ?>">
                    <div class="form-text">Comma-separated for search</div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-circle me-2"></i>Save Product
                    </button>
                    <a href="products.php" class="btn btn-outline-secondary px-4">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('imgInput').addEventListener('change', function () {
    const img = document.getElementById('imgPreview');
    if (this.files && this.files[0]) {
        const r = new FileReader();
        r.onload = e => { img.src = e.target.result; img.classList.remove('d-none'); };
        r.readAsDataURL(this.files[0]);
    }
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>