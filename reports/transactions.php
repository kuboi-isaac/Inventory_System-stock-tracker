<?php
/**
 * Reports - unified transaction history
 */
require_once __DIR__ . '/../config.php';
require_permission('transactions.view');

$pageTitle = 'Transaction History';

$pdo = db();

$search = trim($_GET['search'] ?? '');
$type = trim($_GET['type'] ?? '');
$fromDate = trim($_GET['from'] ?? '');
$toDate = trim($_GET['to'] ?? '');
$productId = (int) ($_GET['product'] ?? 0);

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$sql = 'SELECT t.*, p.product_name, p.product_code, u.full_name AS user_name
        FROM transactions t
        JOIN products p ON p.id = t.product_id
        LEFT JOIN users u ON u.id = t.user_id';
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.product_name LIKE ? OR t.reference_no LIKE ? OR t.notes LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($type, ['in', 'out'], true)) {
    $where[] = 't.transaction_type = ?';
    $params[] = $type;
}
if ($fromDate !== '') {
    $where[] = 't.transaction_date >= ?';
    $params[] = $fromDate;
}
if ($toDate !== '') {
    $where[] = 't.transaction_date <= ?';
    $params[] = $toDate;
}
if ($productId > 0) {
    $where[] = 't.product_id = ?';
    $params[] = $productId;
}
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

// Count
$countSql = 'SELECT COUNT(*) FROM transactions t JOIN products p ON p.id = t.product_id' .
    (empty($where) ? '' : ' WHERE ' . implode(' AND ', $where));
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql .= ' ORDER BY t.transaction_date DESC, t.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Summary of the filtered set (total in/out)
$sumSql = "SELECT
        COALESCE(SUM(CASE WHEN t.transaction_type = 'in' THEN t.quantity ELSE 0 END), 0) AS total_in,
        COALESCE(SUM(CASE WHEN t.transaction_type = 'out' THEN t.quantity ELSE 0 END), 0) AS total_out,
        COALESCE(SUM(CASE WHEN t.transaction_type = 'out' THEN t.quantity * t.unit_cost ELSE 0 END), 0) AS revenue
    FROM transactions t JOIN products p ON p.id = t.product_id" .
    (empty($where) ? '' : ' WHERE ' . implode(' AND ', $where));
$sumStmt = $pdo->prepare($sumSql);
$sumStmt->execute($params);
$summary = $sumStmt->fetch();

$products = $pdo->query('SELECT id, product_name, product_code FROM products ORDER BY product_name')->fetchAll();

function build_qs(array $overrides = []): string
{
    $qs = array_merge([
        'search' => $_GET['search'] ?? '',
        'type' => $_GET['type'] ?? '',
        'from' => $_GET['from'] ?? '',
        'to' => $_GET['to'] ?? '',
        'product' => $_GET['product'] ?? '',
    ], $overrides);
    return http_build_query(array_filter($qs, fn ($v) => $v !== ''));
}

include __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
    <div class="stat-card stat-card-flat">
        <div class="stat-label">Units Received (filtered)</div>
        <div class="stat-value-lg green-text"><?= number_format($summary['total_in']) ?></div>
    </div>
    <div class="stat-card stat-card-flat">
        <div class="stat-label">Units Issued (filtered)</div>
        <div class="stat-value-lg red-text"><?= number_format($summary['total_out']) ?></div>
    </div>
    <div class="stat-card stat-card-flat">
        <div class="stat-label">Revenue at Sale Price (filtered)</div>
        <div class="stat-value-lg"><?= money($summary['revenue']) ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Transaction History</h2>
    </div>

    <form method="get" class="search-form search-form-wide form-mb">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search product, reference, notes...">
        <select name="type">
            <option value="">All Types</option>
            <option value="in" <?= $type === 'in' ? 'selected' : '' ?>>Stock In</option>
            <option value="out" <?= $type === 'out' ? 'selected' : '' ?>>Stock Out</option>
        </select>
        <select name="product">
            <option value="">All Products</option>
            <?php foreach ($products as $p) { ?>
                <option value="<?= (int) $p['id'] ?>" <?= $productId === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['product_name']) ?></option>
            <?php } ?>
        </select>
        <input type="date" name="from" value="<?= e($fromDate) ?>" title="From">
        <input type="date" name="to" value="<?= e($toDate) ?>" title="To">
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/reports/transactions.php">Reset</a>
        <button class="btn btn-ghost btn-sm" type="button" onclick="window.print()">Print</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Type</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Unit Cost</th>
                    <th>Reference</th>
                    <th>User</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)) { ?>
                    <tr><td colspan="8" class="empty-state">No transactions found for the selected filters.</td></tr>
                <?php } ?>
                <?php foreach ($records as $t) { ?>
                    <tr>
                        <td><?= format_date($t['transaction_date']) ?></td>
                        <td><strong><?= e($t['product_name']) ?></strong><div class="sub-text"><?= e($t['product_code']) ?></div></td>
                        <td>
                            <span class="badge <?= $t['transaction_type'] === 'in' ? 'badge-success' : 'badge-danger' ?>">
                                <?= $t['transaction_type'] === 'in' ? 'Stock In' : 'Stock Out' ?>
                            </span>
                        </td>
                        <td class="text-right"><?= (int) $t['quantity'] ?></td>
                        <td class="text-right"><?= money($t['unit_cost']) ?></td>
                        <td><?= e($t['reference_no'] ?? '-') ?></td>
                        <td><?= e($t['user_name'] ?? '-') ?></td>
                        <td><?= e($t['notes'] ?? '') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1) { ?>
        <div class="pagination">
            <?php if ($page > 1) { ?>
                <a class="btn btn-sm btn-ghost" href="?<?= e(build_qs(['page' => $page - 1])) ?>">&laquo; Prev</a>
            <?php } ?>
            <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?> (<?= $total ?> transactions)</span>
            <?php if ($page < $totalPages) { ?>
                <a class="btn btn-sm btn-ghost" href="?<?= e(build_qs(['page' => $page + 1])) ?>">Next &raquo;</a>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
