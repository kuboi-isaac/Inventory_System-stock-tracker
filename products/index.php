<?php
/**
 * Products - list + search + delete
 */
require_once __DIR__ . '/../config.php';
require_permission('products.view');

$pageTitle = 'Products';

$canManage = user_has_permission(current_user(), 'products.manage');
$pdo = db();

// Delete handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('products.manage');
    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);
    db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    audit_log('product_delete', 'Deleted product #' . $id);
    set_flash('success', 'Product deleted successfully.');
    redirect(BASE_URL . '/products/index.php');
}

$search = trim($_GET['search'] ?? '');
$categoryId = (int) ($_GET['category'] ?? 0);
$supplierId = (int) ($_GET['supplier'] ?? 0);
$lowOnly = isset($_GET['low']) ? (int) $_GET['low'] : 0;

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$sql = 'SELECT p.*, c.name AS category_name, s.supplier_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN suppliers s ON s.id = p.supplier_id';
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.product_name LIKE ? OR p.product_code LIKE ? OR p.description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
if ($supplierId > 0) {
    $where[] = 'p.supplier_id = ?';
    $params[] = $supplierId;
}
if ($lowOnly === 1) {
    $where[] = 'p.quantity <= p.reorder_level';
}

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

// Total count for pagination
$countStmt = $pdo->prepare(str_replace('SELECT p.*, c.name AS category_name, s.supplier_name', 'SELECT COUNT(*)', $sql) . ';');
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql .= ' ORDER BY p.product_name ASC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$suppliers = $pdo->query('SELECT id, supplier_name FROM suppliers ORDER BY supplier_name')->fetchAll();

function build_query(array $overrides = []): string
{
    $qs = array_merge([
        'search' => $_GET['search'] ?? '',
        'category' => $_GET['category'] ?? '',
        'supplier' => $_GET['supplier'] ?? '',
        'low' => $_GET['low'] ?? '',
    ], $overrides);
    return http_build_query(array_filter($qs, fn ($v) => $v !== ''));
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="get" class="search-form search-form-wide">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by name, code or description...">
        <select name="category">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat) { ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php } ?>
        </select>
        <select name="supplier">
            <option value="">All Suppliers</option>
            <?php foreach ($suppliers as $sup) { ?>
                <option value="<?= (int) $sup['id'] ?>" <?= $supplierId === (int) $sup['id'] ? 'selected' : '' ?>><?= e($sup['supplier_name']) ?></option>
            <?php } ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/products/index.php">Clear</a>
        <label class="checkbox-inline">
            <input type="checkbox" name="low" value="1" <?= $lowOnly === 1 ? 'checked' : '' ?> onchange="this.form.submit()"> Low stock only
        </label>
    </form>
    <?php if ($canManage) { ?>
        <a href="<?= BASE_URL ?>/products/create.php" class="btn btn-primary">+ Add Product</a>
    <?php } ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Buying Price</th>
                    <th>Selling Price</th>
                    <th>Qty</th>
                    <th>Reorder</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)) { ?>
                    <tr><td colspan="9" class="empty-state">No products found.</td></tr>
                <?php } ?>
                <?php foreach ($products as $product) { ?>
                    <tr>
                        <td><span class="badge badge-muted"><?= e($product['product_code']) ?></span></td>
                        <td>
                            <strong><?= e($product['product_name']) ?></strong>
                            <?php if ($product['supplier_name']) { ?>
                                <div class="sub-text"><?= e($product['supplier_name']) ?></div>
                            <?php } ?>
                        </td>
                        <td><?= e($product['category_name'] ?? '-') ?></td>
                        <td><?= money($product['buying_price']) ?></td>
                        <td><?= money($product['selling_price']) ?></td>
                        <td><span class="badge <?= is_low_stock($product) ? 'badge-danger' : 'badge-success' ?>"><?= (int) $product['quantity'] ?></span></td>
                        <td><?= (int) $product['reorder_level'] ?></td>
                        <td>
                            <?php if ((int) $product['quantity'] <= 0) { ?>
                                <span class="badge badge-danger">Out of stock</span>
                            <?php } elseif (is_low_stock($product)) { ?>
                                <span class="badge badge-warning">Low stock</span>
                            <?php } else { ?>
                                <span class="badge badge-success">In stock</span>
                            <?php } ?>
                        </td>
                        <td class="text-right">
                            <?php if ($canManage) { ?>
                                <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/products/edit.php?id=<?= (int) $product['id'] ?>">Edit</a>
                                <form method="post" class="inline-form" onsubmit="return confirm('Delete this product? Its stock history will be removed.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                </form>
                            <?php } else { ?>
                                <span class="muted">View only</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1) { ?>
        <div class="pagination">
            <?php if ($page > 1) { ?>
                <a class="btn btn-sm btn-ghost" href="?<?= e(build_query(['page' => $page - 1])) ?>">&laquo; Prev</a>
            <?php } ?>
            <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?> (<?= $total ?> products)</span>
            <?php if ($page < $totalPages) { ?>
                <a class="btn btn-sm btn-ghost" href="?<?= e(build_query(['page' => $page + 1])) ?>">Next &raquo;</a>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
