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

<div class="page-head">
    <h1>Products</h1>
    <a href="add_product.php" class="btn btn-primary">Add product</a>
</div>

<?php if (isset($_GET['deleted'])): ?><div class="alert alert-success" role="status">Product deleted.</div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-success" role="status">Product saved.</div><?php endif; ?>

<div class="panel table-responsive">
    <table class="table">
        <thead><tr><th>Product</th><th>Category</th><th class="text-end">Price</th><th class="text-end">Stock</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
            <td>
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>" alt="" class="thumb"
                         onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'">
                    <span class="fw-semibold"><?= htmlspecialchars($p['product_title']) ?></span>
                </div>
            </td>
            <td><?= htmlspecialchars($p['cat_title']) ?></td>
            <td class="num text-end text-nowrap">RM <?= number_format($p['product_price'], 2) ?></td>
            <td class="num text-end text-nowrap <?= $p['product_stock'] <= 5 ? 'low' : '' ?>"><?= $p['product_stock'] ?><?= $p['product_stock'] <= 5 ? ' (low)' : '' ?></td>
            <td class="text-end text-nowrap">
                <a href="edit_product.php?id=<?= $p['product_id'] ?>" class="btn btn-quiet btn-sm" aria-label="Edit <?= htmlspecialchars($p['product_title']) ?>">Edit</a>
                <a href="products.php?delete=<?= $p['product_id'] ?>" class="btn-remove ms-2" aria-label="Delete <?= htmlspecialchars($p['product_title']) ?>"
                   onclick="return confirm('Delete this product? Its past orders are deleted too.')">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
