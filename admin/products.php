<?php
// ============================================================
// admin/pages/products.php — Product CRUD List
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$pdo = getDB();

// Delete product
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Remove image file too
    $img = $pdo->prepare('SELECT product_image FROM products WHERE product_id = ?');
    $img->execute([$del_id]);
    $row = $img->fetch();
    if ($row && $row['product_image'] !== 'default.png') {
        @unlink(PRODUCT_IMG . $row['product_image']);
    }
    $pdo->prepare('DELETE FROM products WHERE product_id = ?')->execute([$del_id]);
    header('Location: products.php?deleted=1');
    exit;
}

// Fetch all products
$products = $pdo->query(
    'SELECT p.*, c.cat_title FROM products p
     JOIN categories c ON p.cat_id = c.cat_id
     ORDER BY p.product_id DESC'
)->fetchAll();

$admin_title = 'Products';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Products</h4>
    <a href="add_product.php" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>Add Product</a>
</div>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Product deleted. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_GET['saved'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Product saved successfully. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="productsTable">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">#</th>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td class="ps-3 text-muted small"><?= $p['product_id'] ?></td>
                <td>
                    <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>"
                         onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.png'"
                         style="width:48px;height:48px;object-fit:cover;border-radius:6px;">
                </td>
                <td class="fw-semibold small"><?= htmlspecialchars($p['product_title']) ?></td>
                <td><span class="badge bg-primary"><?= htmlspecialchars($p['cat_title']) ?></span></td>
                <td>RM <?= number_format($p['product_price'], 2) ?></td>
                <td>
                    <span class="badge bg-<?= $p['product_stock'] <= 5 ? 'danger' : ($p['product_stock'] <= 20 ? 'warning text-dark' : 'success') ?>">
                        <?= $p['product_stock'] ?>
                    </span>
                </td>
                <td>
                    <a href="edit_product.php?id=<?= $p['product_id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <a href="products.php?delete=<?= $p['product_id'] ?>"
                       class="btn btn-sm btn-outline-danger"
                       onclick="return confirm('Delete this product?')">
                        <i class="bi bi-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>