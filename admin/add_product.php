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

<p class="mb-2"><a href="products.php">Back to products</a></p>
<div class="page-head"><h1>Add product</h1></div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $e): ?><p class="mb-1"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="panel panel-body" style="max-width:46rem">
    <div class="row g-3">
        <div class="col-md-7">
            <label class="form-label" for="product_title">Name</label>
            <input type="text" id="product_title" name="product_title" class="form-control" maxlength="200"
                   value="<?= htmlspecialchars($_POST['product_title'] ?? '') ?>" required>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="cat_id">Category</label>
            <select id="cat_id" name="cat_id" class="form-select" required>
                <option value="">Choose one</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?= $c['cat_id'] ?>" <?= ($_POST['cat_id'] ?? '') == $c['cat_id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['cat_title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6">
            <label class="form-label" for="product_price">Price (RM)</label>
            <input type="number" id="product_price" name="product_price" class="form-control" step="0.01" min="0.01"
                   value="<?= htmlspecialchars($_POST['product_price'] ?? '') ?>" required>
        </div>
        <div class="col-6">
            <label class="form-label" for="product_stock">Stock</label>
            <input type="number" id="product_stock" name="product_stock" class="form-control" min="0"
                   value="<?= htmlspecialchars($_POST['product_stock'] ?? '0') ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="imgInput">Photo</label>
            <div class="d-flex align-items-center gap-3">
                <img id="imgPreview" src="<?= PRODUCT_IMG_URL . 'default.png' ?>" alt="" class="thumb" style="width:88px;height:88px"
                     onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'">
                <div class="flex-fill">
                    <input type="file" id="imgInput" name="product_image" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" aria-describedby="imgHelp">
                    <div id="imgHelp" class="form-text">JPG, PNG, GIF or WebP, up to 3 MB. A white background looks best on the shelf.</div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <label class="form-label" for="product_desc">Description</label>
            <textarea id="product_desc" name="product_desc" class="form-control" rows="3"><?= htmlspecialchars($_POST['product_desc'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="product_keywords">Search words</label>
            <input type="text" id="product_keywords" name="product_keywords" class="form-control" maxlength="255" aria-describedby="keyHelp"
                   value="<?= htmlspecialchars($_POST['product_keywords'] ?? '') ?>">
            <div id="keyHelp" class="form-text">Separate with commas. Shoppers who type these will find the product.</div>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save product</button>
            <a href="products.php" class="btn btn-quiet">Cancel</a>
        </div>
    </div>
</form>

<script>
document.getElementById('imgInput').addEventListener('change', function () {
    if (this.files[0]) document.getElementById('imgPreview').src = URL.createObjectURL(this.files[0]);
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
