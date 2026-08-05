<?php
/**
 * Suppliers - list + delete
 */
require_once __DIR__ . '/../config.php';
require_permission('suppliers.manage');

$pageTitle = 'Suppliers';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);

    $stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE supplier_id = ?');
    $stmt->execute([$id]);
    $count = (int) $stmt->fetchColumn();

    if ($count > 0) {
        set_flash('error', 'This supplier is linked to ' . $count . ' product(s). Reassign them first.');
    } else {
        db()->prepare('DELETE FROM suppliers WHERE id = ?')->execute([$id]);
        audit_log('supplier_delete', 'Deleted supplier #' . $id);
        set_flash('success', 'Supplier deleted successfully.');
    }
    redirect(BASE_URL . '/suppliers/index.php');
}

$search = trim($_GET['search'] ?? '');
$pdo = db();

$sql = 'SELECT s.*, (SELECT COUNT(*) FROM products p WHERE p.supplier_id = s.id) AS product_count
        FROM suppliers s';
$params = [];

if ($search !== '') {
    $sql .= ' WHERE s.supplier_name LIKE ? OR s.contact_person LIKE ? OR s.phone LIKE ? OR s.email LIKE ?';
    $like = '%' . $search . '%';
    $params = array_fill(0, 4, $like);
}
$sql .= ' ORDER BY s.supplier_name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-toolbar">
    <form method="get" class="search-form">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search suppliers...">
        <button class="btn btn-primary btn-sm" type="submit">Search</button>
        <?php if ($search !== '') { ?>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/suppliers/index.php">Clear</a>
        <?php } ?>
    </form>
    <a href="<?= BASE_URL ?>/suppliers/create.php" class="btn btn-primary">+ Add Supplier</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Supplier</th>
                    <th>Contact Person</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Products</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($suppliers)) { ?>
                    <tr><td colspan="7" class="empty-state">No suppliers found.</td></tr>
                <?php } ?>
                <?php foreach ($suppliers as $sup) { ?>
                    <tr>
                        <td><?= (int) $sup['id'] ?></td>
                        <td><strong><?= e($sup['supplier_name']) ?></strong></td>
                        <td><?= e($sup['contact_person'] ?? '-') ?></td>
                        <td><?= e($sup['phone'] ?? '-') ?></td>
                        <td><?= e($sup['email'] ?? '-') ?></td>
                        <td><span class="badge badge-info"><?= (int) $sup['product_count'] ?></span></td>
                        <td class="text-right">
                            <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/suppliers/edit.php?id=<?= (int) $sup['id'] ?>">Edit</a>
                            <?php if ((int) $sup['product_count'] === 0) { ?>
                                <form method="post" class="inline-form" onsubmit="return confirm('Delete this supplier?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $sup['id'] ?>">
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
