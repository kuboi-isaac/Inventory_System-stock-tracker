<?php
/**
 * Reports - stock levels & low stock alerts
 */
require_once __DIR__ . '/../config.php';
require_permission('reports.view');

$pageTitle = 'Stock Reports';

$pdo = db();

$search = trim($_GET['search'] ?? '');
$categoryId = (int) ($_GET['category'] ?? 0);
$lowOnly = isset($_GET['low']) ? (int) $_GET['low'] : 0;

$sql = 'SELECT p.*, c.name AS category_name, s.supplier_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN suppliers s ON s.id = p.supplier_id';
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.product_name LIKE ? OR p.product_code LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like);
}
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
if ($lowOnly === 1) {
    $where[] = 'p.quantity <= p.reorder_level';
}
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.product_name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Summary stats
$totals = [
    'cost' => 0.0,
    'retail' => 0.0,
    'units' => 0,
    'low' => 0,
    'out' => 0,
];
foreach ($products as $p) {
    $totals['cost'] += $p['quantity'] * $p['buying_price'];
    $totals['retail'] += $p['quantity'] * $p['selling_price'];
    $totals['units'] += $p['quantity'];
    if (is_low_stock($p)) {
        $totals['low']++;
    }
    if ((int) $p['quantity'] === 0) {
        $totals['out']++;
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
    <div class="stat-card stat-card-flat">
        <div class="stat-label">Total Units</div>
        <div class="stat-value-lg"><?= number_format($totals['units']) ?></div>
    </div>
    <div class="stat-card stat-card-flat">
        <div class="stat-label">Stock Value (Cost)</div>
        <div class="stat-value-lg"><?= money($totals['cost']) ?></div>
    </div>
    <div class="stat-card stat-card-flat">
        <div class="stat-label">Stock Value (Retail)</div>
        <div class="stat-value-lg"><?= money($totals['retail']) ?></div>
    </div>
    <div class="stat-card stat-card-flat <?= ($totals['low'] + $totals['out']) > 0 ? 'stat-warning' : '' ?>">
        <div class="stat-label">Low / Out of Stock</div>
        <div class="stat-value-lg"><?= $totals['low'] . ' / ' . $totals['out'] ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 id="low-stock">Low Stock Alerts</h2>
    </div>
    <?php
    $lowItems = array_values(array_filter($products, 'is_low_stock'));
    if (empty($lowItems)) { ?>
        <p class="muted">No items are below their reorder level.</p>
    <?php } else { ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Code</th><th>Product</th><th>Category</th><th>Available</th><th>Reorder Level</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($lowItems as $p) { ?>
                    <tr>
                        <td><?= e($p['product_code']) ?></td>
                        <td><strong><?= e($p['product_name']) ?></strong></td>
                        <td><?= e($p['category_name'] ?? '-') ?></td>
                        <td><span class="badge badge-danger"><?= (int) $p['quantity'] ?></span></td>
                        <td><?= (int) $p['reorder_level'] ?></td>
                        <td><?= (int) $p['quantity'] === 0 ? 'Out of stock' : 'Low stock' ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>

<div class="card">
    <div class="card-header">
        <h2>Stock Level Report</h2>
    </div>

    <form method="get" class="search-form search-form-wide form-mb">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search product name or code...">
        <select name="category">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat) { ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php } ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/reports/index.php">Reset</a>
        <label class="checkbox-inline">
            <input type="checkbox" name="low" value="1" <?= $lowOnly === 1 ? 'checked' : '' ?> onchange="this.form.submit()"> Low stock only
        </label>
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
    </form>

    <div class="table-wrap">
        <table class="table table-report">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th class="text-right">Buying</th>
                    <th class="text-right">Selling</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Stock Value (Retail)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)) { ?>
                    <tr><td colspan="8" class="empty-state">No products match the current filters.</td></tr>
                <?php } ?>
                <?php foreach ($products as $p) { ?>
                    <tr>
                        <td><?= e($p['product_code']) ?></td>
                        <td><?= e($p['product_name']) ?></td>
                        <td><?= e($p['category_name'] ?? '-') ?></td>
                        <td class="text-right"><?= money($p['buying_price']) ?></td>
                        <td class="text-right"><?= money($p['selling_price']) ?></td>
                        <td class="text-right"><?= (int) $p['quantity'] ?></td>
                        <td class="text-right"><?= money($p['quantity'] * $p['selling_price']) ?></td>
                        <td>
                            <?php if ((int) $p['quantity'] === 0) { ?>
                                <span class="badge badge-danger">Out of stock</span>
                            <?php } elseif (is_low_stock($p)) { ?>
                                <span class="badge badge-warning">Low stock</span>
                            <?php } else { ?>
                                <span class="badge badge-success">In stock</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Totals</th>
                    <th class="text-right"><?= money($totals['cost']) ?></th>
                    <th class="text-right"></th>
                    <th class="text-right"><?= number_format($totals['units']) ?></th>
                    <th class="text-right"><?= money($totals['retail']) ?></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
