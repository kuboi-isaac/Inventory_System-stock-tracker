<?php
/**
 * Stock-In - record stock received
 */
require_once __DIR__ . '/../config.php';
require_permission('stock.manage');

$pageTitle = 'Record Stock In';
$error = '';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $supplierId = (int) ($_POST['supplier_id'] ?? 0);
    $reference = trim($_POST['reference_no'] ?? '');
    $dateReceived = $_POST['date_received'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');

    $errors = [];
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        $errors[] = 'Please select a valid product.';
    }
    if ($quantity <= 0) {
        $errors[] = 'Quantity received must be greater than zero.';
    }
    if ($supplierId > 0) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM suppliers WHERE id = ?');
        $check->execute([$supplierId]);
        if ((int) $check->fetchColumn() === 0) {
            $errors[] = 'Please select a valid supplier.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Record stock-in entry
            $pdo->prepare(
                'INSERT INTO stock_in (product_id, quantity_received, supplier_id, received_by, date_received, reference_no, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$productId, $quantity, $supplierId ?: null, current_user()['id'], $dateReceived, $reference, $notes]);

            // 2. Increase product quantity
            $pdo->prepare('UPDATE products SET quantity = quantity + ? WHERE id = ?')
                ->execute([$quantity, $productId]);

            // 3. Unified transaction record for reporting
            $pdo->prepare(
                'INSERT INTO transactions (product_id, transaction_type, quantity, unit_cost, reference_no, user_id, transaction_date, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $productId,
                'in',
                $quantity,
                $product['buying_price'],
                $reference,
                current_user()['id'],
                $dateReceived,
                $notes,
            ]);

            $pdo->commit();
            audit_log('stock_in', 'Stock-in of ' . $quantity . ' x ' . $product['product_name'] . ' (ref: ' . $reference . ')');
            set_flash('success', 'Stock received: ' . $quantity . ' x "' . $product['product_name'] . '".');
            redirect(BASE_URL . '/stock-in/index.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'An error occurred while recording stock in: ' . $e->getMessage();
        }
    }
    $error = implode(' ', $errors);
}

// Product picker for the form
$products = $pdo->query(
    'SELECT p.id, p.product_name, p.product_code, p.quantity, p.reorder_level, p.buying_price
     FROM products p ORDER BY p.product_name'
)->fetchAll();
$suppliers = $pdo->query('SELECT id, supplier_name FROM suppliers ORDER BY supplier_name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card card-narrow">
    <h2>Record Stock In</h2>
    <p class="muted">Add received stock to a product. The product quantity is increased automatically.</p>

    <?php if ($error) { ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php } ?>
    <?php if (empty($products)) { ?>
        <div class="alert alert-warning">No products exist yet. <a href="<?= BASE_URL ?>/products/create.php">Add a product first</a>.</div>
    <?php } ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="product_id">Product *</label>
            <select id="product_id" name="product_id" required>
                <option value="">-- Select product --</option>
                <?php foreach ($products as $p) { ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) old('product_id', '') === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['product_name']) ?> (<?= e($p['product_code']) ?> &middot; in stock: <?= (int) $p['quantity'] ?>)
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="form-group">
            <label for="quantity">Quantity Received *</label>
            <input type="number" id="quantity" name="quantity" min="1" value="<?= old('quantity', '1') ?>" required>
        </div>
        <div class="form-group">
            <label for="supplier_id">Supplier</label>
            <select id="supplier_id" name="supplier_id">
                <option value="0">-- None / walk-in --</option>
                <?php foreach ($suppliers as $s) { ?>
                    <option value="<?= (int) $s['id'] ?>" <?= (int) old('supplier_id', '') === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['supplier_name']) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="form-group">
            <label for="reference_no">Reference No.</label>
            <input type="text" id="reference_no" name="reference_no" value="<?= old('reference_no') ?>" placeholder="e.g. GRN-0001 / invoice #">
        </div>
        <div class="form-group">
            <label for="date_received">Date Received *</label>
            <input type="date" id="date_received" name="date_received" value="<?= e($_POST['date_received'] ?? date('Y-m-d')) ?>" required>
        </div>
        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="2"><?= old('notes') ?></textarea>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Stock In</button>
            <a href="<?= BASE_URL ?>/stock-out/index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
