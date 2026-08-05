<?php
/**
 * Categories - list + delete
 */
require_once __DIR__ . '/../config.php';
require_permission('categories.manage');

$pageTitle = 'Categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);

    // Prevent deleting a category that still has products
    $stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
    $stmt->execute([$id]);
    $count = (int) $stmt->fetchColumn();

    if ($count > 0) {
        set_flash('error', 'This category still has ' . $count . ' product(s). Move or delete them first.');
    } else {
        db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        audit_log('category_delete', 'Deleted category #' . $id);
        set_flash('success', 'Category deleted successfully.');
    }
    redirect(BASE_URL . '/categories/index.php');
}

$search = trim($_GET['search'] ?? '');
$pdo = db();

$sql = 'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
        FROM categories c';
$params = [];

if ($search !== '') {
    $sql .= ' WHERE c.name LIKE ? OR c.description LIKE ?';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$sql .= ' ORDER BY c.name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="get" class="search-form">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search categories...">
        <button class="btn btn-primary btn-sm" type="submit">Search</button>
        <?php if ($search !== '') { ?>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/categories/index.php">Clear</a>
        <?php } ?>
    </form>
    <a href="<?= BASE_URL ?>/categories/create.php" class="btn btn-primary">+ Add Category</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Products</th>
                    <th>Created</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)) { ?>
                    <tr><td colspan="6" class="empty-state">No categories found.</td></tr>
                <?php } ?>
                <?php foreach ($categories as $cat) { ?>
                    <tr>
                        <td><?= (int) $cat['id'] ?></td>
                        <td><strong><?= e($cat['name']) ?></strong></td>
                        <td><?= e($cat['description'] ?? '') ?></td>
                        <td><span class="badge badge-info"><?= (int) $cat['product_count'] ?></span></td>
                        <td><?= format_date($cat['created_at']) ?></td>
                        <td class="text-right">
                            <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/categories/edit.php?id=<?= (int) $cat['id'] ?>">Edit</a>
                            <?php if ((int) $cat['product_count'] === 0) { ?>
                                <form method="post" class="inline-form" onsubmit="return confirm('Delete this category?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
