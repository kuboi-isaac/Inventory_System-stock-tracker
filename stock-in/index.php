<?php
/**
 * Stock-In - history list
 */
require_once __DIR__ . '/../config.php';
require_permission('stock.manage');

$pageTitle = 'Stock In History';

$pdo = db();

$search = trim($_GET['search'] ?? '');
$fromDate = trim($_GET['from'] ?? '');
$toDate = trim($_GET['to'] ?? '');

$sql = 'SELECT si.*, p.product_name, p.product_code, s.supplier_name, u.full_name AS received_by_name
        FROM stock_in si
        JOIN products p ON p.id = si.product_id
        LEFT JOIN suppliers s ON s.id = si.supplier_id
        LEFT JOIN users u ON u.id = si.received_by';
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.product_name LIKE ? OR si.reference_no LIKE ? OR si.notes LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($fromDate !== '') {
    $where[] = 'si.date_received >= ?';
    $params[] = $fromDate;
}
if ($toDate !== '') {
    $where[] = 'si.date_received <= ?';
    $params[] = $toDate;
}
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY si.date_received DESC, si.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="get" class="search-form search-form-wide">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by product or reference...">
        <input type="date" name="from" value="<?= e($fromDate) ?>" title="From">
        <input type="date" name="to" value="<?= e($toDate) ?>" title="To">
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/stock-in/index.php">Clear</a>
    </form>
    <a href="<?= BASE_URL ?>/stock-in/create.php" class="btn btn-primary">+ Record Stock In</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Qty Received</th>
                    <th>Supplier</th>
                    <th>Reference</th>
                    <th>Received By</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)) { ?>
                    <tr><td colspan="7" class="empty-state">No stock-in records found.</td></tr>
                <?php } ?>
                <?php foreach ($records as $r) { ?>
                    <tr>
                        <td><?= format_date($r['date_received']) ?></td>
                        <td><strong><?= e($r['product_name']) ?></strong><div class="sub-text"><?= e($r['product_code']) ?></div></td>
                        <td><span class="badge badge-success">+ <?= (int) $r['quantity_received'] ?></span></td>
                        <td><?= e($r['supplier_name'] ?? '-') ?></td>
                        <td><?= e($r['reference_no'] ?? '-') ?></td>
                        <td><?= e($r['received_by_name'] ?? '-') ?></td>
                        <td><?= e($r['notes'] ?? '') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
