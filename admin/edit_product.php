<?php
// ============================================================
// admin/pages/edit_product.php — Edit Existing Product
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$pdo = getDB();
$id  = (int)($_GET['id'] ?? 0);

// Fetch product
$stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

$cats   = $pdo->query('SELECT * FROM categories ORDER BY cat_title')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['product_title']    ?? '');
    $cat_id   = (int)($_POST['cat_id']          ?? 0);
    $price    = (float)($_POST['product_price'] ?? 0);
    $stock    = (int)($_POST['product_stock']   ?? 0);
    $desc     = trim($_POST['product_desc']     ?? '');
    $keywords = trim($_POST['product_keywords'] ?? '');

    if (!$title)      $errors[] = 'Title required.';
    if ($cat_id <= 0) $errors[] = 'Category required.';
    if ($price <= 0)  $errors[] = 'Price must be > 0.';

    // Handle optional new image
    $image = $product['product_image']; // keep existing
    if (!empty($_FILES['product_image']['name'])) {
        $file    = $_FILES['product_image'];
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $mime    = $finfo->file($file['tmp_name']);

        if (!in_array($mime, $allowed)) {
            $errors[] = 'Image must be JPG, PNG, GIF, or WebP.';
        } else {
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_name = 'product_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], PRODUCT_IMG . $new_name)) {
                // Delete old image if not default
                if ($image !== 'default.png') @unlink(PRODUCT_IMG . $image);
                $image = $new_name;
            } else {
                $errors[] = 'Failed to upload image.';
            }
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(
            'UPDATE products SET cat_id=?, product_title=?, product_image=?,
             product_price=?, product_desc=?, product_keywords=?, product_stock=?
             WHERE product_id=?'
        );
        $upd->execute([$cat_id, $title, $image, $price, $desc, $keywords, $stock, $id]);
        header('Location: products.php?saved=1');
        exit;
    }

    // Repopulate $product with posted values for re-display
    $product = array_merge($product, compact('title','cat_id','price','stock','desc','keywords'));
}

$admin_title = 'Edit Product';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="products.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
    <h4 class="fw-bold mb-0">Edit Product #<?= $id ?></h4>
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
                           value="<?= htmlspecialchars($product['product_title']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                    <select name="cat_id" class="form-select" required>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= $c['cat_id'] ?>" <?= $c['cat_id'] == $product['cat_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['cat_title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Price (RM) <span class="text-danger">*</span></label>
                    <input type="number" name="product_price" class="form-control" step="0.01"
                           value="<?= $product['product_price'] ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Stock Quantity</label>
                    <input type="number" name="product_stock" class="form-control" min="0"
                           value="<?= $product['product_stock'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Change Image</label>
                    <input type="file" name="product_image" class="form-control" accept="image/*" id="imgInput">
                    <div class="mt-2">
                        <img id="imgPreview"
                             src="<?= PRODUCT_IMG_URL . htmlspecialchars($product['product_image']) ?>"
                             onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"
                             class="rounded border" style="height:80px;object-fit:cover;">
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="product_desc" class="form-control" rows="3"><?= htmlspecialchars($product['product_desc'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Keywords</label>
                    <input type="text" name="product_keywords" class="form-control"
                           value="<?= htmlspecialchars($product['product_keywords'] ?? '') ?>">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-2"></i>Update Product</button>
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
        r.onload = e => { img.src = e.target.result; };
        r.readAsDataURL(this.files[0]);
    }
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>