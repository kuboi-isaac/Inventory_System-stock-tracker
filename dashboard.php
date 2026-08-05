<?php
/**
 * Dashboard - stock summary, alerts, recent activity
 */
require_once __DIR__ . '/config.php';
require_login();

$pageTitle = 'Dashboard';

$user = current_user();
$canManageStock = user_has_permission($user, 'stock.manage');
$canViewReports = user_has_permission($user, 'reports.view');

$pdo = db();

// Summary cards
$productCount = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$categoryCount = $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$supplierCount = $pdo->query('SELECT COUNT(*) FROM suppliers')->fetchColumn();

$lowStock = $pdo->query(
    'SELECT COUNT(*) FROM products WHERE quantity <= reorder_level'
)->fetchColumn();

$stockValue = $pdo->query(
    'SELECT COALESCE(SUM(quantity * buying_price), 0) AS cost, COALESCE(SUM(quantity * selling_price), 0) AS retail FROM products'
)->fetch();

// Low stock items
$lowStockItems = $pdo->query(
    'SELECT id, product_code, product_name, quantity, reorder_level
     FROM products WHERE quantity <= reorder_level ORDER BY quantity ASC LIMIT 10'
)->fetchAll();

// Recent transactions
$recentTx = $pdo->query(
    'SELECT t.id, t.transaction_type, t.quantity, t.transaction_date, t.reference_no,
            p.product_name, u.full_name
     FROM transactions t
     JOIN products p ON p.id = t.product_id
     LEFT JOIN users u ON u.id = t.user_id
     ORDER BY t.created_at DESC LIMIT 8'
)->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><?= svg_icon('M20 7h-3V4a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h3v3a1 1 0 001 1h12a1 1 0 001-1V8a1 1 0 00-1-1zM6 5v8H4V5h2zm4 10v-3h2v3h-2zm0 2v2h-2v-2h2zm8-2H10v-3h8v3z') ?></div>
        <div class="stat-value"><?= (int) $productCount ?></div>
        <div class="stat-label">Products</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><?= svg_icon('M3 5a2 2 0 012-2h4l2 2h8a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V5z') ?></div>
        <div class="stat-value"><?= (int) $categoryCount ?></div>
        <div class="stat-label">Categories</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><?= svg_icon('M12 12a4 4 0 100-8 4 4 0 000 8zm-6 8a6 6 0 0112 0H6z') ?></div>
        <div class="stat-value"><?= (int) $supplierCount ?></div>
        <div class="stat-label">Suppliers</div>
    </div>
    <div class="stat-card <?= $lowStock > 0 ? 'stat-warning' : '' ?>">
        <div class="stat-icon <?= $lowStock > 0 ? 'orange' : 'green' ?>"><?= svg_icon('M12 2a10 10 0 100 20 10 10 0 000-20zm-1 5h2v6h-2V7zm0 8h2v2h-2v-2z') ?></div>
        <div class="stat-value"><?= (int) $lowStock ?></div>
        <div class="stat-label">Low Stock Items</div>
    </div>
</div>

<?php if ($canViewReports) { ?>
<div class="stat-grid stat-grid-2">
    <div class="stat-card stat-card-flat">
        <div class="stat-label">Stock Value (Cost)</div>
        <div class="stat-value-lg"><?= money($stockValue['cost']) ?></div>
    </div>
    <div class="stat-card stat-card-flat">
        <div class="stat-label">Stock Value (Retail)</div>
        <div class="stat-value-lg"><?= money($stockValue['retail']) ?></div>
    </div>
</div>
<?php } ?>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2>Low Stock Alerts</h2>
            <?php if ($canViewReports) { ?>
                <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/reports/index.php#low-stock">View all</a>
            <?php } ?>
        </div>
        <?php if (empty($lowStockItems)) { ?>
            <p class="muted">No low stock items. Everything looks good.</p>
        <?php } else { ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Code</th><th>Product</th><th>Qty</th><th>Reorder Level</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($lowStockItems as $item) { ?>
                        <tr>
                            <td><?= e($item['product_code']) ?></td>
                            <td><?= e($item['product_name']) ?></td>
                            <td><span class="badge badge-danger"><?= (int) $item['quantity'] ?></span></td>
                            <td><?= (int) $item['reorder_level'] ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Recent Stock Movement</h2>
            <?php if ($canManageStock) { ?>
                <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/reports/transactions.php">All activity</a>
            <?php } ?>
        </div>
        <?php if (empty($recentTx)) { ?>
            <p class="muted">No stock movement recorded yet.</p>
        <?php } else { ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>By</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentTx as $tx) { ?>
                        <tr>
                            <td><?= format_date($tx['transaction_date']) ?></td>
                            <td><?= e($tx['product_name']) ?></td>
                            <td>
                                <span class="badge <?= $tx['transaction_type'] === 'in' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $tx['transaction_type'] === 'in' ? 'Stock In' : 'Stock Out' ?>
                                </span>
                            </td>
                            <td><?= (int) $tx['quantity'] ?></td>
                            <td><?= e($tx['full_name'] ?? '-') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
