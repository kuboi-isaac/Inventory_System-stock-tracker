<?php
/**
 * Stock-Out - history list
 */
require_once __DIR__ . '/../config.php';
require_permission('stock.manage');

$pageTitle = 'Stock Out History';

$pdo = db();

$search = trim($_GET['search'] ?? '');
$fromDate = trim($_GET['from'] ?? '');
$toDate = trim($_GET['to'] ?? '');

$sql = 'SELECT so.*, p.product_name, p.product_code, u.full_name AS issued_by_name
        FROM stock_out so
        JOIN products p ON p.id = so.product_id
        LEFT JOIN users u ON u.id = so.issued_by';
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.product_name LIKE ? OR so.issued_to LIKE ? OR so.reference_no LIKE ? OR so.notes LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($fromDate !== '') {
    $where[] = 'so.date_issued >= ?';
    $params[] = $fromDate;
}
if ($toDate !== '') {
    $where[] = 'so.date_issued <= ?';
    $params[] = $toDate;
}
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY so.date_issued DESC, so.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="get" class="search-form search-form-wide">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by product, issued to or reference...">
        <input type="date" name="from" value="<?= e($fromDate) ?>" title="From">
        <input type="date" name="to" value="<?= e($toDate) ?>" title="To">
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/stock-out/index.php">Clear</a>
    </form>
    <a href="<?= BASE_URL ?>/stock-out/create.php" class="btn btn-primary">+ Record Stock Out</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Qty Issued</th>
                    <th>Issued To</th>
                    <th>Reference</th>
                    <th>Issued By</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)) { ?>
                    <tr><td colspan="7" class="empty-state">No stock-out records found.</td></tr>
                <?php } ?>
                <?php foreach ($records as $r) { ?>
                    <tr>
                        <td><?= format_date($r['date_issued']) ?></td>
                        <td><strong><?= e($r['product_name']) ?></strong><div class="sub-text"><?= e($r['product_code']) ?></div></td>
                        <td><span class="badge badge-danger">- <?= (int) $r['quantity_issued'] ?></span></td>
                        <td><?= e($r['issued_to'] ?? '-') ?></td>
                        <td><?= e($r['reference_no'] ?? '-') ?></td>
                        <td><?= e($r['issued_by_name'] ?? '-') ?></td>
                        <td><?= e($r['notes'] ?? '') ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
