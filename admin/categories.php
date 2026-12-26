<?php
// ============================================================
// admin/pages/categories.php — Category CRUD
// ============================================================
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$pdo    = getDB();
$errors = [];
$msg    = '';

// Add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cat'])) {
    $title = trim($_POST['cat_title'] ?? '');
    if (!$title) {
        $errors[] = 'Category name is required.';
    } else {
        try {
            $pdo->prepare('INSERT INTO categories (cat_title) VALUES (?)')->execute([$title]);
            $msg = 'Category added!';
        } catch (PDOException $e) {
            $errors[] = 'Category name already exists.';
        }
    }
}

// Delete category
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Check if products exist
    $count = $pdo->prepare('SELECT COUNT(*) FROM products WHERE cat_id = ?');
    $count->execute([$del_id]);
    if ($count->fetchColumn() > 0) {
        $errors[] = 'Cannot delete: category has products.';
    } else {
        $pdo->prepare('DELETE FROM categories WHERE cat_id = ?')->execute([$del_id]);
        $msg = 'Category deleted.';
    }
}

$cats = $pdo->query('SELECT c.*, COUNT(p.product_id) as prod_count FROM categories c LEFT JOIN products p ON c.cat_id = p.cat_id GROUP BY c.cat_id ORDER BY c.cat_title')->fetchAll();

$admin_title = 'Categories';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="page-head"><h1>Categories</h1></div>

<?php if ($msg): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($errors[0]) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="panel table-responsive">
            <table class="table">
                <thead><tr><th>Category</th><th class="text-end">Products</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($cats as $c): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($c['cat_title']) ?></td>
                    <td class="num text-end"><?= $c['prod_count'] ?></td>
                    <td class="text-end">
                        <?php if ($c['prod_count'] == 0): ?>
                            <a href="categories.php?delete=<?= $c['cat_id'] ?>" class="btn-remove" aria-label="Delete <?= htmlspecialchars($c['cat_title']) ?>"
                               onclick="return confirm('Delete this category?')">Delete</a>
                        <?php else: ?>
                            <span class="text-muted">In use</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-5">
        <form method="POST" class="panel panel-body">
            <h2 class="mb-3">Add a category</h2>
            <label class="form-label" for="cat_title">Name</label>
            <input type="text" id="cat_title" name="cat_title" class="form-control mb-3" maxlength="100" required>
            <button type="submit" name="add_cat" class="btn btn-primary">Add category</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
