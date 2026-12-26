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

<h4 class="fw-bold mb-4">Categories</h4>

<?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errors[0]) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Add New Category</h6>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name</label>
                        <input type="text" name="cat_title" class="form-control" placeholder="e.g. Electronics" required>
                    </div>
                    <button type="submit" name="add_cat" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-2"></i>Add Category
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th class="ps-3">#</th><th>Category</th><th>Products</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($cats as $c): ?>
                    <tr>
                        <td class="ps-3 text-muted small"><?= $c['cat_id'] ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($c['cat_title']) ?></td>
                        <td><span class="badge bg-primary"><?= $c['prod_count'] ?></span></td>
                        <td>
                            <a href="categories.php?delete=<?= $c['cat_id'] ?>"
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Delete this category?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>